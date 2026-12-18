<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairTicket extends Model
{
    use BelongsToMerchant;

    protected $guarded = [];

    protected $hidden = ['token', 'approval_token', 'internal_note', 'intake_hash', 'intake_key', 'serial', 'photo', 'extra'];

    public const STATUSES = [
        'received' => 'Diterima', 'queued' => 'Dalam antrean', 'inspecting' => 'Sedang diperiksa',
        'approval' => 'Menunggu persetujuan', 'rejected' => 'Penawaran ditolak',
        'waiting_parts' => 'Menunggu suku cadang', 'repairing' => 'Sedang diperbaiki',
        'testing' => 'Pengujian', 'ready' => 'Siap diambil', 'completed' => 'Selesai',
        'unrepairable' => 'Tidak dapat diperbaiki', 'cancelled' => 'Dibatalkan',
    ];

    public const TERMINAL = ['completed', 'cancelled', 'unrepairable'];

    protected function casts(): array
    {
        return ['priority' => 'boolean', 'extra' => 'array', 'lines' => 'array', 'expected_date' => 'date', 'warranty_until' => 'date',
            'approval_expires_at' => 'datetime', 'decided_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(RepairCustomer::class, 'customer_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(RepairTechnician::class, 'technician_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(RepairDeposit::class, 'ticket_id')->latest('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(RepairEvent::class, 'ticket_id')->orderBy('id');
    }

    public function record(string $status, ?string $message = null): void
    {
        $this->events()->create(['merchant_id' => $this->merchant_id, 'status' => $status, 'message' => $message]);
    }

    public static function stageFor(string $status): int
    {
        return match ($status) {
            'received' => 1, 'queued' => 2, 'ready','completed' => 4, default => 3,
        };
    }

    public function stage(): int
    {
        return self::stageFor($this->status);
    }

    public function terminal(): bool
    {
        return in_array($this->status, self::TERMINAL, true);
    }

    public function trackingUrl(): string
    {
        return route('tracking.show', [$this->merchant->repair_slug, $this->token]);
    }

    public function approvalUrl(): string
    {
        return route('tracking.approval', [$this->merchant->repair_slug, $this->approval_token]);
    }

    public function whatsappUrl(): string
    {
        $message = strtr($this->merchant->repairMessage(), [
            '{nama}' => $this->customer->name, '{nomor}' => $this->number, '{tautan}' => $this->trackingUrl(),
        ]);
        if ($this->decision === 'pending' && $this->approval_token && $this->approval_expires_at?->isFuture()) {
            $message .= "\n\nTinjau dan tanggapi penawaran ".rp($this->total).' di '.$this->approvalUrl();
        }

        return 'https://wa.me/'.$this->customer->phone.'?text='.rawurlencode($message);
    }
}
