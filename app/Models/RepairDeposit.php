<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairDeposit extends Model
{
    use BelongsToMerchant;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['refunded_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(RepairTicket::class, 'ticket_id');
    }
}
