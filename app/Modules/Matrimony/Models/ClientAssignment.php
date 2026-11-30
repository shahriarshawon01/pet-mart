<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientAssignment extends Model
{
    protected $table = 'mat_client_assignments';

    protected $fillable = ['profile_id', 'consultant_id', 'assigned_by', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(Consultant::class);
    }
}
