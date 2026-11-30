<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileView extends Model
{
    protected $table = 'mat_profile_views';

    public $timestamps = false;

    protected $fillable = ['viewer_profile_id', 'viewed_profile_id', 'viewed_on'];

    protected $casts = ['viewed_on' => 'date'];
}
