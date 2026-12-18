<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairCustomer extends Model
{
    use BelongsToMerchant;

    protected $guarded = [];

    public function tickets(): HasMany
    {
        return $this->hasMany(RepairTicket::class, 'customer_id');
    }
}
