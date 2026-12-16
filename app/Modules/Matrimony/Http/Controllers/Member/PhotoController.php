<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Media\MediaService;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\ProfilePhoto;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Profile photos. Each upload waits for staff approval before anyone else can see it. */
class PhotoController extends MatrimonyController
{
    public function store(Request $request, MediaService $media): JsonResponse
    {
        $profile = $this->me($request);
        $request->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', ImageStorage::RULES]]);
        abort_if($profile->photos()->count() >= config('matrimony.max_photos'), 422, 'You can upload up to '.config('matrimony.max_photos').' photos.');

        $stored = $media->storeImage($request->file('photo'), 'profile-photo', 'public', $profile, $request->user());
        $photo = $profile->photos()->create([
            'media_id' => $stored->id,
            'is_primary' => ! $profile->photos()->where('is_primary', true)->exists(),
            'status' => 'pending',
            'sort_order' => (int) $profile->photos()->max('sort_order') + 1,
        ]);

        return $this->ok(['id' => $photo->id, 'url' => $stored->publicUrl(), 'status' => 'pending', 'is_primary' => $photo->is_primary], 'Photo uploaded. It will be visible after review.', status: 201);
    }

    public function primary(Request $request, int $id): JsonResponse
    {
        $profile = $this->me($request);
        $photo = $profile->photos()->findOrFail($id);

        DB::transaction(function () use ($profile, $photo) {
            $profile->photos()->update(['is_primary' => false]);
            $photo->update(['is_primary' => true]);
        });

        return $this->ok(null, 'Main photo changed.');
    }

    public function destroy(Request $request, int $id, MediaService $media): JsonResponse
    {
        $profile = $this->me($request);
        /** @var ProfilePhoto $photo */
        $photo = $profile->photos()->with('media')->findOrFail($id);

        DB::transaction(function () use ($profile, $photo, $media) {
            $wasPrimary = $photo->is_primary;
            $photo->delete();
            $photo->media && $media->delete($photo->media);
            if ($wasPrimary) {
                $profile->photos()->orderBy('sort_order')->first()?->update(['is_primary' => true]);
            }
        });

        return $this->ok(null, 'Photo deleted.');
    }
}
