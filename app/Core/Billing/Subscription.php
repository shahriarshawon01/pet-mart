<?php

namespace App\Core\Billing;

use App\Core\Sites\Concerns\BelongsToSite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use BelongsToSite;

    protected $fillable = ['site_id', 'user_id', 'plan_id', 'order_id', 'plan_snapshot', 'starts_at', 'ends_at', 'status', 'source', 'granted_by'];

    protected $casts = ['plan_snapshot' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(SubscriptionQuota::class);
    }
}
