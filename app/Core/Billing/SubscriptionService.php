<?php

namespace App\Core\Billing;

use App\Core\Audit\Audit;
use App\Core\Sites\SiteContext;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Creates subscriptions from plans. Rules:
 *  - one current subscription per user per site; a new one ends the previous one (upgrade replaces);
 *  - quotas are copied from the plan at that moment (later plan edits do not change bought quotas);
 *  - members without a paid plan get the site's free plan, created on first use.
 */
class SubscriptionService
{
    public function __construct(private SiteContext $sites) {}

    public function current(User $user): ?Subscription
    {
        return Subscription::where('user_id', $user->id)->current()->latest('starts_at')->latest('id')->first();
    }

    /** The current subscription, falling back to the free plan when the site has one. */
    public function currentOrFree(User $user): ?Subscription
    {
        if ($subscription = $this->current($user)) {
            return $subscription;
        }

        $free = Plan::where('code', Plan::FREE_CODE)->where('is_active', true)->first();

        return $free ? $this->start($user, $free, 'free') : null;
    }

    public function activateOrder(Order $order, ?User $admin = null): Subscription
    {
        return $this->start($order->user, $order->plan, 'payment', $order, $admin);
    }

    public function grant(User $user, Plan $plan, User $admin, ?int $days = null): Subscription
    {
        $subscription = $this->start($user, $plan, 'admin_grant', null, $admin, $days);
        Audit::record('billing.subscription.granted', $subscription, ['plan' => $plan->code, 'days' => $days], $admin);

        return $subscription;
    }

    public function extend(Subscription $subscription, int $days, User $admin): Subscription
    {
        $base = $subscription->ends_at && $subscription->ends_at->isFuture() ? $subscription->ends_at : now();
        $subscription->update(['ends_at' => $base->copy()->addDays($days), 'status' => 'active']);
        Audit::record('billing.subscription.extended', $subscription, ['days' => $days], $admin);

        return $subscription;
    }

    public function cancel(Subscription $subscription, User $admin, ?string $reason = null): void
    {
        $subscription->update(['status' => 'cancelled']);
        Audit::record('billing.subscription.cancelled', $subscription, ['reason' => $reason], $admin);
    }

    /** Marks ended subscriptions as expired. Returns how many were changed. */
    public function expireDue(): int
    {
        return Subscription::withoutGlobalScope('site')
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);
    }

    /**
     * Fires SubscriptionExpiring for subscriptions ending in exactly $days days (by date), once per day value.
     * Returns how many reminders were sent.
     */
    public function remindExpiring(array $days = [7, 1]): int
    {
        $sent = 0;
        foreach ($days as $d) {
            Subscription::withoutGlobalScope('site')->where('status', 'active')->where('source', '!=', 'free')
                ->whereDate('ends_at', now()->addDays($d)->toDateString())
                ->each(function (Subscription $s) use ($d, &$sent) {
                    if (Cache::add("subscription-reminder:{$s->id}:{$d}", 1, now()->addDays(2))) {
                        app(SiteContext::class)->set($s->site->key);
                        event(new Events\SubscriptionExpiring($s, $d));
                        $sent++;
                    }
                });
        }

        return $sent;
    }

    private function start(User $user, Plan $plan, string $source, ?Order $order = null, ?User $admin = null, ?int $days = null): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $source, $order, $admin, $days) {
            // Serialise per user so two approvals at once cannot create two current subscriptions.
            User::whereKey($user->id)->lockForUpdate()->first();

            Subscription::where('user_id', $user->id)->where('status', 'active')
                ->update(['status' => 'expired', 'updated_at' => now()]);

            $days ??= $plan->duration_days;
            $subscription = Subscription::create([
                'site_id' => $this->sites->id(),
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'order_id' => $order?->id,
                'plan_snapshot' => $plan->snapshot(),
                'starts_at' => now(),
                'ends_at' => $days ? now()->addDays($days) : null,
                'status' => 'active',
                'source' => $source,
                'granted_by' => $admin?->id,
            ]);

            foreach ($plan->planFeatures()->with('feature')->get() as $pf) {
                if ($pf->enabled) {
                    $subscription->quotas()->create([
                        'feature_id' => $pf->feature_id,
                        'quota' => $pf->feature->type === 'quota' ? $pf->quota : null,
                        'used' => 0,
                    ]);
                }
            }

            return $subscription->load('quotas.feature');
        });
    }
}
