<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interest extends Model
{
    protected $table = 'mat_interests';

    protected $fillable = ['sender_profile_id', 'receiver_profile_id', 'message', 'status', 'responded_at'];

    protected $casts = ['responded_at' => 'datetime'];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'sender_profile_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'receiver_profile_id');
    }
}
