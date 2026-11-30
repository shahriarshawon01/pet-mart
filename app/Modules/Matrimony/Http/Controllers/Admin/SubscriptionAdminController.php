<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Billing\Plan;
use App\Core\Billing\Subscription;
use App\Core\Billing\SubscriptionService;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionAdminController extends AdminController
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => ['nullable', 'in:active,expired,cancelled,all'], 'source' => ['nullable', 'in:payment,admin_grant,free'], 'keyword' => ['nullable', 'string', 'max:60']]);

        $page = Subscription::query()
            ->when(($f['status'] ?? 'active') !== 'all', fn ($q) => $q->where('status', $f['status'] ?? 'active'))
            ->when($f['source'] ?? null, fn ($q, $v) => $q->where('source', $v), fn ($q) => $q->where('source', '!=', 'free'))
            ->when($f['keyword'] ?? null, fn ($q, $kw) => $q->whereHas('user', fn ($u) => $u->where('phone', 'like', $this->like($kw))->orWhere('name', 'like', $this->like($kw))))
            ->with('user:id,name,phone')->latest()->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (Subscription $s) => [
            'id' => $s->id, 'member' => $s->user?->only(['id', 'name', 'phone']), 'plan' => $s->plan_snapshot['name'] ?? null,
            'status' => $s->status, 'source' => $s->source, 'starts_at' => $s->starts_at?->toIso8601String(), 'ends_at' => $s->ends_at?->toIso8601String(),
        ]));
    }

    public function grant(Request $request): JsonResponse
    {
        $data = $request->validate(['profile_code' => ['required', 'string', 'exists:mat_profiles,profile_code'], 'plan_id' => ['required', 'integer'], 'days' => ['nullable', 'integer', 'between:1,3650'], 'note' => ['nullable', 'string', 'max:300']]);
        $profile = Profile::where('profile_code', $data['profile_code'])->firstOrFail();
        $sub = $this->subscriptions->grant($profile->user, Plan::findOrFail($data['plan_id']), $request->user(), $data['days'] ?? null);

        return $this->ok(['id' => $sub->id, 'ends_at' => $sub->ends_at?->toIso8601String()], 'Plan granted.', 201);
    }

    public function extend(Request $request, int $id): JsonResponse
    {
        $days = $request->validate(['days' => ['required', 'integer', 'between:1,3650']])['days'];
        $sub = $this->subscriptions->extend(Subscription::findOrFail($id), $days, $request->user());

        return $this->ok(['id' => $sub->id, 'ends_at' => $sub->ends_at?->toIso8601String()], "Extended by {$days} days.");
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']])['reason'];
        $this->subscriptions->cancel(Subscription::findOrFail($id), $request->user(), $reason);

        return $this->ok(null, 'Subscription cancelled.');
    }
}
