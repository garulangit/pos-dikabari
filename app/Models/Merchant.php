<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    protected $guarded = [];

    use HasFactory;

    public function status(): string
    {
        if ($this->suspended_at) {
            return 'suspended';
        }
        if ($this->subscription_ends_at) {
            return $this->subscription_ends_at->isFuture() ? 'active' : 'expired';
        }

        return $this->trial_ends_at?->isFuture() ? 'trial' : 'expired';
    }

    protected function casts(): array
    {
        return ['prevent_negative' => 'boolean', 'paper_width' => 'integer', 'trial_ends_at' => 'datetime', 'subscription_ends_at' => 'datetime', 'suspended_at' => 'datetime'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
