<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin alerts come from several sites. `site` lets the bell filter by website, and `subject_key`
 * (e.g. "mat_verification:15") lets an alert be resolved once staff act on that item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('site', 30)->nullable()->after('notifiable_id');
            $table->string('subject_key', 60)->nullable()->after('product_id');
            $table->index(['notifiable_type', 'notifiable_id', 'site'], 'notif_owner_site_idx');
            $table->index('subject_key', 'notif_subject_idx');
        });

        // Existing alerts are all pet listing alerts.
        DB::table('notifications')->whereNotNull('product_id')->update([
            'site' => 'pet',
            'subject_key' => DB::raw("CONCAT('product:', product_id)"),
        ]);
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notif_owner_site_idx');
            $table->dropIndex('notif_subject_idx');
            $table->dropColumn(['site', 'subject_key']);
        });
    }
};
