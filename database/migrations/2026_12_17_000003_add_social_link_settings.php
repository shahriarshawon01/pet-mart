<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Social links for every site (Pet Hub and Matrimonial). Each is optional:
 * the footers show only the ones an admin fills in.
 */
return new class extends Migration
{
    private const ROWS = [
        // key => [type, display name]
        'linkedin_url' => ['url', 'LinkedIn page URL'],
        'youtube_url' => ['url', 'YouTube channel URL'],
        'instagram_url' => ['url', 'Instagram page URL'],
        'whatsapp_number' => ['text', 'WhatsApp number'],
    ];

    public function up(): void
    {
        $now = now();
        foreach (DB::table('sites')->pluck('id') as $siteId) {
            foreach (self::ROWS as $key => [$type, $label]) {
                $exists = DB::table('general_settings')->where(['site_id' => $siteId, 'key' => $key])->exists();
                if (! $exists) {
                    DB::table('general_settings')->insert([
                        'site_id' => $siteId,
                        'key' => $key,
                        'value' => null,
                        'type' => $type,
                        'group' => 'social',
                        'display_name' => $label,
                        'is_public' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
            Cache::forget("general_settings.public.{$siteId}");
        }
    }

    public function down(): void
    {
        DB::table('general_settings')->whereIn('key', array_keys(self::ROWS))->delete();
        foreach (DB::table('sites')->pluck('id') as $siteId) {
            Cache::forget("general_settings.public.{$siteId}");
        }
    }
};
