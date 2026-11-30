<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Audit\Audit;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\ContactRequest;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Models\Profile;

/**
 * Every "may A see / do X with B" rule in one place.
 * Contact details are revealed only through revealContact(), which is audited.
 */
class AccessPolicy
{
    /** Both profiles are live, different people, opposite gender, and neither blocked the other. */
    public function canInteract(?Profile $viewer, Profile $target): bool
    {
        return $viewer !== null
            && $viewer->id !== $target->id
            && $viewer->status === ProfileStatus::Active
            && $target->status === ProfileStatus::Active
            && $viewer->gender !== $target->gender
            && ! $viewer->hasBlockBetween($target);
    }

    /** Whether the viewer may open the target's profile page at all. */
    public function canView(?Profile $viewer, Profile $target): bool
    {
        if ($viewer && $viewer->id === $target->id) {
            return true;
        }

        return $target->status === ProfileStatus::Active && ! ($viewer && $viewer->hasBlockBetween($target));
    }

    public function isConnected(Profile $a, Profile $b): bool
    {
        return Interest::where('status', 'accepted')
            ->where(fn ($q) => $q->where(fn ($x) => $x->where('sender_profile_id', $a->id)->where('receiver_profile_id', $b->id))
                ->orWhere(fn ($x) => $x->where('sender_profile_id', $b->id)->where('receiver_profile_id', $a->id)))
            ->exists()
            || ContactRequest::where('status', 'approved')
                ->where(fn ($q) => $q->where(fn ($x) => $x->where('requester_profile_id', $a->id)->where('target_profile_id', $b->id))
                    ->orWhere(fn ($x) => $x->where('requester_profile_id', $b->id)->where('target_profile_id', $a->id)))
                ->exists();
    }

    public function canSeePhotos(?Profile $viewer, Profile $target): bool
    {
        if ($viewer && $viewer->id === $target->id) {
            return true;
        }

        return match ($target->photo_visibility) {
            'all' => true,
            'members' => $viewer !== null && $viewer->status === ProfileStatus::Active,
            default => $viewer !== null && $this->isConnected($viewer, $target),
        };
    }

    public function contactRequest(Profile $viewer, Profile $target): ?ContactRequest
    {
        return ContactRequest::where('requester_profile_id', $viewer->id)->where('target_profile_id', $target->id)->first();
    }

    /** Contact details for an approved request, or null. Each reveal is written to the audit log. */
    public function revealContact(Profile $viewer, Profile $target): ?array
    {
        $request = $this->contactRequest($viewer, $target);
        if (! $request || $request->status !== 'approved' || ! $this->canView($viewer, $target)) {
            return null;
        }

        $contact = $target->contact;
        if (! $contact) {
            return null;
        }

        Audit::record('matrimony.contact.revealed', $target, ['viewer_profile_id' => $viewer->id]);

        return $contact->show_guardian_instead
            ? ['name' => $contact->guardian_name, 'relation' => $contact->guardian_relation, 'phone' => $contact->guardian_phone, 'email' => null, 'is_guardian' => true]
            : ['name' => $target->display_name, 'relation' => null, 'phone' => $contact->phone, 'email' => $contact->email, 'is_guardian' => false];
    }
}
