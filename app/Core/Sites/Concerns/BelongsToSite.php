<?php

namespace App\Core\Sites\Concerns;

use App\Core\Sites\Site;
use App\Core\Sites\SiteContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For tables with a site_id column: queries only see rows of the current site, and new rows
 * get the current site. Use Model::withoutGlobalScope('site') for deliberate cross-site queries.
 */
trait BelongsToSite
{
    public static function bootBelongsToSite(): void
    {
        static::addGlobalScope('site', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('site_id'), app(SiteContext::class)->id());
        });

        static::creating(function ($model) {
            $model->site_id ??= app(SiteContext::class)->id();
        });
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
