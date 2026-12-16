<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultantSchedule extends Model
{
    protected $table = 'mat_consultant_schedules';

    public $timestamps = false;

    protected $fillable = ['consultant_id', 'weekday', 'start_time', 'end_time'];

    protected $casts = ['weekday' => 'integer'];
}
