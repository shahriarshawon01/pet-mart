<?php

namespace App\Core\Admin;

use App\Core\Sites\Site;
use App\Core\Sites\SiteContext;
use App\Models\ContactMessage;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Work waiting for staff, keyed by admin menu name (modules.name), for the sidebar badges.
 * Matrimony counts are fixed to the matrimony site, whatever website the admin has selected.
 * Only counts the admin may see are returned: the menu's `<name>_view` permission on its website.
 */
class PendingCounts
{
    public static function all(?User $user = null): array
    {
        $user ??= auth()->user();
        if (! $user) {
            return [];
        }
        $site = app(SiteContext::class)->key();
        $may = fn (string $menu) => SiteAccess::allows($user, "{$menu}_view", $site);
        $mat = Site::byKey('matrimony')->id;

        $counts = array_filter([
            // PetMart
            'moderation' => Product::where('status', 'pending')->count(),
            'report' => ProductReport::where('status', 'pending')->count(),
            'contact_message' => ContactMessage::where('status', 'new')->count(), // follows the website switcher

            // Matrimony
            'matrimony_profile' => DB::table('mat_profiles')->where('status', 'pending')->whereNull('deleted_at')->count()
                + DB::table('mat_profile_revisions')->where('status', 'pending')->count(),
            'matrimony_photo' => DB::table('mat_profile_photos')->where('status', 'pending')->count(),
            'matrimony_verification' => DB::table('mat_verifications')->where('status', 'pending')->count(),
            'matrimony_payment' => DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')
                ->where('orders.site_id', $mat)->where('payments.status', 'pending')->count(),
            'matrimony_report' => DB::table('mat_reports')->where('status', 'pending')->count(),
            'matrimony_story' => DB::table('mat_success_stories')->where('status', 'pending')->count(),
            'matrimony_account' => DB::table('account_deletion_requests')->where('site_id', $mat)->where('status', 'pending')->count(),
        ]);

        return array_filter($counts, fn ($n, string $menu) => $may($menu), ARRAY_FILTER_USE_BOTH);
    }
}
