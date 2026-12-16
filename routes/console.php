<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('migrate_seed', function () {
    Artisan::call('migrate:rollback');
    echo "===Migrate Rollback Done=== \n";
    Artisan::call('migrate');
    echo "===Migrated=== \n";
    Artisan::call('db:seed');
    echo "===Seed Generated=== \n";
});

Illuminate\Support\Facades\Schedule::command('listings:prune')->dailyAt('03:30');

Artisan::command('billing:expire-subscriptions', function (App\Core\Billing\SubscriptionService $subscriptions) {
    $this->info('Expired subscriptions: ' . $subscriptions->expireDue());
})->purpose('Mark subscriptions past their end date as expired (all sites)');
Illuminate\Support\Facades\Schedule::command('billing:expire-subscriptions')->hourly();

Artisan::command('billing:remind-expiring', function (App\Core\Billing\SubscriptionService $subscriptions) {
    $this->info('Reminders sent: ' . $subscriptions->remindExpiring());
})->purpose('Tell members their plan ends in 7 days / 1 day');
Illuminate\Support\Facades\Schedule::command('billing:remind-expiring')->dailyAt('10:00');
Illuminate\Support\Facades\Schedule::command('sanctum:prune-expired --hours=24')->daily();
