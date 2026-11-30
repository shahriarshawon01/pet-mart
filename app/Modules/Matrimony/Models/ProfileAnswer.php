<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileAnswer extends Model
{
    protected $table = 'mat_profile_answers';

    protected $fillable = ['profile_id', 'question_id', 'value'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
