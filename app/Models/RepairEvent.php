<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairEvent extends Model
{
    use BelongsToMerchant;

    protected $guarded = [];
}
