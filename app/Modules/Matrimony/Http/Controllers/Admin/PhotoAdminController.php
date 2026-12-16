<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\ProfilePhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhotoAdminController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']])['status'] ?? 'pending';
        $page = ProfilePhoto::where('status', $status)->whereHas('profile')->with(['media', 'profile:id,profile_code,display_name,gender'])->oldest()->paginate($this->perPage($request, 30));

        return $this->ok($this->paginated($page, fn (ProfilePhoto $ph) => [
            'id' => $ph->id, 'url' => $ph->media?->publicUrl(), 'status' => $ph->status, 'is_primary' => $ph->is_primary,
            'profile' => ['id' => $ph->profile->id, 'code' => $ph->profile->profile_code, 'name' => $ph->profile->display_name, 'gender' => $ph->profile->gender->value],
            'uploaded_at' => $ph->created_at?->toIso8601String(),
        ]));
    }

    public function approve(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:100'], 'ids.*' => ['integer']])['ids'];
        $photos = ProfilePhoto::whereIn('id', $ids)->where('status', 'pending')->get();
        foreach ($photos as $photo) {
            $photo->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'rejection_reason' => null]);
            Audit::record('matrimony.photo.approved', $photo);
        }

        return $this->ok(['approved' => $photos->count()], $photos->count().' photo(s) approved.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']])['reason'];
        $photo = ProfilePhoto::findOrFail($id);
        $photo->update(['status' => 'rejected', 'is_primary' => false, 'rejection_reason' => $reason, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        Audit::record('matrimony.photo.rejected', $photo, ['reason' => $reason]);

        return $this->ok(null, 'Photo rejected.');
    }
}
