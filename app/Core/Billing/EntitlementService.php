<?php

namespace App\Core\Billing;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Answers "may this member use feature X?" and spends credits.
 *   $entitlements->consume($user, 'contact_request', $targetProfile);   // throws QuotaExceededException
 * Spending is atomic (no overspend under concurrent requests) and idempotent per subject.
 */
class EntitlementService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function allows(User $user, string $featureKey): bool
    {
        $quota = $this->quota($user, $featureKey);

        return $quota !== null && ($quota->quota === null || $quota->used < $quota->quota);
    }

    public function hasUsedOn(User $user, string $featureKey, Model $subject): bool
    {
        $quota = $this->quota($user, $featureKey);

        return $quota !== null && EntitlementUsage::where('subscription_id', $quota->subscription_id)
            ->where('feature_id', $quota->feature_id)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->exists();
    }

    /**
     * Spends one credit of $featureKey on $subject. Using the same subject again is free.
     * Returns true when a new credit was spent, false when the subject had already been paid for.
     */
    public function consume(User $user, string $featureKey, Model $subject): bool
    {
        $quota = $this->quota($user, $featureKey) ?? throw new QuotaExceededException($featureKey);

        if ($this->hasUsedOn($user, $featureKey, $subject)) {
            return false;
        }

        try {
            return DB::transaction(function () use ($quota, $featureKey, $subject) {
                $spent = SubscriptionQuota::whereKey($quota->id)
                    ->where(fn ($q) => $q->whereNull('quota')->orWhereColumn('used', '<', 'quota'))
                    ->increment('used');

                if ($spent === 0) {
                    throw new QuotaExceededException($featureKey);
                }

                EntitlementUsage::create([
                    'subscription_id' => $quota->subscription_id,
                    'feature_id' => $quota->feature_id,
                    'subject_type' => $subject->getMorphClass(),
                    'subject_id' => $subject->getKey(),
                ]);

                return true;
            });
        } catch (QueryException $e) {
            // A parallel request already recorded this subject; the transaction rolled back our increment.
            if ($this->hasUsedOn($user, $featureKey, $subject)) {
                return false;
            }
            throw $e;
        }
    }

    /** Remaining credits per feature key for the member's current plan (null = unlimited). */
    public function summary(User $user): array
    {
        $subscription = $this->subscriptions->currentOrFree($user);
        if (! $subscription) {
            return [];
        }

        return $subscription->quotas()->with('feature')->get()->mapWithKeys(fn (SubscriptionQuota $q) => [
            $q->feature->key => ['type' => $q->feature->type, 'quota' => $q->quota, 'used' => $q->used, 'remaining' => $q->remaining()],
        ])->all();
    }

    private function quota(User $user, string $featureKey): ?SubscriptionQuota
    {
        $subscription = $this->subscriptions->currentOrFree($user);
        if (! $subscription) {
            return null;
        }

        return SubscriptionQuota::where('subscription_id', $subscription->id)
            ->whereHas('feature', fn ($q) => $q->where('key', $featureKey))
            ->first();
    }
}
