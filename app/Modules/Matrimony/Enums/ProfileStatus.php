<?php

namespace App\Modules\Matrimony\Enums;

enum ProfileStatus: string
{
    case Draft = 'draft';          // being filled in by the member
    case Pending = 'pending';      // submitted, waiting for moderation
    case Active = 'active';        // approved and visible in search
    case Rejected = 'rejected';    // moderator rejected, member can fix and resubmit
    case Hidden = 'hidden';        // member hid their own profile
    case Suspended = 'suspended';  // hidden by staff (reports, abuse)

    public function isSearchable(): bool
    {
        return $this === self::Active;
    }
}
