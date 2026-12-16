<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Media\MediaService;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Verification;
use App\Services\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** NID + selfie identity check. Files are private; only staff with the verification permission can open them. */
class VerificationController extends MatrimonyController
{
    public function store(Request $request, MediaService $media): JsonResponse
    {
        $profile = $this->me($request);
        $image = ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120', ImageStorage::RULES];
        $data = $request->validate([
            'nid_number' => ['required', 'string', 'regex:/^(\d{10}|\d{13}|\d{17})$/'],
            'nid_front' => ['required', ...$image],
            'nid_back' => ['nullable', ...$image],
            'selfie' => ['required', ...$image],
        ], ['nid_number.regex' => 'Enter a 10, 13 or 17 digit NID number.']);

        abort_if($profile->verifications()->where('status', 'pending')->exists(), 422, 'Your documents are already being checked.');
        abort_if($profile->verified_at !== null, 422, 'Your profile is already verified.');

        $store = fn (string $field) => $request->hasFile($field) ? $media->storeImage($request->file($field), 'nid', 'private', $profile, $request->user())->id : null;

        Verification::create([
            'profile_id' => $profile->id,
            'nid_number' => $data['nid_number'],
            'nid_front_media_id' => $store('nid_front'),
            'nid_back_media_id' => $store('nid_back'),
            'selfie_media_id' => $store('selfie'),
            'status' => 'pending',
        ]);

        return $this->ok(['status' => 'pending'], 'Documents received. We will check them shortly.', status: 201);
    }
}
