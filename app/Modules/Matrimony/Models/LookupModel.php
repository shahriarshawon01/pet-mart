<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Base for admin-editable lists (religions, occupations …): name, Bangla name, order, active flag. */
abstract class LookupModel extends Model
{
    protected $fillable = ['name', 'bn_name', 'sort_order', 'is_active'];

    protected $casts = ['sort_order' => 'integer', 'is_active' => 'boolean'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
