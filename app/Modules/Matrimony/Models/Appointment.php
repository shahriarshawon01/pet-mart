<?php

namespace App\Modules\Matrimony\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    protected $table = 'mat_appointments';

    protected $fillable = ['user_id', 'profile_id', 'consultant_id', 'start_at', 'end_at', 'mode', 'branch', 'status', 'notes', 'order_id'];

    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
