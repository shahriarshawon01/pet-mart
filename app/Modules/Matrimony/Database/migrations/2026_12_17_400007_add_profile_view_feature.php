<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Opening a full profile now needs a paid plan with `profile_view` credits (one per different profile).
 * Starting quotas below; admins change them per plan in admin → Matrimony → Plans.
 * Subscriptions that are already active get the quota of their plan.
 */
return new class extends Migration
{
    private const QUOTAS = ['basic' => 20, 'standard' => 60, 'premium' => 150];

    public function up(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        if (! $siteId) {
            return; // fresh install: MatrimonySeeder creates the feature with the plans
        }

        $now = now();
        DB::table('features')->insertOrIgnore([
            'site_id' => $siteId, 'key' => 'profile_view', 'name' => 'Profile views', 'type' => 'quota',
            'description' => 'Open the full profile of different members',
            'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $featureId = DB::table('features')->where(['site_id' => $siteId, 'key' => 'profile_view'])->value('id');

        foreach (self::QUOTAS as $code => $quota) {
            $planId = DB::table('plans')->where(['site_id' => $siteId, 'code' => $code])->value('id');
            if (! $planId) {
                continue;
            }
            DB::table('plan_features')->insertOrIgnore([
                'plan_id' => $planId, 'feature_id' => $featureId, 'quota' => $quota, 'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $subscriptionIds = DB::table('subscriptions')->where('plan_id', $planId)->where('status', 'active')->pluck('id');
            DB::table('subscription_quotas')->insertOrIgnore($subscriptionIds->map(fn ($id) => [
                'subscription_id' => $id, 'feature_id' => $featureId, 'quota' => $quota, 'used' => 0, 'created_at' => $now, 'updated_at' => $now,
            ])->all());
        }
    }

    public function down(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        $featureId = DB::table('features')->where(['site_id' => $siteId, 'key' => 'profile_view'])->value('id');
        if ($featureId) {
            DB::table('entitlement_usages')->where('feature_id', $featureId)->delete();
            DB::table('subscription_quotas')->where('feature_id', $featureId)->delete();
            DB::table('plan_features')->where('feature_id', $featureId)->delete();
            DB::table('features')->where('id', $featureId)->delete();
        }
    }
};
