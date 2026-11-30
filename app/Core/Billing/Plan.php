<?php

namespace App\Core\Billing;

use App\Core\Sites\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use BelongsToSite, SoftDeletes;

    public const FREE_CODE = 'free';

    protected $fillable = ['site_id', 'code', 'name', 'description', 'price', 'currency', 'duration_days', 'is_recurring', 'is_active', 'is_public', 'sort_order'];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'is_recurring' => 'boolean',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    /** What a subscription keeps, so later edits to the plan do not change what a member bought. */
    public function snapshot(): array
    {
        $this->loadMissing('planFeatures.feature');

        return [
            'code' => $this->code,
            'name' => $this->name,
            'price' => (string) $this->price,
            'currency' => $this->currency,
            'duration_days' => $this->duration_days,
            'features' => $this->planFeatures->map(fn (PlanFeature $pf) => [
                'key' => $pf->feature->key,
                'name' => $pf->feature->name,
                'type' => $pf->feature->type,
                'quota' => $pf->quota,
                'enabled' => $pf->enabled,
            ])->values()->all(),
        ];
    }
}
