<?php

namespace App\Modules\Matrimony\Models;

use App\Core\Locations\Country;
use App\Models\Location;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileAddress extends Model
{
    protected $table = 'mat_profile_addresses';

    protected $fillable = ['profile_id', 'type', 'country_id', 'location_id', 'address_line', 'residency_status'];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
