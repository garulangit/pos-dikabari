<?php

use App\Models\AuditLog;

function rp(int|float $amount): string
{
    return ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
}

function audit(string $action, array $details = [], ?int $merchantId = null): void
{
    AuditLog::create([
        'merchant_id' => $merchantId ?? auth()->user()?->merchant_id,
        'user_id' => auth()->id(),
        'action' => $action,
        'details' => $details,
    ]);
}
