<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Billing\EntitlementService;
use App\Core\Billing\ManualPaymentService;
use App\Core\Billing\Order;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\PlanFeature;
use App\Core\Billing\SubscriptionService;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Rules\BdMobile;
use App\Services\ImageStorage;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Plans, manual mobile-banking payment, and the member's current plan. */
class BillingController extends MatrimonyController
{
    public function plans(): JsonResponse
    {
        $plans = Plan::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->with('planFeatures.feature')->get();

        return $this->ok($plans->map(fn (Plan $p) => [
            'id' => $p->id, 'code' => $p->code, 'kind' => $p->kind, 'name' => $p->name, 'description' => $p->description,
            'price' => (float) $p->price, 'currency' => $p->currency, 'duration_days' => $p->duration_days,
            'features' => $p->planFeatures->where('enabled', true)->map(fn (PlanFeature $pf) => [
                'key' => $pf->feature->key, 'name' => $pf->feature->name, 'type' => $pf->feature->type, 'quota' => $pf->quota,
            ])->values(),
        ]));
    }

    public function methods(): JsonResponse
    {
        // Every manual method is listed so members always see the options (bKash, Nagad, Rocket).
        // One that is off or has no number yet is shown as unavailable, without a number.
        $methods = PaymentMethod::where('type', 'manual')->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'key', 'display_name', 'account_number', 'account_type', 'instructions', 'is_active'])
            ->map(function (PaymentMethod $m) {
                $available = $m->is_active && filled($m->account_number);

                return [
                    'id' => $m->id, 'key' => $m->key, 'display_name' => $m->display_name, 'available' => $available,
                    'account_number' => $available ? $m->account_number : null,
                    'account_type' => $m->account_type,
                    'instructions' => $available ? $m->instructions : null,
                ];
            });

        return $this->ok($methods);
    }

    public function pay(Request $request, ManualPaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'payment_method_id' => ['required', 'integer'],
            'sender_number' => ['required', 'string', new BdMobile],
            'transaction_id' => ['required', 'string', 'regex:/^[A-Za-z0-9]{6,30}$/'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', ImageStorage::RULES],
        ], ['transaction_id.regex' => 'Enter the Transaction ID (TrxID) exactly as shown in the payment app.']);

        $payment = $payments->submit(
            $request->user(),
            Plan::findOrFail($data['plan_id']),
            PaymentMethod::findOrFail($data['payment_method_id']),
            PhoneNumber::local($data['sender_number']),
            $data['transaction_id'],
            $request->file('screenshot'),
        );

        return $this->ok(['payment_id' => $payment->id, 'invoice_no' => $payment->order->fresh()->invoice_no, 'status' => 'pending'],
            'Payment submitted. We will verify it and activate your plan, usually within a few hours.', status: 201);
    }

    public function orders(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)->with(['plan:id,name,code', 'payments.method:id,display_name'])->latest()->limit(50)->get();

        return $this->ok($orders->map(fn (Order $o) => [
            'invoice_no' => $o->invoice_no, 'plan' => $o->plan?->name, 'amount' => (float) $o->amount, 'currency' => $o->currency,
            'status' => $o->status, 'created_at' => $o->created_at?->toIso8601String(), 'paid_at' => $o->paid_at?->toIso8601String(),
            'payments' => $o->payments->map(fn ($p) => ['method' => $p->method?->display_name, 'transaction_id' => $p->transaction_id, 'status' => $p->status, 'rejection_reason' => $p->rejection_reason])->values(),
        ]));
    }

    public function subscription(Request $request, SubscriptionService $subscriptions, EntitlementService $entitlements): JsonResponse
    {
        $current = $subscriptions->currentOrFree($request->user());

        return $this->ok([
            'plan' => $current?->plan_snapshot['name'] ?? null,
            'code' => $current?->plan_snapshot['code'] ?? null,
            'paid' => $current !== null && $current->source !== 'free',     // top-up packs need a paid plan
            'packs' => $current?->plan_snapshot['packs'] ?? [],
            'starts_at' => $current?->starts_at?->toIso8601String(),
            'ends_at' => $current?->ends_at?->toIso8601String(),
            'features' => $entitlements->summary($request->user()),
        ]);
    }
}
