<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Photos of other members are blurred unless the viewer's plan has the `view_photos` feature.
 * Adds the feature to the paid matrimony plans, and to subscriptions that are already active on them.
 * Also: the payment screenshot is now optional, so the payment instructions no longer ask for one.
 */
return new class extends Migration
{
    private const PAID_PLANS = ['basic', 'standard', 'premium'];

    public function up(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        if (! $siteId) {
            return; // fresh install: MatrimonySeeder creates the feature with the plans
        }

        $now = now();
        DB::table('features')->insertOrIgnore([
            'site_id' => $siteId, 'key' => 'view_photos', 'name' => 'View photos', 'type' => 'boolean',
            'description' => 'See other members\' photos without blur',
            'sort_order' => (int) DB::table('features')->where('site_id', $siteId)->max('sort_order') + 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $featureId = DB::table('features')->where(['site_id' => $siteId, 'key' => 'view_photos'])->value('id');
        $planIds = DB::table('plans')->where('site_id', $siteId)->whereIn('code', self::PAID_PLANS)->pluck('id');

        DB::table('plan_features')->insertOrIgnore($planIds->map(fn ($id) => [
            'plan_id' => $id, 'feature_id' => $featureId, 'quota' => null, 'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
        ])->all());

        $subscriptionIds = DB::table('subscriptions')->whereIn('plan_id', $planIds)->where('status', 'active')->pluck('id');
        DB::table('subscription_quotas')->insertOrIgnore($subscriptionIds->map(fn ($id) => [
            'subscription_id' => $id, 'feature_id' => $featureId, 'quota' => null, 'used' => 0, 'created_at' => $now, 'updated_at' => $now,
        ])->all());

        DB::table('payment_methods')->where('site_id', $siteId)
            ->where('instructions', 'like', '%and upload a screenshot.')
            ->update(['instructions' => DB::raw("REPLACE(instructions, ' and upload a screenshot.', '. A screenshot is optional.')")]);
    }

    public function down(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        $featureId = DB::table('features')->where(['site_id' => $siteId, 'key' => 'view_photos'])->value('id');
        if ($featureId) {
            DB::table('subscription_quotas')->where('feature_id', $featureId)->delete();
            DB::table('plan_features')->where('feature_id', $featureId)->delete();
            DB::table('features')->where('id', $featureId)->delete();
        }
    }
};
