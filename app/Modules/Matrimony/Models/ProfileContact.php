<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Phone, email and guardian contact of a profile, encrypted at rest.
 * Never load this for lists or search. Read it only through ContactAccess, which checks consent and audits.
 */
class ProfileContact extends Model
{
    protected $table = 'mat_profile_contacts';

    protected $primaryKey = 'profile_id';

    public $incrementing = false;

    protected $fillable = ['profile_id', 'phone', 'email', 'guardian_name', 'guardian_relation', 'guardian_phone', 'show_guardian_instead'];

    protected $casts = [
        'phone' => 'encrypted',
        'email' => 'encrypted',
        'guardian_phone' => 'encrypted',
        'show_guardian_instead' => 'boolean',
    ];

    protected $hidden = ['phone', 'email', 'guardian_phone'];
}
