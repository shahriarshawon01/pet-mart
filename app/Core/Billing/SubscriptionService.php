<?php

namespace App\Core\Billing;

use App\Core\Audit\Audit;
use App\Core\Sites\SiteContext;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Creates subscriptions from plans. Rules:
 *  - one current subscription per user per site;
 *  - buying a plan while a paid plan is still running stacks: the days left and the unused credits carry over
 *    into the new subscription, and features of the old plan are kept (a cheaper plan never takes anything away);
 *  - a top-up pack (plan kind `pack`) adds its credits to the current paid plan and needs one;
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

    /** The current subscription when it is a paid one (bought or granted), not the free plan. */
    public function currentPaid(User $user): ?Subscription
    {
        $subscription = $this->current($user);

        return $subscription && $subscription->source !== 'free' ? $subscription : null;
    }

    public function activateOrder(Order $order, ?User $admin = null): Subscription
    {
        return $order->plan->isPack()
            ? $this->addPack($order->user, $order->plan, $order, $admin)
            : $this->start($order->user, $order->plan, 'payment', $order, $admin);
    }

    public function grant(User $user, Plan $plan, User $admin, ?int $days = null): Subscription
    {
        if ($plan->isPack()) {
            return $this->addPack($user, $plan, null, $admin);
        }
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

    /**
     * Adds a pack's credits to the member's current paid plan. The plan's end date does not change.
     *
     * @throws BillingException when the member has no running paid plan
     */
    public function addPack(User $user, Plan $pack, ?Order $order = null, ?User $admin = null): Subscription
    {
        return DB::transaction(function () use ($user, $pack, $order, $admin) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $subscription = $this->currentPaid($user)
                ?? throw new BillingException('Extra credits can only be added to a running paid plan. Choose a plan first.');

            foreach ($pack->planFeatures()->with('feature')->get() as $pf) {
                if (! $pf->enabled || $pf->feature->type !== 'quota' || ! $pf->quota) {
                    continue;
                }
                $quota = $subscription->quotas()->firstOrCreate(['feature_id' => $pf->feature_id], ['quota' => 0, 'used' => 0]);
                if ($quota->quota !== null) {           // unlimited stays unlimited
                    $quota->increment('quota', $pf->quota);
                }
            }

            $snapshot = $subscription->plan_snapshot;
            $snapshot['packs'][] = ['code' => $pack->code, 'name' => $pack->name, 'order_id' => $order?->id, 'added_at' => now()->toIso8601String()];
            $subscription->update(['plan_snapshot' => $snapshot]);
            Audit::record('billing.subscription.pack_added', $subscription, ['pack' => $pack->code, 'order_id' => $order?->id], $admin);

            return $subscription->load('quotas.feature');
        });
    }

    private function start(User $user, Plan $plan, string $source, ?Order $order = null, ?User $admin = null, ?int $days = null): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $source, $order, $admin, $days) {
            // Serialise per user so two approvals at once cannot create two current subscriptions.
            User::whereKey($user->id)->lockForUpdate()->first();

            // A paid plan that is still running carries over into the new one (renewal or upgrade before it ends).
            $previous = $source === 'free' ? null : $this->currentPaid($user)?->load('quotas.feature');

            Subscription::where('user_id', $user->id)->where('status', 'active')
                ->update(['status' => 'expired', 'updated_at' => now()]);

            $days ??= $plan->duration_days;
            $endsAt = $days ? now()->addDays($days) : null;
            if ($previous) {
                // Days left are added on top; a never-ending plan on either side stays never-ending.
                $endsAt = $previous->ends_at && $days ? $previous->ends_at->copy()->max(now())->addDays($days) : null;
            }

            $snapshot = $plan->snapshot();
            if ($previous) {
                $snapshot['carried_over_from'] = $previous->id;
            }
            $subscription = Subscription::create([
                'site_id' => $this->sites->id(),
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'order_id' => $order?->id,
                'plan_snapshot' => $snapshot,
                'starts_at' => now(),
                'ends_at' => $endsAt,
                'status' => 'active',
                'source' => $source,
                'granted_by' => $admin?->id,
            ]);

            // feature_id => quota (null = unlimited or a yes/no feature)
            $quotas = [];
            foreach ($plan->planFeatures()->with('feature')->get() as $pf) {
                if ($pf->enabled) {
                    $quotas[$pf->feature_id] = $pf->feature->type === 'quota' ? $pf->quota : null;
                }
            }
            foreach ($previous?->quotas ?? [] as $old) {
                $left = $old->remaining();                      // null = unlimited
                if (! array_key_exists($old->feature_id, $quotas)) {
                    $quotas[$old->feature_id] = $left;          // keep a feature the new plan does not have
                } elseif ($quotas[$old->feature_id] !== null) {
                    $quotas[$old->feature_id] = $left === null ? null : $quotas[$old->feature_id] + $left;
                }
            }
            foreach ($quotas as $featureId => $quota) {
                $subscription->quotas()->create(['feature_id' => $featureId, 'quota' => $quota, 'used' => 0]);
            }

            if ($previous) {
                Audit::record('billing.subscription.carried_over', $subscription, ['from' => $previous->id, 'ends_at' => $endsAt?->toIso8601String()], $admin);
            }

            return $subscription->load('quotas.feature');
        });
    }
}
