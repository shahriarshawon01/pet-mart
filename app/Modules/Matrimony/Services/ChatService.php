<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Billing\EntitlementService;
use App\Core\Billing\QuotaExceededException;
use App\Modules\Matrimony\Models\Conversation;
use App\Modules\Matrimony\Models\Message;
use App\Modules\Matrimony\Models\Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Chat is allowed only between connected members (accepted interest or approved contact request) on a plan with chat. */
class ChatService
{
    public function __construct(private AccessPolicy $access, private EntitlementService $entitlements) {}

    public function canChat(Profile $me, Profile $other): bool
    {
        return $this->access->canInteract($me, $other) && $this->access->isConnected($me, $other);
    }

    public function send(Profile $me, Profile $other, string $body): Message
    {
        if (! $this->canChat($me, $other)) {
            throw ValidationException::withMessages(['conversation' => 'You can message a member after they accept your interest.']);
        }
        if (! $this->entitlements->allows($me->user, 'chat')) {
            throw new QuotaExceededException('chat');
        }

        return DB::transaction(function () use ($me, $other, $body) {
            $conversation = Conversation::between($me->id, $other->id);
            $message = $conversation->messages()->create(['sender_profile_id' => $me->id, 'body' => trim($body)]);
            $conversation->update(['last_message_at' => now()]);

            return $message;
        });
    }

    public function markRead(Conversation $conversation, Profile $me): int
    {
        return $conversation->messages()->where('sender_profile_id', '!=', $me->id)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
