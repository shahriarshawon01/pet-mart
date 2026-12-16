<?php

namespace App\Modules\Matrimony\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    protected $table = 'mat_leads';

    protected $fillable = ['name', 'phone', 'email', 'source', 'interest', 'status', 'assigned_to', 'user_id', 'notes'];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
