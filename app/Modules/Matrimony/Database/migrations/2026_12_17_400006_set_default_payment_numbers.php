<?php

use App\Modules\Matrimony\Database\seeders\MatrimonySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives bKash, Nagad and Rocket the owner's default receiving number and turns them on.
 * Only methods that have no number yet are touched, so a number set in admin is never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $siteId = DB::table('sites')->where('key', 'matrimony')->value('id');
        if (! $siteId) {
            return;
        }

        DB::table('payment_methods')
            ->where('site_id', $siteId)->where('type', 'manual')
            ->whereIn('key', ['bkash', 'nagad', 'rocket'])
            ->where(fn ($q) => $q->whereNull('account_number')->orWhere('account_number', ''))
            ->update(['account_number' => MatrimonySeeder::DEFAULT_PAYMENT_NUMBER, 'is_active' => true, 'updated_at' => now()]);

        // The app now shows the steps itself; the seeded default text only repeated them. Custom text is kept.
        DB::table('payment_methods')->where('site_id', $siteId)
            ->where('instructions', 'like', 'Use "Send Money" in the % app to the number shown, for the exact plan amount.%')
            ->update(['instructions' => null]);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('account_number', MatrimonySeeder::DEFAULT_PAYMENT_NUMBER)
            ->update(['account_number' => null, 'is_active' => false, 'updated_at' => now()]);
    }
};
