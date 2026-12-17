<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Billing\EntitlementService;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Block;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\Shortlist;
use App\Modules\Matrimony\Services\AccessPolicy;
use App\Modules\Matrimony\Services\InteractionService;
use App\Modules\Matrimony\Services\ProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Shortlist, blocked list and reports. */
class ListController extends MatrimonyController
{
    public function __construct(private InteractionService $interactions, private ProfilePresenter $presenter) {}

    public function shortlist(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $profiles = Profile::searchable()->visibleTo($me)
            ->whereIn('id', Shortlist::where('profile_id', $me->id)->select('target_profile_id'))
            ->with(['religion', 'occupation', 'presentAddress.location', 'primaryPhoto.media'])->get();

        return $this->ok($profiles->map(fn ($p) => $this->presenter->card($p, $me))->values());
    }

    /**
     * Profiles the member has spent a view credit on, in any plan. They open again for free while the member
     * has a plan with profile views (access_active); after the plan ends they stay listed but locked.
     */
    public function opened(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $me = $this->me($request);
        $profiles = Profile::searchable()->visibleTo($me)
            ->whereIn('id', $entitlements->usedSubjectIds($request->user(), AccessPolicy::PROFILE_VIEW_FEATURE, Profile::class))
            ->with(['religion', 'occupation', 'presentAddress.location', 'primaryPhoto.media'])->latest('id')->get();

        return $this->ok(
            $profiles->map(fn ($p) => $this->presenter->card($p, $me))->values(),
            meta: ['access_active' => $entitlements->includes($request->user(), AccessPolicy::PROFILE_VIEW_FEATURE)],
        );
    }

    public function toggleShortlist(Request $request, string $code): JsonResponse
    {
        $this->interactions->shortlist($this->me($request), $this->findByCode($code), $request->isMethod('post'));

        return $this->ok(null, $request->isMethod('post') ? 'Added to shortlist.' : 'Removed from shortlist.');
    }

    public function blocks(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $rows = Block::where('profile_id', $me->id)->get(['target_profile_id', 'created_at']);
        $codes = Profile::withTrashed()->whereIn('id', $rows->pluck('target_profile_id'))->pluck('profile_code', 'id');

        return $this->ok($rows->map(fn ($b) => ['code' => $codes[$b->target_profile_id] ?? null, 'blocked_at' => $b->created_at])->values());
    }

    public function toggleBlock(Request $request, string $code): JsonResponse
    {
        $this->interactions->block($this->me($request), $this->findByCode($code), $request->isMethod('post'));

        return $this->ok(null, $request->isMethod('post') ? 'Blocked. You will not see each other any more.' : 'Unblocked.');
    }

    public function report(Request $request, string $code): JsonResponse
    {
        $data = $request->validate([
            'reason_id' => ['required', 'integer', 'exists:mat_report_reasons,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->interactions->report($this->me($request), $this->findByCode($code), $data['reason_id'], $data['note'] ?? null);

        return $this->ok(null, 'Thank you. Our team will review this profile.', status: 201);
    }
}
