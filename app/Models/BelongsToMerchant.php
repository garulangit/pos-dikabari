<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToMerchant
{
    public function scopeForMerchant(Builder $query, int $id): Builder
    {
        return $query->where($this->qualifyColumn('merchant_id'), $id);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
