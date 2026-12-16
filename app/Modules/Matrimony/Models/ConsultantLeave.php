<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultantLeave extends Model
{
    protected $table = 'mat_consultant_leaves';

    public $timestamps = false;

    protected $fillable = ['consultant_id', 'date', 'note'];

    protected $casts = ['date' => 'date'];
}
