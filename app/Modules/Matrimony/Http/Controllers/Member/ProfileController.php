<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Billing\EntitlementService;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Services\ProfilePresenter;
use App\Modules\Matrimony\Services\ProfileRules;
use App\Modules\Matrimony\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The member's own biodata: create, edit section by section, submit, hide. */
class ProfileController extends MatrimonyController
{
    public function __construct(private ProfileService $profiles, private ProfilePresenter $presenter) {}

    public function show(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $profile = Profile::where('user_id', $request->user()->id)->first();

        return $this->ok([
            'user' => $request->user()->only(['id', 'name', 'phone']),
            'profile' => $profile ? $this->presenter->own($profile) : null,
            'missing' => $profile ? $this->profiles->missingForSubmit($profile) : null,
            'entitlements' => $entitlements->summary($request->user()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_if(Profile::where('user_id', $request->user()->id)->exists(), 409, 'You already have a profile.');
        $data = $request->validate(ProfileRules::for('basic', creating: true));

        $profile = $this->profiles->createDraft($request->user(), $data);

        return $this->ok($this->presenter->own($profile), 'Profile started. Fill in the remaining sections and submit it for review.', status: 201);
    }

    public function update(Request $request, string $section): JsonResponse
    {
        abort_unless(in_array($section, ProfileRules::SECTIONS, true), 404);
        $profile = $this->me($request);
        abort_if(in_array($profile->status, [ProfileStatus::Pending, ProfileStatus::Suspended], true), 423,
            $profile->status === ProfileStatus::Pending ? 'Your profile is being reviewed. You can edit it after the review.' : 'Your profile is suspended. Please contact support.');

        $data = $request->validate(ProfileRules::for($section));
        $result = $this->profiles->updateSection($profile, $section, $data);

        return $this->ok($this->presenter->own($profile->fresh()), $result['applied']
            ? 'Saved.'
            : 'Saved. The change will appear on your profile after a quick review.');
    }

    public function submit(Request $request): JsonResponse
    {
        $profile = $this->profiles->submit($this->me($request));

        return $this->ok($this->presenter->own($profile), 'Submitted. We will review your profile shortly.');
    }

    public function settings(Request $request): JsonResponse
    {
        $profile = $this->me($request);
        $data = $request->validate([
            'photo_visibility' => ['sometimes', 'in:all,members,accepted'],
            'hidden' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('hidden', $data)) {
            abort_unless(in_array($profile->status, [ProfileStatus::Active, ProfileStatus::Hidden], true), 422, 'Only an approved profile can be hidden or shown.');
            $profile->status = $data['hidden'] ? ProfileStatus::Hidden : ProfileStatus::Active;
        }
        if (isset($data['photo_visibility'])) {
            $profile->photo_visibility = $data['photo_visibility'];
        }
        $profile->save();

        return $this->ok($this->presenter->own($profile), 'Settings saved.');
    }
}
