<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairTechnician extends Model
{
    use BelongsToMerchant;

    protected $fillable = ['merchant_id', 'name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
