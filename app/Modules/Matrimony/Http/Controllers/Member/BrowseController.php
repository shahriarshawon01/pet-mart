<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Billing\EntitlementService;
use App\Modules\Matrimony\Enums\MaritalStatus;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileView;
use App\Modules\Matrimony\Services\AccessPolicy;
use App\Modules\Matrimony\Services\ProfilePresenter;
use App\Modules\Matrimony\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Search and profile pages. Guests may browse cards (initials, blurred photos); opening a profile needs a plan. */
class BrowseController extends MatrimonyController
{
    public function __construct(private ProfilePresenter $presenter, private AccessPolicy $access) {}

    public static function filterRules(): array
    {
        return [
            'gender' => ['nullable', 'in:male,female'],
            'age_min' => ['nullable', 'integer', 'between:18,80'],
            'age_max' => ['nullable', 'integer', 'between:18,80'],
            'height_min_cm' => ['nullable', 'integer', 'between:120,230'],
            'height_max_cm' => ['nullable', 'integer', 'between:120,230'],
            'religion_ids' => ['nullable', 'array', 'max:10'],
            'religion_ids.*' => ['integer'],
            'marital_statuses' => ['nullable', 'array'],
            'marital_statuses.*' => [Rule::in(MaritalStatus::values())],
            'education_level_ids' => ['nullable', 'array', 'max:10'],
            'education_level_ids.*' => ['integer'],
            'occupation_ids' => ['nullable', 'array', 'max:20'],
            'occupation_ids.*' => ['integer'],
            'country_id' => ['nullable', 'integer'],
            'location_ids' => ['nullable', 'array', 'max:20'],
            'location_ids.*' => ['integer'],
            'verified' => ['nullable', 'boolean'],
            'with_photo' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(SearchService::SORTS)],
        ];
    }

    public function index(Request $request, SearchService $search): JsonResponse
    {
        $filters = $request->validate(self::filterRules() + ['per_page' => ['nullable', 'integer', 'between:1,50']]);
        $viewer = $this->optionalProfile($request);
        $page = $search->query($filters, $viewer)->paginate($filters['per_page'] ?? 20);

        return $this->ok(
            collect($page->items())->map(fn ($p) => $this->presenter->card($p, $viewer))->values(),
            meta: ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'guest' => $viewer === null],
        );
    }

    /**
     * A full profile needs a login, the member's own biodata, and a paid plan with profile views left
     * (one credit per new profile; see AccessPolicy::openProfile). The app sends the member to the plans page on 402.
     */
    public function show(Request $request, string $code, EntitlementService $entitlements): JsonResponse
    {
        $profile = $this->findByCode($code);
        $user = $this->optionalUser($request);
        if (! $user) {
            return $this->fail('Please log in to open profiles.', 401, 'LOGIN_REQUIRED');
        }
        $viewer = Profile::where('user_id', $user->id)->first();
        if (! $viewer) {
            return $this->fail('Please create your biodata before opening profiles.', 403, 'PROFILE_REQUIRED');
        }
        abort_unless($this->access->canView($viewer, $profile), 404);

        $data = $this->presenter->detail($profile, $viewer);
        if ($viewer->id !== $profile->id) {
            $spent = $this->access->openProfile($viewer, $profile); // 402 QUOTA_EXCEEDED when no views are left
            ProfileView::insertOrIgnore(['viewer_profile_id' => $viewer->id, 'viewed_profile_id' => $profile->id, 'viewed_on' => now()->toDateString()]);
            // Lets the app say "1 profile view used, N left" (remaining null = unlimited).
            $data['view_credit'] = ['spent' => $spent, 'remaining' => $entitlements->remaining($user, AccessPolicy::PROFILE_VIEW_FEATURE)];
        }

        return $this->ok($data);
    }
}
