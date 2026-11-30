<?php

namespace App\Modules\Matrimony\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A staff member who runs assisted-service clients and appointments. */
class Consultant extends Model
{
    protected $table = 'mat_consultants';

    protected $fillable = ['user_id', 'branch', 'bio', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ConsultantSchedule::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(ConsultantLeave::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
