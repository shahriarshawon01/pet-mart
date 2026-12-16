<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Admin menu: "Photos" → "Photo verification", "Verifications" → "NID verification". Permission names are unchanged. */
return new class extends Migration
{
    private const NAMES = [
        'matrimony_photo' => ['Photos', 'Photo verification'],
        'matrimony_verification' => ['Verifications', 'NID verification'],
    ];

    public function up(): void
    {
        foreach (self::NAMES as $name => [$old, $new]) {
            DB::table('modules')->where(['name' => $name, 'display_name' => $old])->update(['display_name' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::NAMES as $name => [$old, $new]) {
            DB::table('modules')->where(['name' => $name, 'display_name' => $new])->update(['display_name' => $old]);
        }
    }
};
