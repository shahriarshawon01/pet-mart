<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Billing\EntitlementService;
use App\Modules\Matrimony\Models\Block;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\Report;
use App\Modules\Matrimony\Models\Shortlist;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Member-to-member actions. Paid actions spend credits through EntitlementService. */
class InteractionService
{
    public function __construct(private AccessPolicy $access, private EntitlementService $entitlements, private Notifier $notifier) {}

    public function sendInterest(Profile $from, Profile $to, ?string $message): Interest
    {
        $this->assertCanInteract($from, $to);
        if (Interest::where('sender_profile_id', $from->id)->where('receiver_profile_id', $to->id)->exists()) {
            $this->fail('interest', 'You have already sent an interest to this profile.');
        }

        $interest = DB::transaction(function () use ($from, $to, $message) {
            $interest = Interest::create(['sender_profile_id' => $from->id, 'receiver_profile_id' => $to->id, 'message' => $message, 'status' => 'pending']);
            $this->entitlements->consume($from->user, 'send_interest', $to);

            return $interest;
        });
        $this->notifier->sms($to->user, 'interest_received', ['code' => $from->profile_code]);

        return $interest;
    }

    public function respondToInterest(Profile $me, Interest $interest, bool $accept): Interest
    {
        if ((int) $interest->receiver_profile_id !== $me->id || $interest->status !== 'pending') {
            $this->fail('interest', 'This interest cannot be answered.');
        }
        $interest->update(['status' => $accept ? 'accepted' : 'declined', 'responded_at' => now()]);

        return $interest;
    }

    public function withdrawInterest(Profile $me, Interest $interest): Interest
    {
        if ((int) $interest->sender_profile_id !== $me->id || $interest->status !== 'pending') {
            $this->fail('interest', 'This interest cannot be withdrawn.');
        }
        $interest->update(['status' => 'withdrawn']);

        return $interest;
    }

    /** Spends a contact credit (once per target) and asks the owner for permission. */
    public function requestContact(Profile $from, Profile $to): ContactRequest
    {
        $this->assertCanInteract($from, $to);
        if (! $to->contact()->exists()) {
            $this->fail('contact', 'This member has not added contact details yet.');
        }

        $existing = ContactRequest::where('requester_profile_id', $from->id)->where('target_profile_id', $to->id)->first();
        if ($existing && in_array($existing->status, ['pending', 'approved'], true)) {
            return $existing;
        }
        if ($existing && $existing->status === 'declined') {
            $this->fail('contact', 'This member declined your request.');
        }

        $request = DB::transaction(function () use ($from, $to, $existing) {
            $this->entitlements->consume($from->user, 'contact_request', $to);

            return $existing
                ? tap($existing)->update(['status' => 'pending', 'decided_by_type' => null, 'decided_by' => null, 'decided_at' => null, 'admin_note' => null])
                : ContactRequest::create(['requester_profile_id' => $from->id, 'target_profile_id' => $to->id, 'status' => 'pending', 'expires_at' => now()->addDays(14)]);
        });
        $this->notifier->sms($to->user, 'contact_request_received', ['code' => $from->profile_code]);

        return $request;
    }

    public function decideContactRequest(ContactRequest $request, bool $approve, string $byType, ?int $byUserId = null, ?string $note = null): ContactRequest
    {
        if ($request->status !== 'pending') {
            $this->fail('contact', 'This request has already been answered.');
        }
        $request->update([
            'status' => $approve ? 'approved' : 'declined', 'decided_by_type' => $byType, 'decided_by' => $byUserId,
            'admin_note' => $note, 'decided_at' => now(),
        ]);
        if ($approve) {
            $this->notifier->sms($request->requester->user, 'contact_request_approved', ['code' => $request->target->profile_code]);
        }

        return $request;
    }

    public function shortlist(Profile $me, Profile $target, bool $add): void
    {
        $add
            ? Shortlist::firstOrCreate(['profile_id' => $me->id, 'target_profile_id' => $target->id])
            : Shortlist::where('profile_id', $me->id)->where('target_profile_id', $target->id)->delete();
    }

    /** Blocking also closes any pending interests and contact requests between the two. */
    public function block(Profile $me, Profile $target, bool $add): void
    {
        if ($me->id === $target->id) {
            $this->fail('block', 'You cannot block yourself.');
        }
        if (! $add) {
            Block::where('profile_id', $me->id)->where('target_profile_id', $target->id)->delete();

            return;
        }

        DB::transaction(function () use ($me, $target) {
            Block::firstOrCreate(['profile_id' => $me->id, 'target_profile_id' => $target->id]);
            $pair = fn ($q, $a, $b) => $q->where(fn ($x) => $x->where($a, $me->id)->where($b, $target->id))->orWhere(fn ($x) => $x->where($a, $target->id)->where($b, $me->id));
            Interest::where('status', 'pending')->where(fn ($q) => $pair($q, 'sender_profile_id', 'receiver_profile_id'))->update(['status' => 'withdrawn']);
            ContactRequest::where('status', 'pending')->where(fn ($q) => $pair($q, 'requester_profile_id', 'target_profile_id'))->update(['status' => 'cancelled']);
            Shortlist::where('profile_id', $me->id)->where('target_profile_id', $target->id)->delete();
        });
    }

    public function report(Profile $me, Profile $target, int $reasonId, ?string $note): Report
    {
        if ($me->id === $target->id) {
            $this->fail('report', 'You cannot report yourself.');
        }
        if (Report::where('reporter_profile_id', $me->id)->where('target_profile_id', $target->id)->where('status', 'pending')->exists()) {
            $this->fail('report', 'You have already reported this profile. Our team is reviewing it.');
        }

        return Report::create(['reporter_profile_id' => $me->id, 'target_profile_id' => $target->id, 'reason_id' => $reasonId, 'note' => $note, 'status' => 'pending']);
    }

    private function assertCanInteract(Profile $from, Profile $to): void
    {
        if (! $this->access->canInteract($from, $to)) {
            $this->fail('profile', 'You cannot contact this profile. Make sure your profile is approved.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
