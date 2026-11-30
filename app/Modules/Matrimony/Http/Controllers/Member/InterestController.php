<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Services\InteractionService;
use App\Modules\Matrimony\Services\ProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InterestController extends MatrimonyController
{
    public function __construct(private InteractionService $interactions, private ProfilePresenter $presenter) {}

    public function index(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $box = $request->validate(['box' => ['nullable', 'in:received,sent']])['box'] ?? 'received';
        [$mine, $other] = $box === 'sent' ? ['sender_profile_id', 'receiver'] : ['receiver_profile_id', 'sender'];

        $page = Interest::where($mine, $me->id)->with("$other.religion", "$other.occupation", "$other.presentAddress.location", "$other.primaryPhoto.media")->latest()->paginate(20);

        return $this->ok(collect($page->items())->map(fn (Interest $i) => [
            'id' => $i->id, 'status' => $i->status, 'message' => $i->message, 'created_at' => $i->created_at?->toIso8601String(),
            'profile' => $i->$other ? $this->presenter->card($i->$other, $me) : null,
        ]), meta: ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]);
    }

    public function store(Request $request, string $code): JsonResponse
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:300']]);
        $interest = $this->interactions->sendInterest($this->me($request), $this->findByCode($code), $data['message'] ?? null);

        return $this->ok(['id' => $interest->id, 'status' => $interest->status], 'Interest sent.', status: 201);
    }

    public function respond(Request $request, int $id, string $action): JsonResponse
    {
        $me = $this->me($request);
        $interest = Interest::findOrFail($id);
        $interest = $action === 'withdraw'
            ? $this->interactions->withdrawInterest($me, $interest)
            : $this->interactions->respondToInterest($me, $interest, $action === 'accept');

        return $this->ok(['id' => $interest->id, 'status' => $interest->status]);
    }
}
