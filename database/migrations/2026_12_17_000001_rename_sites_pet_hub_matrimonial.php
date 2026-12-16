<?php

use App\Models\GeneralSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Brand rename (17 Dec 2026): PetMart → "Pet Hub", Biye → "Matrimonial".
 * Site names are set outright; the footer text only where it still has the old default.
 */
return new class extends Migration
{
    private const NAMES = [
        // site key => [old name, new name]
        'pet' => ['PetMart', 'Pet Hub'],
        'matrimony' => ['Biye', 'Matrimonial'],
    ];

    public function up(): void
    {
        $this->apply(fn ($old, $new) => [$old, $new]);
    }

    public function down(): void
    {
        $this->apply(fn ($old, $new) => [$new, $old]);
    }

    private function apply(callable $direction): void
    {
        foreach (self::NAMES as $key => [$old, $new]) {
            [$from, $to] = $direction($old, $new);
            $siteId = DB::table('sites')->where('key', $key)->value('id');
            if (! $siteId) {
                continue;
            }
            if ($key === 'pet') {
                DB::table('sites')->where('id', $siteId)->update(['name' => $to]);
                DB::table('modules')->where(['name' => 'marketplace', 'display_name' => $from])->update(['display_name' => $to]);
            }
            DB::table('general_settings')->where(['site_id' => $siteId, 'key' => 'site_name'])->update(['value' => $to]);
            DB::table('general_settings')->where(['site_id' => $siteId, 'key' => 'footer_copyright'])
                ->whereIn('value', [$from, "$from Bangladesh"])
                ->update(['value' => DB::raw('REPLACE(value, '.DB::getPdo()->quote($from).', '.DB::getPdo()->quote($to).')')]);
            Cache::forget(GeneralSetting::publicCacheKey((int) $siteId)); // raw updates skip the model's cache flush
        }
    }
};
