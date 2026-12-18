<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $guarded = [];

    use BelongsToMerchant;

    protected function casts(): array
    {
        return ['refunded_at' => 'datetime'];
    }

    public function paymentLabel(): string
    {
        if ($this->deposit > 0 && $this->deposit_method !== $this->payment_method) {
            return 'Tunai + QRIS';
        }

        return $this->payment_method === 'cash' ? 'Tunai' : 'QRIS';
    }

    public function cashAmount(): int
    {
        return ($this->deposit_method === 'cash' ? $this->deposit : 0)
            + ($this->payment_method === 'cash' ? $this->total - $this->deposit : 0);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function refundShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
