<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Top-up pack: 10 extra profile views added to the member's current paid plan (no new duration).
 * Starting price only; admins change it in admin → Matrimony → Plans.
 */
return new class extends Migration
{
    public function up(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        $featureId = $siteId ? DB::table('features')->where(['site_id' => $siteId, 'key' => 'profile_view'])->value('id') : null;
        if (! $featureId || DB::table('plans')->where(['site_id' => $siteId, 'code' => 'views_10'])->exists()) {
            return; // fresh install: MatrimonySeeder creates the pack with the plans
        }

        $now = now();
        $planId = DB::table('plans')->insertGetId([
            'site_id' => $siteId, 'code' => 'views_10', 'kind' => 'pack', 'name' => '10 extra profile views',
            'description' => 'Added to your current plan. Your plan end date does not change.',
            'price' => 199, 'currency' => 'BDT', 'duration_days' => null, 'is_recurring' => false,
            'is_active' => true, 'is_public' => true, 'sort_order' => 10, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('plan_features')->insert([
            'plan_id' => $planId, 'feature_id' => $featureId, 'quota' => 10, 'enabled' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        $planId = DB::table('plans')->where(['site_id' => $siteId, 'code' => 'views_10'])->value('id');
        if ($planId && ! DB::table('orders')->where('plan_id', $planId)->exists()) {
            DB::table('plan_features')->where('plan_id', $planId)->delete();
            DB::table('plans')->where('id', $planId)->delete();
        }
    }
};
