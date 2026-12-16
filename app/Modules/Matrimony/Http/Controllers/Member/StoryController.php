<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Media\MediaService;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\SuccessStory;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Success stories: members submit, staff publish (only with consent). */
class StoryController extends MatrimonyController
{
    public function index(): JsonResponse
    {
        $stories = SuccessStory::where('status', 'published')->with('photo')->latest('published_at')->paginate(12);

        return $this->ok(collect($stories->items())->map(fn (SuccessStory $s) => [
            'id' => $s->id, 'title' => $s->title, 'story' => $s->story, 'photo' => $s->photo?->publicUrl(), 'published_at' => $s->published_at?->toIso8601String(),
        ]), meta: ['current_page' => $stories->currentPage(), 'last_page' => $stories->lastPage()]);
    }

    public function store(Request $request, MediaService $media): JsonResponse
    {
        $me = $this->me($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'story' => ['required', 'string', 'min:30', 'max:5000'],
            'partner_code' => ['nullable', 'string', 'exists:mat_profiles,profile_code'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', ImageStorage::RULES],
            'consent_given' => ['accepted'],
        ]);

        SuccessStory::create([
            'profile_id' => $me->id,
            'partner_profile_id' => isset($data['partner_code']) ? Profile::where('profile_code', $data['partner_code'])->value('id') : null,
            'title' => $data['title'],
            'story' => $data['story'],
            'photo_media_id' => $request->hasFile('photo') ? $media->storeImage($request->file('photo'), 'story', 'public', $me, $request->user())->id : null,
            'consent_given' => true,
            'status' => 'pending',
        ]);

        return $this->ok(null, 'Thank you for sharing your story. We will publish it after review.', status: 201);
    }
}
