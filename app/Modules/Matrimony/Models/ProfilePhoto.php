<?php

namespace App\Modules\Matrimony\Models;

use App\Core\Media\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilePhoto extends Model
{
    protected $table = 'mat_profile_photos';

    protected $fillable = ['profile_id', 'media_id', 'is_primary', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at', 'sort_order'];

    protected $casts = ['is_primary' => 'boolean', 'reviewed_at' => 'datetime', 'sort_order' => 'integer'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
