<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerPreference extends Model
{
    protected $table = 'mat_partner_preferences';

    protected $primaryKey = 'profile_id';

    public $incrementing = false;

    protected $fillable = ['profile_id', 'age_min', 'age_max', 'height_min_cm', 'height_max_cm', 'note'];

    protected $casts = ['age_min' => 'integer', 'age_max' => 'integer', 'height_min_cm' => 'integer', 'height_max_cm' => 'integer'];
}
