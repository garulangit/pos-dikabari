<?php

namespace Tests;

use App\Models\Merchant;
use App\Models\RepairCustomer;
use App\Models\RepairTicket;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesRepairs
{
    protected function repairTicket(Merchant $merchant, User $user, array $overrides = []): RepairTicket
    {
        $merchant->update(['repairs_enabled' => true, 'repair_slug' => $merchant->repair_slug ?: 'toko-'.$merchant->id]);
        $customer = RepairCustomer::firstOrCreate(['merchant_id' => $merchant->id, 'phone' => '6281234567890'], ['name' => 'Rani']);

        return RepairTicket::create($overrides + [
            'merchant_id' => $merchant->id, 'user_id' => $user->id, 'customer_id' => $customer->id,
            'intake_key' => Str::uuid()->toString(), 'number' => 'SRV-'.now()->format('ymd').'-'.strtoupper(Str::random(8)),
            'token' => Str::random(48), 'device' => 'Televisi', 'complaint' => 'Tidak menyala',
        ])->refresh();
    }
}
