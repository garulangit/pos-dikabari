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
        if (in_array($this->approval, ['pending', 'rejected'], true)) {
            return $this->approval;
        }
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
        return [
            'prevent_negative' => 'boolean', 'paper_width' => 'integer',
            'trial_ends_at' => 'datetime', 'subscription_ends_at' => 'datetime', 'suspended_at' => 'datetime',
            'repairs_enabled' => 'boolean', 'repair_show_logo' => 'boolean', 'repair_warranty_days' => 'integer',
            'repair_labels' => 'array', 'repair_fields' => 'array', 'repair_categories' => 'array',
        ];
    }

    public function repairLabels(): array
    {
        return $this->repair_labels ?? ['Diterima', 'Dalam Antrean', 'Sedang Dikerjakan', 'Siap Diambil'];
    }

    public function repairMessage(): string
    {
        return $this->repair_message ?? 'Halo {nama}, cek perkembangan servis {nomor} di {tautan}';
    }

    public function technicians(): HasMany
    {
        return $this->hasMany(RepairTechnician::class);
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
