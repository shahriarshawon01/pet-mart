<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Billing\Feature;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Sites\SiteContext;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Plans with a feature matrix, features, and the payment methods shown to members. */
class PlanAdminController extends AdminController
{
    public function index(): JsonResponse
    {
        return $this->ok([
            'plans' => Plan::withTrashed()->with('planFeatures')->orderBy('sort_order')->get()->map(fn (Plan $p) => $p->toArray() + [
                'deleted' => $p->trashed(),
                'features' => $p->planFeatures->mapWithKeys(fn ($pf) => [$pf->feature_id => ['quota' => $pf->quota, 'enabled' => $pf->enabled]]),
            ]),
            'features' => Feature::orderBy('sort_order')->get(),
            'methods' => PaymentMethod::orderBy('sort_order')->get(),
        ]);
    }

    public function storePlan(Request $request): JsonResponse
    {
        $plan = DB::transaction(function () use ($request) {
            $data = $this->validatedPlan($request);
            $plan = Plan::create($data['plan']);
            $this->syncFeatures($plan, $data['features']);

            return $plan;
        });
        Audit::record('billing.plan.created', $plan);

        return $this->ok(['id' => $plan->id], 'Plan created.', 201);
    }

    public function updatePlan(Request $request, int $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        $data = $this->validatedPlan($request, $plan);
        DB::transaction(function () use ($plan, $data) {
            $plan->update($data['plan']);
            $this->syncFeatures($plan, $data['features']);
        });
        Audit::record('billing.plan.updated', $plan, ['changes' => $plan->getChanges()]);

        return $this->ok(['id' => $plan->id], 'Plan saved. Members who already bought it keep what they bought.');
    }

    public function destroyPlan(int $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        abort_if($plan->code === Plan::FREE_CODE, 422, 'The free plan cannot be deleted. Change its features instead.');
        $plan->update(['is_active' => false]);
        $plan->delete();
        Audit::record('billing.plan.deleted', $plan);

        return $this->ok(null, 'Plan removed from sale. Existing subscriptions are not affected.');
    }

    public function storeFeature(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:50', 'regex:/^[a-z_]+$/', Rule::unique('features')->where('site_id', app(SiteContext::class)->id())],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:quota,boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $feature = Feature::create($data);
        Audit::record('billing.feature.created', $feature);

        return $this->ok(['id' => $feature->id], 'Feature added. Note: new features only work once the app code uses their key.', 201);
    }

    public function saveMethod(Request $request, ?int $id = null): JsonResponse
    {
        $method = $id ? PaymentMethod::findOrFail($id) : new PaymentMethod;
        $data = $request->validate([
            'key' => [$id ? 'prohibited' : 'required', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
            'type' => [$id ? 'prohibited' : 'required', 'in:manual,gateway'],
            'display_name' => ['required', 'string', 'max:60'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'account_type' => ['nullable', 'in:personal,agent,merchant,bank'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
        ]);
        abort_if($data['is_active'] && ($data['type'] ?? $method->type) === 'manual' && blank($data['account_number'] ?? $method->account_number), 422, 'Add the account number before turning on a manual payment method.');
        // Mobile-banking numbers (bKash, Nagad, Rocket) must be a real Bangladesh mobile number; bank accounts are free text.
        if (filled($data['account_number'] ?? null) && ($data['account_type'] ?? null) !== 'bank') {
            $data['account_number'] = preg_replace('/[\s-]+/', '', $data['account_number']);
            // 11-digit mobile number; Rocket account numbers add one check digit (12 digits).
            abort_unless(preg_match('/^01[3-9]\d{8}\d?$/', $data['account_number']), 422, 'Enter a valid mobile number, e.g. 01712345678 (Rocket numbers may have one extra digit at the end).');
        }

        $method->fill($data)->save();
        Audit::record('billing.payment_method.saved', $method, ['account_number' => $method->account_number, 'is_active' => $method->is_active]);

        return $this->ok(['id' => $method->id], 'Payment method saved.', $id ? 200 : 201);
    }

    private function validatedPlan(Request $request, ?Plan $plan = null): array
    {
        $siteId = app(SiteContext::class)->id();
        $data = $request->validate([
            'code' => [$plan ? 'prohibited' : 'required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/', Rule::unique('plans')->where('site_id', $siteId)],
            'kind' => ['sometimes', 'in:'.Plan::KIND_PLAN.','.Plan::KIND_PACK],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            // A top-up pack is always paid and adds credits only; it never sets an end date.
            'price' => ['required', 'numeric', $request->input('kind') === Plan::KIND_PACK ? 'gt:0' : 'min:0', 'max:9999999'],
            'duration_days' => ['nullable', 'integer', 'between:1,3650'],
            'is_active' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
            'features' => ['present', 'array'],
            'features.*.feature_id' => ['required', 'integer', Rule::exists('features', 'id')->where('site_id', $siteId)],
            'features.*.quota' => ['nullable', 'integer', 'min:0'],
            'features.*.enabled' => ['required', 'boolean'],
        ]);

        $attributes = collect($data)->except('features')->all();
        if (($attributes['kind'] ?? $plan?->kind) === Plan::KIND_PACK) {
            if ($plan?->code === Plan::FREE_CODE) {
                throw ValidationException::withMessages(['kind' => 'The free plan cannot be a top-up pack.']);
            }
            $attributes['duration_days'] = null;
        }

        return ['plan' => $attributes, 'features' => $data['features']];
    }

    private function syncFeatures(Plan $plan, array $features): void
    {
        $plan->planFeatures()->whereNotIn('feature_id', array_column($features, 'feature_id'))->delete();
        foreach ($features as $f) {
            $plan->planFeatures()->updateOrCreate(['feature_id' => $f['feature_id']], ['quota' => $f['quota'] ?? null, 'enabled' => $f['enabled']]);
        }
    }
}
