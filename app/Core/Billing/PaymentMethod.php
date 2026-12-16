<?php

namespace App\Core\Billing;

use App\Core\Sites\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;

/** A way to pay (bKash, Nagad, Rocket, bank, gateway). Manual methods show account_number and instructions to the payer. */
class PaymentMethod extends Model
{
    use BelongsToSite;

    protected $fillable = ['site_id', 'key', 'type', 'display_name', 'account_number', 'account_type', 'instructions', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function isManual(): bool
    {
        return $this->type === 'manual';
    }
}
