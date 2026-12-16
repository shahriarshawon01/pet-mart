<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Services\InteractionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Staff can answer contact requests for members who asked for help (assisted service) or are slow to respond. */
class ContactRequestAdminController extends AdminController
{
    public function __construct(private InteractionService $interactions) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,approved,declined,expired,cancelled']])['status'] ?? 'pending';
        $page = ContactRequest::where('status', $status)->with(['requester:id,profile_code,display_name', 'target:id,profile_code,display_name,created_via'])->oldest()->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (ContactRequest $r) => [
            'id' => $r->id, 'status' => $r->status, 'created_at' => $r->created_at?->toIso8601String(), 'decided_by_type' => $r->decided_by_type, 'admin_note' => $r->admin_note,
            'requester' => $r->requester ? ['id' => $r->requester->id, 'code' => $r->requester->profile_code, 'name' => $r->requester->display_name] : null,
            'target' => $r->target ? ['id' => $r->target->id, 'code' => $r->target->profile_code, 'name' => $r->target->display_name, 'assisted' => $r->target->created_via !== 'self'] : null,
        ]));
    }

    public function decide(Request $request, int $id, string $action): JsonResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']])['note'];
        $contactRequest = $this->interactions->decideContactRequest(ContactRequest::findOrFail($id), $action === 'approve', 'admin', $request->user()->id, $note);
        Audit::record("matrimony.contact_request.{$contactRequest->status}", $contactRequest, ['note' => $note]);

        return $this->ok(['id' => $contactRequest->id, 'status' => $contactRequest->status]);
    }
}
