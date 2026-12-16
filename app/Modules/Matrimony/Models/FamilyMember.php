<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyMember extends Model
{
    protected $table = 'mat_family_members';

    protected $fillable = ['profile_id', 'relation', 'occupation_id', 'occupation_detail', 'is_alive', 'marital_status', 'note', 'sort_order'];

    protected $casts = ['is_alive' => 'boolean', 'sort_order' => 'integer'];

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class);
    }
}
