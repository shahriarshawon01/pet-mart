<?php

namespace App\Modules\Matrimony;

use App\Core\Billing\Events\PaymentApproved;
use App\Core\Billing\Events\PaymentRejected;
use App\Core\Billing\Events\SubscriptionExpiring;
use App\Modules\Matrimony\Listeners\AdminAlerts;
use App\Modules\Matrimony\Listeners\BillingNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Matrimony module. Owns its migrations (mat_* tables) and routes:
 *   /api/v1/matrimony/*        member and public API (Sanctum tokens, site = matrimony)
 *   /api/v1/admin/matrimony/*  admin panel API (admin session, site = matrimony, permission per route)
 */
class MatrimonyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/matrimony.php', 'matrimony');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/migrations');

        Event::listen(PaymentApproved::class, [BillingNotifications::class, 'approved']);
        Event::listen(PaymentRejected::class, [BillingNotifications::class, 'rejected']);
        Event::listen(SubscriptionExpiring::class, [BillingNotifications::class, 'expiring']);
        AdminAlerts::register();

        Route::middleware(['api', 'site:matrimony'])
            ->prefix('api/v1/matrimony')
            ->name('matrimony.')
            ->group(__DIR__.'/routes/api.php');

        Route::middleware(['web', 'admin', 'site:matrimony'])
            ->prefix('api/v1/admin/matrimony')
            ->name('matrimony.admin.')
            ->group(__DIR__.'/routes/admin.php');
    }
}
