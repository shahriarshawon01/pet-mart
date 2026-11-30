<?php

namespace App\Core\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionQuota extends Model
{
    protected $fillable = ['subscription_id', 'feature_id', 'quota', 'used'];

    protected $casts = ['quota' => 'integer', 'used' => 'integer'];

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    public function remaining(): ?int
    {
        return $this->quota === null ? null : max(0, $this->quota - $this->used);
    }
}
