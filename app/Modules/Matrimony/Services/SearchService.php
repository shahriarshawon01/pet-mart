<?php

namespace App\Modules\Matrimony\Services;

use App\Models\Location;
use App\Modules\Matrimony\Models\Profile;
use Illuminate\Database\Eloquent\Builder;

/** Builds the profile search query from validated filters. Only active profiles; blocked pairs hidden. */
class SearchService
{
    public const SORTS = ['newest', 'active', 'age_asc', 'age_desc'];

    public function query(array $f, ?Profile $viewer): Builder
    {
        $query = Profile::query()->searchable()
            ->with(['religion:id,name,bn_name', 'occupation:id,name,bn_name', 'presentAddress.location:id,name,bn_name', 'presentAddress.country:id,name,bn_name', 'primaryPhoto.media'])
            ->ageBetween($f['age_min'] ?? null, $f['age_max'] ?? null);

        if ($viewer) {
            $query->visibleTo($viewer)->where('gender', $viewer->gender->opposite()->value);
        } elseif (! empty($f['gender'])) {
            $query->where('gender', $f['gender']);
        }

        $query
            ->when($f['religion_ids'] ?? null, fn ($q, $v) => $q->whereIn('religion_id', $v))
            ->when($f['marital_statuses'] ?? null, fn ($q, $v) => $q->whereIn('marital_status', $v))
            ->when($f['occupation_ids'] ?? null, fn ($q, $v) => $q->whereIn('occupation_id', $v))
            ->when($f['height_min_cm'] ?? null, fn ($q, $v) => $q->where('height_cm', '>=', $v))
            ->when($f['height_max_cm'] ?? null, fn ($q, $v) => $q->where('height_cm', '<=', $v))
            ->when($f['education_level_ids'] ?? null, fn ($q, $v) => $q->whereHas('educations', fn ($e) => $e->whereIn('education_level_id', $v)))
            ->when($f['country_id'] ?? null, fn ($q, $v) => $q->whereHas('presentAddress', fn ($a) => $a->where('country_id', $v)))
            ->when($f['location_ids'] ?? null, fn ($q, $v) => $q->whereHas('presentAddress', fn ($a) => $a->whereIn('location_id', $this->withDescendants($v))))
            ->when($f['verified'] ?? false, fn ($q) => $q->whereNotNull('verified_at'))
            ->when($f['with_photo'] ?? false, fn ($q) => $q->whereHas('primaryPhoto'));

        match ($f['sort'] ?? 'newest') {
            'active' => $query->orderByDesc('last_active_at'),
            'age_asc' => $query->orderByDesc('birth_date'),
            'age_desc' => $query->orderBy('birth_date'),
            default => $query->orderByDesc('approved_at'),
        };

        return $query->orderByDesc('id');
    }

    /** A division matches profiles in its districts and areas too. */
    private function withDescendants(array $ids): array
    {
        $all = $ids;
        $level = $ids;
        for ($i = 0; $i < 2 && $level; $i++) {
            $level = Location::whereIn('parent_id', $level)->pluck('id')->all();
            $all = array_merge($all, $level);
        }

        return array_values(array_unique($all));
    }
}
