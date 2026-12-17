<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** SMS sent when staff correct a member's gender or date of birth. */
return new class extends Migration
{
    public function up(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        if (! $siteId) {
            return;
        }
        DB::table('sms_templates')->insertOrIgnore([
            'site_id' => $siteId,
            'key' => 'profile_corrected',
            'name' => 'Profile corrected by staff',
            'body_bn' => 'আপনার বায়োডাটা ({code}) আমাদের টিম সংশোধন করেছে। কোনো প্রশ্ন থাকলে আমাদের সাথে যোগাযোগ করুন।',
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('sms_templates')->where('key', 'profile_corrected')->delete();
    }
};
