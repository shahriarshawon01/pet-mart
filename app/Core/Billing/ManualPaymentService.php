<?php

namespace App\Core\Billing;

use App\Core\Audit\Audit;
use App\Core\Billing\Events\PaymentApproved;
use App\Core\Billing\Events\PaymentRejected;
use App\Core\Media\MediaService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Manual mobile-banking payments (bKash/Nagad/Rocket "send money"): the member sends the plan price,
 * then submits the sender number, TrxID and optionally a screenshot. An admin checks the payment app and approves.
 * The amount always comes from the plan, never from the member.
 */
class ManualPaymentService
{
    public const MAX_PENDING_PER_USER = 3;

    public function __construct(private MediaService $media, private SubscriptionService $subscriptions) {}

    public function submit(User $user, Plan $plan, PaymentMethod $method, string $senderNumber, string $transactionId, ?UploadedFile $proof = null): Payment
    {
        // Re-read both rows so the checks use the current database state, not a caller's stale copy.
        $plan = Plan::whereKey($plan->id)->first();
        $method = PaymentMethod::whereKey($method->id)->first();

        if (! $plan || ! $plan->is_active || ! $plan->is_public || $plan->isFree()) {
            throw new BillingException('This plan cannot be bought.');
        }
        if ($plan->isPack() && ! $this->subscriptions->currentPaid($user)) {
            throw new BillingException('Extra credits can only be added to a running paid plan. Choose a plan first.');
        }
        if (! $method || ! $method->is_active || ! $method->isManual()) {
            throw new BillingException('This payment method is not available.');
        }

        $transactionId = strtoupper(trim($transactionId));
        if (Payment::withoutGlobalScope('site')->where('payment_method_id', $method->id)->where('transaction_id', $transactionId)->exists()) {
            throw new BillingException('This transaction ID has already been submitted.');
        }

        $pending = Order::where('user_id', $user->id)->where('status', 'pending')->count();
        if ($pending >= self::MAX_PENDING_PER_USER) {
            throw new BillingException('You already have payments waiting for verification. Please wait until they are checked.');
        }

        $proofMedia = $proof ? $this->media->storeImage($proof, 'payment-proof', 'private', null, $user) : null;

        $payment = DB::transaction(function () use ($user, $plan, $method, $senderNumber, $transactionId, $proofMedia) {
            $order = Order::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'status' => 'pending',
            ]);

            $payment = $order->payments()->create([
                'payment_method_id' => $method->id,
                'sender_number' => $senderNumber,
                'transaction_id' => $transactionId,
                'proof_media_id' => $proofMedia?->id,
                'amount' => $plan->price,
                'status' => 'pending',
            ]);
            $proofMedia?->update(['owner_type' => $payment->getMorphClass(), 'owner_id' => $payment->id]);

            return $payment;
        });

        Audit::record('billing.payment.submitted', $payment, ['method' => $method->key, 'plan' => $plan->code], $user);

        return $payment;
    }

    /** Other payments that used the same screenshot (possible reuse of one receipt). */
    public function duplicatesOf(Payment $payment): Collection
    {
        $hash = $payment->proof?->sha256;
        if (! $hash) {
            return collect();
        }

        return Payment::where('id', '!=', $payment->id)
            ->whereHas('proof', fn ($q) => $q->where('sha256', $hash))
            ->get(['id', 'order_id', 'status', 'transaction_id']);
    }

    public function approve(Payment $payment, User $admin, ?string $note = null): Subscription
    {
        return DB::transaction(function () use ($payment, $admin, $note) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') {
                throw new BillingException('This payment has already been '.$payment->status.'.');
            }

            $payment->update(['status' => 'approved', 'verified_by' => $admin->id, 'verified_at' => now()]);
            $payment->order->update(['status' => 'paid', 'paid_at' => now()]);
            $subscription = $this->subscriptions->activateOrder($payment->order, $admin);

            Audit::record('billing.payment.approved', $payment, ['note' => $note, 'subscription_id' => $subscription->id], $admin);
            DB::afterCommit(fn () => event(new PaymentApproved($payment, $subscription)));

            return $subscription;
        });
    }

    public function reject(Payment $payment, User $admin, string $reason): void
    {
        DB::transaction(function () use ($payment, $admin, $reason) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') {
                throw new BillingException('This payment has already been '.$payment->status.'.');
            }

            $payment->update(['status' => 'rejected', 'rejection_reason' => $reason, 'verified_by' => $admin->id, 'verified_at' => now()]);
            $payment->order->update(['status' => 'cancelled']);

            Audit::record('billing.payment.rejected', $payment, ['reason' => $reason], $admin);
            DB::afterCommit(fn () => event(new PaymentRejected($payment, $reason)));
        });
    }
}
