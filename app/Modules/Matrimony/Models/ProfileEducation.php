<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileEducation extends Model
{
    protected $table = 'mat_profile_educations';

    protected $fillable = ['profile_id', 'education_level_id', 'subject', 'institution', 'passing_year', 'result', 'sort_order'];

    protected $casts = ['passing_year' => 'integer', 'sort_order' => 'integer'];

    public function level(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class, 'education_level_id');
    }
}
