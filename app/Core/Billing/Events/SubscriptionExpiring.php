<?php

namespace App\Core\Billing\Events;

use App\Core\Billing\Subscription;

/** Sent once per subscription per reminder day (7 and 1 days before the end). */
class SubscriptionExpiring
{
    public function __construct(public readonly Subscription $subscription, public readonly int $daysLeft) {}
}
