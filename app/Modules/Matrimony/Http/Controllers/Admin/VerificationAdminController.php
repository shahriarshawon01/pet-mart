<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Media\MediaService;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\Verification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** NID + selfie review. Opening a case creates short-lived signed links, and each is audited. */
class VerificationAdminController extends AdminController
{
    public function __construct(private MediaService $media) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']])['status'] ?? 'pending';
        $page = Verification::where('status', $status)->with('profile:id,profile_code,display_name,birth_date,gender')->oldest()->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (Verification $v) => [
            'id' => $v->id, 'status' => $v->status, 'submitted_at' => $v->created_at?->toIso8601String(),
            'profile' => $v->profile ? ['id' => $v->profile->id, 'code' => $v->profile->profile_code, 'name' => $v->profile->display_name] : null,
        ]));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $v = Verification::with(['profile.primaryPhoto.media', 'nidFront', 'nidBack', 'selfie'])->findOrFail($id);
        $link = fn ($m) => $m ? $this->media->privateUrl($m, $request->user()) : null;
        Audit::record('matrimony.verification.opened', $v);

        return $this->ok([
            'id' => $v->id,
            'status' => $v->status,
            'note' => $v->note,
            'nid_number' => $v->nid_number,
            'nid_front' => $link($v->nidFront),
            'nid_back' => $link($v->nidBack),
            'selfie' => $link($v->selfie),
            'profile' => [
                'id' => $v->profile->id, 'code' => $v->profile->profile_code, 'name' => $v->profile->display_name,
                'birth_date' => $v->profile->birth_date?->toDateString(), 'photo' => $v->profile->primaryPhoto?->media?->publicUrl(),
            ],
            'links_expire_in_minutes' => (int) config('platform.private_media_ttl'),
        ]);
    }

    public function decide(Request $request, int $id, string $action): JsonResponse
    {
        $data = $request->validate(['note' => [$action === 'reject' ? 'required' : 'nullable', 'string', 'max:500']]);
        $v = Verification::findOrFail($id);
        abort_unless($v->status === 'pending', 422, 'This verification has already been reviewed.');

        DB::transaction(function () use ($v, $action, $data, $request) {
            $v->update(['status' => $action === 'approve' ? 'approved' : 'rejected', 'note' => $data['note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            if ($action === 'approve') {
                $v->profile->update(['verified_at' => now()]);
            }
            Audit::record($action === 'approve' ? 'matrimony.verification.approved' : 'matrimony.verification.rejected', $v, ['note' => $data['note'] ?? null]);
        });

        return $this->ok(null, $action === 'approve' ? 'Verified. The profile now shows the verified badge.' : 'Verification rejected.');
    }
}
