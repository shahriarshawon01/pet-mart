<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One conversation per pair of profiles; the lower profile id is always stored in profile_low_id. */
class Conversation extends Model
{
    protected $table = 'mat_conversations';

    protected $fillable = ['profile_low_id', 'profile_high_id', 'last_message_at'];

    protected $casts = ['last_message_at' => 'datetime'];

    public static function between(int $a, int $b): self
    {
        return static::firstOrCreate(['profile_low_id' => min($a, $b), 'profile_high_id' => max($a, $b)]);
    }

    public function otherThan(int $profileId): int
    {
        return (int) ((int) $this->profile_low_id === $profileId ? $this->profile_high_id : $this->profile_low_id);
    }

    public function includes(int $profileId): bool
    {
        return in_array($profileId, [(int) $this->profile_low_id, (int) $this->profile_high_id], true);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function low(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_low_id');
    }

    public function high(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_high_id');
    }
}
