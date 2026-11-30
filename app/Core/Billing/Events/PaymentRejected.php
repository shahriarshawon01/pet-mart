<?php

namespace App\Core\Billing\Events;

use App\Core\Billing\Payment;

class PaymentRejected
{
    public function __construct(public readonly Payment $payment, public readonly string $reason) {}
}
