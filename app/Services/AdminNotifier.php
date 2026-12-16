<?php

namespace App\Services;

use App\Core\Admin\SiteAccess;
use App\Models\Product;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Notifications\ListingSubmitted;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

class AdminNotifier
{
    /**
     * Tells every active admin who may moderate Pet Hub listings that one is waiting for review.
     * One unread alert per listing: older unread ones are replaced.
     */
    public static function listingSubmitted(Product $product, bool $resubmitted = false): void
    {
        $admins = User::where('type', 1)->where('status', true)->get()
            ->filter(fn (User $u) => SiteAccess::allows($u, 'moderation_view', 'pet'));
        if ($admins->isEmpty()) {
            return;
        }

        DatabaseNotification::where('product_id', $product->id)->whereNull('read_at')->delete();

        $product->loadMissing(['user:id,name', 'category:id,name', 'primaryImage']);
        Notification::send($admins, new ListingSubmitted($product, $resubmitted));
    }

    /** Once a listing has been moderated or removed, its alerts are no longer actionable for anyone. */
    public static function resolveListing(int $productId): void
    {
        DatabaseNotification::where('product_id', $productId)->whereNull('read_at')->update(['read_at' => now()]);
    }

    /**
     * Sends an alert to every active admin who holds $permission on the alert's website (super admins always).
     * One unread alert per subject: an older unread alert for the same item is replaced.
     */
    public static function alert(string $permission, AdminAlert $alert, string $subject): void
    {
        $admins = User::where('type', 1)->where('status', true)->get()
            ->filter(fn (User $u) => SiteAccess::allows($u, $permission, $alert->site()));
        if ($admins->isEmpty()) {
            return;
        }

        DatabaseNotification::where('subject_key', $subject)->whereNull('read_at')->delete();
        Notification::send($admins, $alert);
    }

    /** The item was handled: its alerts are no longer actionable for anyone. */
    public static function resolve(string $subject): void
    {
        DatabaseNotification::where('subject_key', $subject)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
