<?php

namespace App\Modules\Matrimony\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Edits to an approved profile, applied only after review. The live profile stays visible meanwhile. */
class ProfileRevision extends Model
{
    protected $table = 'mat_profile_revisions';

    protected $fillable = ['profile_id', 'changes', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at'];

    protected $casts = ['changes' => 'array', 'reviewed_at' => 'datetime'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
