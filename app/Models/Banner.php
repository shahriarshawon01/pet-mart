<?php

namespace App\Models;

use App\Core\Sites\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banner extends Model
{
    use BelongsToSite, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status'     => 'boolean',
        'starts_at'  => 'datetime',
        'ends_at'    => 'datetime',
    ];
}
