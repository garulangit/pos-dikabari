<?php

namespace App\Services;

use App\Models\RepairDeposit;
use App\Models\RepairTicket;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RepairPayments
{
    public function __construct(private Sales $sales) {}

    private function lockTicket(User $actor, int $id): RepairTicket
    {
        $merchant = $this->sales->lockAccount($actor);
        abort_unless($merchant->repairs_enabled, 403);

        return RepairTicket::forMerchant($merchant->id)->lockForUpdate()->findOrFail($id);
    }

    private function checkShift(User $actor, int $shift): void
    {
        if (! $this->sales->currentShift($actor, $shift)) {
            $this->reject('Buka sif Anda untuk mencatat pembayaran atau pengembalian dana.');
        }
    }

    public function deposit(User $actor, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $ticket = $this->lockTicket($actor, $id);
            $previous = RepairDeposit::forMerchant($actor->merchant_id)
                ->where('idempotency_key', $data['idempotency_key'])->first();
            if ($previous) {
                if ($previous->ticket_id !== $id || $previous->user_id !== $actor->id ||
                    $previous->amount !== (int) $data['amount'] || $previous->payment_method !== $data['payment_method'] ||
                    $previous->shift_id !== (int) $data['shift_id'] || $previous->refunded_at) {
                    $this->reject('Kode pembayaran telah digunakan. Periksa riwayat uang muka.');
                }

                return;
            }

            $this->checkShift($actor, $data['shift_id']);
            if ($ticket->terminal() || $ticket->sale_id || $ticket->deposit || $ticket->decision === 'rejected') {
                $this->reject('Tiket tidak dapat menerima uang muka baru.');
            }
            if ($ticket->quote_version !== (int) $data['quote_version'] || ($ticket->total && $data['amount'] > $ticket->total)) {
                $this->reject('Periksa kembali nilai uang muka dan penawaran terbaru.');
            }
            if ($data['payment_method'] === 'qris' && ! ($data['qris_confirmed'] ?? false)) {
                $this->reject('Periksa penerimaan uang muka di aplikasi QRIS dan konfirmasi.');
            }

            $deposit = RepairDeposit::create([
                'ticket_id' => $ticket->id, 'merchant_id' => $actor->merchant_id, 'user_id' => $actor->id,
                'amount' => $data['amount'], 'payment_method' => $data['payment_method'],
                'shift_id' => $data['shift_id'], 'idempotency_key' => $data['idempotency_key'],
            ]);
            $ticket->update(['deposit' => $data['amount']]);
            audit('repair.deposit', ['ticket_id' => $id, 'deposit_id' => $deposit->id, 'amount' => $data['amount']]);
        }, 3);
    }

    public function refund(User $actor, int $id, array $data): void
    {
        abort_unless($actor->role === 'owner', 403);
        DB::transaction(function () use ($actor, $id, $data) {
            $ticket = $this->lockTicket($actor, $id);
            $deposit = RepairDeposit::forMerchant($actor->merchant_id)->where('ticket_id', $id)
                ->lockForUpdate()->findOrFail($data['deposit_id']);
            if ($ticket->sale_id || $deposit->sale_id) {
                $this->reject('Gunakan pengembalian penuh pada struk transaksi.');
            }
            if ($deposit->refunded_at) {
                if ($deposit->refunded_by !== $actor->id || $deposit->refund_shift_id !== (int) $data['shift_id']
                    || $deposit->reason !== $data['reason']) {
                    $this->reject('Uang muka tersebut sudah dikembalikan.');
                }

                return;
            }
            $this->checkShift($actor, $data['shift_id']);
            $deposit->update([
                'refunded_by' => $actor->id, 'refunded_at' => now(),
                'refund_shift_id' => $data['shift_id'], 'reason' => $data['reason'],
            ]);
            $ticket->update(['deposit' => 0]);
            audit('repair.deposit_refunded', ['ticket_id' => $id, 'deposit_id' => $deposit->id, 'reason' => $data['reason']]);
        }, 3);
    }

    public function checkout(User $actor, int $id, array $data): Sale
    {
        return DB::transaction(function () use ($actor, $id, $data) {
            $ticket = $this->lockTicket($actor, $id);
            $deposit = RepairDeposit::forMerchant($actor->merchant_id)->where('ticket_id', $id)
                ->whereNull('refunded_at')->lockForUpdate()->first();

            // Accept only an exact replay of the original payment for a paid ticket.
            if ($ticket->sale_id && ! Sale::forMerchant($actor->merchant_id)->whereKey($ticket->sale_id)
                ->where('status', 'completed')->where('idempotency_key', $data['idempotency_key'])->exists()) {
                $this->reject('Tiket ini sudah memiliki transaksi. Periksa struk.');
            }
            if ((! $ticket->sale_id && $ticket->status !== 'ready') || $ticket->decision !== 'approved' || ! $ticket->lines) {
                $this->reject('Penawaran harus disetujui dan barang harus siap diambil.');
            }
            if ($ticket->quote_version !== (int) $data['quote_version'] ||
                ($deposit?->id ?? 0) !== (int) $data['deposit_id'] || ($deposit?->amount ?? 0) !== $ticket->deposit) {
                $this->reject('Penawaran atau uang muka berubah. Muat ulang tiket.');
            }

            // Build the cart only from the approved server snapshot. Sales checks
            // current catalog fingerprints, prices, stock, shift and the request hash.
            $items = [];
            foreach ($ticket->lines as $line) {
                $item = [
                    'product_id' => $line['product_id'], 'catalog_key' => $line['catalog_key'],
                    'quantity' => $line['quantity'], 'modifiers' => [],
                ];
                $items[] = $item;
            }

            $sale = $this->sales->checkout($actor, [
                'order_type' => 'takeaway', 'discount' => 0, 'items' => $items,
                'repair_ticket' => $ticket->id,
            ] + $data, $ticket, $deposit);
            if (! $ticket->sale_id) {
                $ticket->update(['sale_id' => $sale->id]);
                $deposit?->update(['sale_id' => $sale->id]);
                audit('repair.paid', ['ticket_id' => $id, 'sale_id' => $sale->id]);
            }

            return $sale;
        }, 3);
    }

    // Run only as part of the owner's full, atomic reversal of the linked sale.
    public static function reverse(Sale $sale): void
    {
        $ticket = RepairTicket::forMerchant($sale->merchant_id)->where('sale_id', $sale->id)->lockForUpdate()->sole();
        if ($sale->deposit) {
            $deposit = RepairDeposit::forMerchant($sale->merchant_id)
                ->where('ticket_id', $ticket->id)->where('sale_id', $sale->id)->lockForUpdate()->sole();
            $deposit->update([
                'refunded_by' => $sale->refunded_by, 'refunded_at' => $sale->refunded_at,
                'refund_shift_id' => $sale->refund_shift_id, 'reason' => $sale->refund_reason,
            ]);
        }
        $ticket->update(['status' => 'cancelled', 'deposit' => 0, 'completed_at' => null, 'warranty_until' => null]);
        $ticket->record('cancelled', 'Seluruh pembayaran telah dikembalikan.');
        audit('repair.reversed', ['ticket_id' => $ticket->id, 'sale_id' => $sale->id]);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
