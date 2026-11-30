<?php

namespace App\Core\Billing;

use App\Core\Sites\Concerns\BelongsToSite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToSite;

    protected $fillable = ['site_id', 'user_id', 'plan_id', 'invoice_no', 'amount', 'currency', 'status', 'paid_at'];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'datetime'];

    protected static function booted(): void
    {
        // Invoice number from the id: PET-202611-000123. Readable and unique.
        static::created(function (self $order) {
            $order->forceFill(['invoice_no' => sprintf('%s-%s-%06d', strtoupper($order->site->key), now()->format('Ym'), $order->id)])->saveQuietly();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
