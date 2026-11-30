<?php

namespace App\Modules\Matrimony\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A request to see the contact details of a profile. Shown only after the owner (or an admin) approves. */
class ContactRequest extends Model
{
    protected $table = 'mat_contact_requests';

    protected $fillable = ['requester_profile_id', 'target_profile_id', 'status', 'decided_by_type', 'decided_by', 'admin_note', 'decided_at', 'expires_at'];

    protected $casts = ['decided_at' => 'datetime', 'expires_at' => 'datetime'];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'requester_profile_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'target_profile_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
