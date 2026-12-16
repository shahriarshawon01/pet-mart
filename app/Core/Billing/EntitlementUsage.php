<?php

namespace App\Core\Billing;

use Illuminate\Database\Eloquent\Model;

class EntitlementUsage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['subscription_id', 'feature_id', 'subject_type', 'subject_id'];
}
