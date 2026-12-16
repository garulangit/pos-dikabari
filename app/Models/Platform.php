<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Platform extends Model
{
    protected $guarded = [];

    public static function settings(): self
    {
        return static::findOrFail(1);
    }

    protected function casts(): array
    {
        return ['monthly_price' => 'integer', 'trial_days' => 'integer'];
    }
}
