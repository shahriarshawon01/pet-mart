<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Audit\Audit;
use App\Core\Billing\EntitlementService;
use App\Core\Billing\QuotaExceededException;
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
    /** Plan feature that unlocks other members' photos. Without it photos stay blurred. */
    public const PHOTO_FEATURE = 'view_photos';

    /** Plan quota: how many different profiles a member may open (e.g. 20 on Basic). */
    public const PROFILE_VIEW_FEATURE = 'profile_view';

    /**
     * Viewer profile object => has the photo feature. Keyed by the model object, not its id, because this
     * service can outlive a request (controllers are cached on the route); each request loads a new viewer.
     *
     * @var \WeakMap<Profile, bool>
     */
    private \WeakMap $photoPlan;

    public function __construct(private EntitlementService $entitlements)
    {
        $this->photoPlan = new \WeakMap;
    }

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

    /**
     * Opening another member's full profile spends one `profile_view` credit, once per profile per plan.
     * Free when the two already have an interest or contact request between them (either way, any status):
     * a member must be able to see who wrote to them before answering.
     *
     * @throws QuotaExceededException when the plan has no views left (or no plan)
     */
    /** Returns true when a new profile-view credit was spent, false when opening was free. */
    public function openProfile(Profile $viewer, Profile $target): bool
    {
        if ($viewer->id === $target->id || $this->hasExchange($viewer, $target)) {
            return false;
        }

        return $this->entitlements->consume($viewer->user, self::PROFILE_VIEW_FEATURE, $target);
    }

    public function hasExchange(Profile $a, Profile $b): bool
    {
        return Interest::where(fn ($q) => $q->where(fn ($x) => $x->where('sender_profile_id', $a->id)->where('receiver_profile_id', $b->id))
            ->orWhere(fn ($x) => $x->where('sender_profile_id', $b->id)->where('receiver_profile_id', $a->id)))->exists()
            || ContactRequest::where(fn ($q) => $q->where(fn ($x) => $x->where('requester_profile_id', $a->id)->where('target_profile_id', $b->id))
                ->orWhere(fn ($x) => $x->where('requester_profile_id', $b->id)->where('target_profile_id', $a->id)))->exists();
    }

    public function canSeePhotos(?Profile $viewer, Profile $target): bool
    {
        if ($viewer && $viewer->id === $target->id) {
            return true;
        }

        if (! $viewer) {
            return false;
        }

        // A paid plan opens photos, where the owner's setting allows it (the plan check is cached, so this runs first).
        if ($target->photo_visibility !== 'accepted' && $viewer->status === ProfileStatus::Active && $this->hasPhotoPlan($viewer)) {
            return true;
        }

        // People who accepted each other's interest, or have an approved contact request, always see the photos.
        return $this->isConnected($viewer, $target);
    }

    /**
     * Why the viewer cannot see the target's photos, for the UI to explain it:
     * 'login' (guest), 'private' (owner shows photos only to accepted interests) or 'plan' (needs a paid plan).
     * Call only when canSeePhotos() is false.
     */
    public function photoLockReason(?Profile $viewer, Profile $target): string
    {
        if (! $viewer) {
            return 'login';
        }

        return $target->photo_visibility === 'accepted' ? 'private' : 'plan';
    }

    public function hasPhotoPlan(Profile $viewer): bool
    {
        return $this->photoPlan[$viewer] ??= ($viewer->user !== null && $this->entitlements->allows($viewer->user, self::PHOTO_FEATURE));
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
