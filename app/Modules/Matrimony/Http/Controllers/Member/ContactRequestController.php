<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Services\InteractionService;
use App\Modules\Matrimony\Services\ProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Asking for, and granting, access to contact details. */
class ContactRequestController extends MatrimonyController
{
    public function __construct(private InteractionService $interactions, private ProfilePresenter $presenter) {}

    public function index(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $box = $request->validate(['box' => ['nullable', 'in:received,sent']])['box'] ?? 'received';
        [$mine, $other] = $box === 'sent' ? ['requester_profile_id', 'target'] : ['target_profile_id', 'requester'];

        $page = ContactRequest::where($mine, $me->id)->with("$other.religion", "$other.occupation", "$other.presentAddress.location", "$other.primaryPhoto.media")->latest()->paginate(20);

        return $this->ok(collect($page->items())->map(fn (ContactRequest $r) => [
            'id' => $r->id, 'status' => $r->status, 'created_at' => $r->created_at?->toIso8601String(), 'decided_at' => $r->decided_at?->toIso8601String(),
            'profile' => $r->$other ? $this->presenter->card($r->$other, $me) : null,
        ]), meta: ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]);
    }

    public function store(Request $request, string $code): JsonResponse
    {
        $contactRequest = $this->interactions->requestContact($this->me($request), $this->findByCode($code));

        return $this->ok(['id' => $contactRequest->id, 'status' => $contactRequest->status],
            $contactRequest->status === 'approved' ? 'You already have access to these contact details.' : 'Request sent. You will be told when it is approved.', status: 201);
    }

    public function decide(Request $request, int $id, string $action): JsonResponse
    {
        $me = $this->me($request);
        $contactRequest = ContactRequest::where('target_profile_id', $me->id)->findOrFail($id);
        $contactRequest = $this->interactions->decideContactRequest($contactRequest, $action === 'approve', 'owner', $request->user()->id);

        return $this->ok(['id' => $contactRequest->id, 'status' => $contactRequest->status]);
    }
}
