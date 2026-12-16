<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shortlist extends Model
{
    protected $table = 'mat_shortlists';

    public $timestamps = false;

    protected $fillable = ['profile_id', 'target_profile_id'];

    public function target(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'target_profile_id');
    }
}
