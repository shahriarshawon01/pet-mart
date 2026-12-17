<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Billing\ManualPaymentService;
use App\Core\Billing\Payment;
use App\Core\Media\MediaService;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manual payment verification queue. Each row carries warnings that help catch fraud:
 * the same screenshot used before, several payments from one sender number, amount mismatch.
 */
class PaymentAdminController extends AdminController
{
    public function __construct(private ManualPaymentService $payments, private MediaService $media) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected,all'], 'keyword' => ['nullable', 'string', 'max:60']]);
        $status = $f['status'] ?? 'pending';

        $page = Payment::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($f['keyword'] ?? null, function ($q, $kw) {
                $term = $this->like($kw);
                $q->where(fn ($w) => $w->where('transaction_id', 'like', $term)->orWhere('sender_number', 'like', $term)
                    ->orWhereHas('order', fn ($o) => $o->where('invoice_no', 'like', $term)));
            })
            ->with(['order.user:id,name,phone', 'order.plan:id,name,code,price', 'method:id,key,display_name', 'proof', 'verifier:id,name'])
            ->latest('created_at')->latest('id') // newest first on every tab
            ->paginate($this->perPage($request, 25));

        $senders = Payment::whereIn('sender_number', collect($page->items())->pluck('sender_number')->filter())
            ->select('sender_number', DB::raw('count(*) as n'))->groupBy('sender_number')->pluck('n', 'sender_number');

        $result = $this->paginated($page, fn (Payment $p) => $this->present($p, $request, $senders));
        $result['counts'] = Payment::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');

        return $this->ok($result);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        $subscription = $this->payments->approve(Payment::findOrFail($id), $request->user(), $note);

        return $this->ok(['subscription_id' => $subscription->id, 'ends_at' => $subscription->ends_at?->toIso8601String()], 'Payment approved. The plan is active.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'];
        $this->payments->reject(Payment::findOrFail($id), $request->user(), $reason);

        return $this->ok(null, 'Payment rejected. The member has been told why.');
    }

    private function present(Payment $p, Request $request, $senders): array
    {
        $expected = (float) ($p->order?->plan?->price ?? 0);
        $warnings = [];
        if ($duplicates = $this->payments->duplicatesOf($p)->pluck('id')->all()) {
            $warnings[] = ['code' => 'DUPLICATE_SCREENSHOT', 'payment_ids' => $duplicates];
        }
        if (($senders[$p->sender_number] ?? 0) > 3) {
            $warnings[] = ['code' => 'MANY_PAYMENTS_FROM_SENDER', 'count' => $senders[$p->sender_number]];
        }
        if ((float) $p->amount !== $expected) {
            $warnings[] = ['code' => 'AMOUNT_DIFFERS_FROM_PLAN', 'plan_price' => $expected];
        }

        return [
            'id' => $p->id,
            'invoice_no' => $p->order?->invoice_no,
            'member' => $p->order?->user ? ['id' => $p->order->user->id, 'name' => $p->order->user->name, 'phone' => $p->order->user->phone] : null,
            'plan' => $p->order?->plan?->name,
            'method' => $p->method?->display_name,
            'sender_number' => $p->sender_number,
            'transaction_id' => $p->transaction_id,
            'amount' => (float) $p->amount,
            'status' => $p->status,
            'rejection_reason' => $p->rejection_reason,
            'proof_url' => $p->status === 'pending' && $p->proof ? $this->media->privateUrl($p->proof, $request->user()) : null,
            'warnings' => $warnings,
            'verified_by' => $p->verifier?->name,
            'verified_at' => $p->verified_at?->toIso8601String(),
            'submitted_at' => $p->created_at?->toIso8601String(),
        ];
    }
}
