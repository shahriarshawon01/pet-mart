<?php

namespace App\Core\Billing;

use App\Core\Sites\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

/** Something a plan grants: a quota (e.g. contact_request: 10) or an on/off flag (e.g. profile_highlight). */
class Feature extends Model
{
    use BelongsToSite;

    protected $fillable = ['site_id', 'key', 'name', 'type', 'description', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];
}
