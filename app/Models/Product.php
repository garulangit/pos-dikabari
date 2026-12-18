<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const KINDS = ['product' => 'Produk', 'service' => 'Jasa', 'part' => 'Suku cadang'];

    protected $attributes = ['kind' => 'product', 'flexible_price' => false];

    protected $guarded = [];

    use BelongsToMerchant;
    use HasFactory;

    protected function casts(): array
    {
        return ['flexible_price' => 'boolean', 'price' => 'integer', 'variants' => 'array', 'modifiers' => 'array', 'track_stock' => 'boolean', 'active' => 'boolean', 'available' => 'boolean', 'archived_at' => 'datetime'];
    }

    public function revision(): string
    {
        return hash('sha256', json_encode(collect($this->getRawOriginal())->except(['stock', 'updated_at'])->sortKeys(), JSON_THROW_ON_ERROR));
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
