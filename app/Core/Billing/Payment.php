<?php

namespace App\Core\Billing;

use App\Core\Media\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One payment attempt for an order. Site scoping comes through the order. */
class Payment extends Model
{
    protected $fillable = [
        'order_id', 'payment_method_id', 'sender_number', 'transaction_id', 'proof_media_id', 'amount',
        'status', 'rejection_reason', 'verified_by', 'verified_at', 'raw_response',
    ];

    protected $casts = ['amount' => 'decimal:2', 'verified_at' => 'datetime', 'raw_response' => 'array'];

    protected static function booted(): void
    {
        // Payments are only visible within the current site (through their order).
        static::addGlobalScope('site', fn (Builder $q) => $q->whereHas('order'));
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function proof(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'proof_media_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
