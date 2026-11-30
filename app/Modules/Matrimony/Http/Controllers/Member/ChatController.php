<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Conversation;
use App\Modules\Matrimony\Models\Message;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Services\ChatService;
use App\Modules\Matrimony\Services\ProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends MatrimonyController
{
    public function __construct(private ChatService $chat, private ProfilePresenter $presenter) {}

    public function index(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $conversations = Conversation::where(fn ($q) => $q->where('profile_low_id', $me->id)->orWhere('profile_high_id', $me->id))
            ->whereNotNull('last_message_at')->orderByDesc('last_message_at')->limit(100)->get();
        $others = Profile::withTrashed()->whereIn('id', $conversations->map(fn ($c) => $c->otherThan($me->id)))
            ->with(['religion', 'occupation', 'presentAddress.location', 'primaryPhoto.media'])->get()->keyBy('id');
        $unread = Message::whereIn('conversation_id', $conversations->pluck('id'))->where('sender_profile_id', '!=', $me->id)
            ->whereNull('read_at')->selectRaw('conversation_id, count(*) as n')->groupBy('conversation_id')->pluck('n', 'conversation_id');

        return $this->ok($conversations->map(function (Conversation $c) use ($me, $others, $unread) {
            $other = $others->get($c->otherThan($me->id));

            return [
                'id' => $c->id,
                'profile' => $other && ! $other->trashed() ? $this->presenter->card($other, $me) : null,
                'last_message_at' => $c->last_message_at?->toIso8601String(),
                'unread' => (int) ($unread[$c->id] ?? 0),
            ];
        })->values());
    }

    public function messages(Request $request, int $id): JsonResponse
    {
        $me = $this->me($request);
        $conversation = Conversation::findOrFail($id);
        abort_unless($conversation->includes($me->id), 404);

        $messages = $conversation->messages()->latest('id')
            ->when($request->integer('before'), fn ($q, $before) => $q->where('id', '<', $before))
            ->limit(50)->get()->reverse()->values();
        $this->chat->markRead($conversation, $me);

        return $this->ok($messages->map(fn (Message $m) => [
            'id' => $m->id, 'mine' => (int) $m->sender_profile_id === $me->id, 'body' => $m->body,
            'read_at' => $m->read_at?->toIso8601String(), 'created_at' => $m->created_at?->toIso8601String(),
        ]));
    }

    public function send(Request $request, string $code): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:2000']]);
        $message = $this->chat->send($this->me($request), $this->findByCode($code), $data['body']);

        return $this->ok(['id' => $message->id, 'conversation_id' => $message->conversation_id, 'created_at' => $message->created_at?->toIso8601String()], status: 201);
    }
}
