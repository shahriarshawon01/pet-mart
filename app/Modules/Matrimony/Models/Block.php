<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

class Block extends Model
{
    protected $table = 'mat_blocks';

    public $timestamps = false;

    protected $fillable = ['profile_id', 'target_profile_id'];
}
