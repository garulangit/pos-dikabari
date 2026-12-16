<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    use BelongsToMerchant;
    use HasFactory;

    protected function casts(): array
    {
        return ['variants' => 'array', 'modifiers' => 'array', 'track_stock' => 'boolean', 'active' => 'boolean', 'available' => 'boolean', 'archived_at' => 'datetime'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
