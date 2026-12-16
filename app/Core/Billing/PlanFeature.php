<?php

namespace App\Core\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanFeature extends Model
{
    protected $fillable = ['plan_id', 'feature_id', 'quota', 'enabled'];

    protected $casts = ['quota' => 'integer', 'enabled' => 'boolean'];

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }
}
