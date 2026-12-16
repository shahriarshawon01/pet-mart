<?php

namespace App\Modules\Matrimony\Models;

use App\Core\Media\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuccessStory extends Model
{
    protected $table = 'mat_success_stories';

    protected $fillable = ['profile_id', 'partner_profile_id', 'title', 'story', 'photo_media_id', 'consent_given', 'status', 'reviewed_by', 'published_at'];

    protected $casts = ['consent_given' => 'boolean', 'published_at' => 'datetime'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }
}
