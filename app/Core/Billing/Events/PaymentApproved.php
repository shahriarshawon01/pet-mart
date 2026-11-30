<?php

namespace App\Core\Billing\Events;

use App\Core\Billing\Payment;
use App\Core\Billing\Subscription;

/** A manual payment was approved and its plan activated. Site modules listen to notify the member. */
class PaymentApproved
{
    public function __construct(public readonly Payment $payment, public readonly Subscription $subscription) {}
}
