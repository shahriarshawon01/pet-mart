<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

class SavedSearch extends Model
{
    protected $table = 'mat_saved_searches';

    protected $fillable = ['profile_id', 'name', 'filters', 'alert_enabled', 'last_alerted_at'];

    protected $casts = ['filters' => 'array', 'alert_enabled' => 'boolean', 'last_alerted_at' => 'datetime'];
}
