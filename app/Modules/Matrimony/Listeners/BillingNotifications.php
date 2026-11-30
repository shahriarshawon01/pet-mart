<?php

namespace App\Modules\Matrimony\Listeners;

use App\Core\Billing\Events\PaymentApproved;
use App\Core\Billing\Events\PaymentRejected;
use App\Core\Billing\Events\SubscriptionExpiring;
use App\Modules\Matrimony\Services\Notifier;

/** SMS to matrimony members about their payments and plans. Events from other sites are ignored. */
class BillingNotifications
{
    public function __construct(private Notifier $notifier) {}

    public function approved(PaymentApproved $e): void
    {
        $order = $e->payment->order;
        if ($order?->site?->key !== 'matrimony') {
            return;
        }
        $this->notifier->sms($order->user, 'payment_approved', [
            'invoice' => $order->invoice_no,
            'plan' => $e->subscription->plan_snapshot['name'] ?? '',
            'ends' => $e->subscription->ends_at?->format('d/m/Y') ?? '-',
        ]);
    }

    public function rejected(PaymentRejected $e): void
    {
        $order = $e->payment->order;
        if ($order?->site?->key !== 'matrimony') {
            return;
        }
        $this->notifier->sms($order->user, 'payment_rejected', ['invoice' => $order->invoice_no, 'reason' => $e->reason]);
    }

    public function expiring(SubscriptionExpiring $e): void
    {
        if ($e->subscription->site?->key !== 'matrimony') {
            return;
        }
        $this->notifier->sms($e->subscription->user, 'plan_expiring', [
            'plan' => $e->subscription->plan_snapshot['name'] ?? '',
            'days' => $e->daysLeft,
        ]);
    }
}
