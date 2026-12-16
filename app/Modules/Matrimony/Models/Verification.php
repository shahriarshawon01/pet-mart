<?php

namespace App\Modules\Matrimony\Models;

use App\Core\Media\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Identity check: NID front/back and a selfie, all private media. The NID number is encrypted. */
class Verification extends Model
{
    protected $table = 'mat_verifications';

    protected $fillable = ['profile_id', 'type', 'nid_number', 'nid_front_media_id', 'nid_back_media_id', 'selfie_media_id', 'status', 'note', 'reviewed_by', 'reviewed_at'];

    protected $casts = ['nid_number' => 'encrypted', 'reviewed_at' => 'datetime'];

    protected $hidden = ['nid_number'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function nidFront(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'nid_front_media_id');
    }

    public function nidBack(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'nid_back_media_id');
    }

    public function selfie(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'selfie_media_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
