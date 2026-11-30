<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Core\Audit\AuditLog;
use App\Core\Media\MediaService;
use App\Core\Sites\SiteContext;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Models\User;
use App\Modules\Matrimony\Listeners\AdminAlerts;
use App\Modules\Matrimony\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** SMS templates, account deletion requests and the audit log for the matrimony site. */
class SystemAdminController extends AdminController
{
    public function __construct(private SiteContext $sites) {}

    public function smsTemplates(): JsonResponse
    {
        return $this->ok(DB::table('sms_templates')->where('site_id', $this->sites->id())->orderBy('key')->get());
    }

    public function updateSmsTemplate(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['body_bn' => ['required', 'string', 'max:640'], 'body_en' => ['nullable', 'string', 'max:640'], 'status' => ['required', 'boolean']]);
        $updated = DB::table('sms_templates')->where('site_id', $this->sites->id())->where('id', $id)->update($data + ['updated_at' => now()]);
        abort_unless($updated, 404);
        Audit::record('matrimony.sms_template.updated', null, ['template_id' => $id]);

        return $this->ok(null, 'Template saved.');
    }

    public function deletionRequests(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,processed,cancelled']])['status'] ?? 'pending';
        $rows = DB::table('account_deletion_requests as r')->join('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('mat_profiles as p', 'p.user_id', '=', 'r.user_id')
            ->where('r.site_id', $this->sites->id())->where('r.status', $status)
            ->select('r.id', 'r.reason', 'r.status', 'r.created_at', 'r.processed_at', 'u.name', 'u.phone', 'p.profile_code')
            ->orderBy('r.created_at')->paginate($this->perPage($request));

        return $this->ok($this->paginated($rows, fn ($r) => (array) $r));
    }

    /**
     * Removes the member's matrimony data: profile (soft-deleted), contact details, photos, identity documents,
     * matrimony tokens and site membership. The account itself stays for other sites (e.g. PetMart).
     */
    public function processDeletion(Request $request, int $id, MediaService $media): JsonResponse
    {
        $row = DB::table('account_deletion_requests')->where('site_id', $this->sites->id())->where('id', $id)->where('status', 'pending')->first();
        abort_unless($row, 404);
        $user = User::findOrFail($row->user_id);
        $profile = Profile::where('user_id', $user->id)->first();

        DB::transaction(function () use ($row, $user, $profile, $media, $request) {
            if ($profile) {
                $profile->contact()->delete();
                foreach ($profile->photos()->with('media')->get() as $photo) {
                    $photo->media && $media->delete($photo->media);
                    $photo->delete();
                }
                foreach ($profile->verifications()->with(['nidFront', 'nidBack', 'selfie'])->get() as $v) {
                    foreach ([$v->nidFront, $v->nidBack, $v->selfie] as $m) {
                        $m && $media->delete($m);
                    }
                    $v->delete();
                }
                $profile->update(['status' => 'suspended', 'about' => null, 'display_name' => 'Deleted member']);
                $profile->delete();
            }
            $user->tokens()->where('abilities', 'like', '%site:matrimony%')->delete();
            $user->sites()->detach($this->sites->id());
            DB::table('account_deletion_requests')->where('id', $row->id)->update(['status' => 'processed', 'processed_by' => $request->user()->id, 'processed_at' => now(), 'updated_at' => now()]);
        });
        Audit::record('matrimony.account.deleted', $profile, ['user_id' => $user->id]);
        AdminAlerts::deletionHandled((int) $row->id);

        return $this->ok(null, 'Matrimony data removed.');
    }

    public function audit(Request $request): JsonResponse
    {
        $f = $request->validate(['action' => ['nullable', 'string', 'max:60'], 'actor_id' => ['nullable', 'integer']]);
        $page = AuditLog::where('site_id', $this->sites->id())
            ->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', 'like', $v.'%'))
            ->when($f['actor_id'] ?? null, fn ($q, $v) => $q->where('actor_id', $v))
            ->with('actor:id,name')->latest('id')->paginate($this->perPage($request, 50));

        return $this->ok($this->paginated($page, fn (AuditLog $l) => $l->only(['id', 'action', 'subject_type', 'subject_id', 'meta', 'ip', 'created_at']) + ['actor' => $l->actor?->name]));
    }
}
