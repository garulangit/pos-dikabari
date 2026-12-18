<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Product;
use App\Models\RepairDeposit;
use App\Models\RepairTicket;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Sales
{
    public static function catalogKey(Product $product): string
    {
        // Changes to pricing, options or stock tracking invalidate open carts and estimates.
        return hash('sha256', json_encode([
            $product->name, $product->price, $product->variants, $product->modifiers,
            $product->kind, $product->flexible_price, (bool) $product->track_stock,
        ], JSON_THROW_ON_ERROR));
    }

    public function currentShift(User $actor, ?int $id = null): ?Shift
    {
        return Shift::forMerchant($actor->merchant_id)->where('user_id', $actor->id)
            ->when($id !== null, fn ($query) => $query->whereKey($id)->lockForUpdate())
            ->whereNull('closed_at')->first();
    }

    // Under the transaction lock, recheck permissions even when middleware passed.
    // SQLite uses BEGIN IMMEDIATE. Keep a consistent lock order for row-locking engines.
    public function lockAccount(User $actor): Merchant
    {
        $merchant = Merchant::lockForUpdate()->findOrFail($actor->merchant_id);
        $user = User::where('merchant_id', $merchant->id)->lockForUpdate()->findOrFail($actor->id);
        abort_unless($user->active && $user->role === $actor->role &&
            $user->session_version === ($actor->session_version ?? 1) &&
            in_array($user->role, ['owner', 'cashier'], true) &&
            in_array($merchant->status(), ['trial', 'active'], true), 403);

        return $merchant;
    }

    public function checkout(User $actor, array $data, ?RepairTicket $ticket = null, ?RepairDeposit $deposit = null): Sale
    {
        return DB::transaction(function () use ($actor, $data, $ticket, $deposit) {
            $merchant = $this->lockAccount($actor);
            $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
            $previous = Sale::forMerchant($merchant->id)->where('idempotency_key', $data['idempotency_key'])->first();
            if ($previous) {
                if ($previous->user_id !== $actor->id || ! hash_equals($previous->request_hash, $hash)) {
                    $this->reject('Kode pembayaran sudah digunakan. Periksa riwayat transaksi.');
                }

                return $previous;
            }

            $shift = $this->currentShift($actor, $data['shift_id']);
            if (! $shift) {
                $this->reject('Sif ini sudah tidak aktif. Buka halaman sif untuk mulai berjualan.');
            }

            $products = Product::forMerchant($merchant->id)
                ->whereIn('id', array_column($data['items'], 'product_id'))
                ->where('active', true)->where('available', true)->whereNull('archived_at')
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lines = [];
            $subtotal = 0;
            foreach ($data['items'] as $index => $item) {
                $product = $products->get($item['product_id']);
                if (! $product || ! hash_equals(self::catalogKey($product), $item['catalog_key'])) {
                    $this->reject($ticket
                        ? 'Item servis berubah atau tidak tersedia. Periksa katalog dan ajukan penawaran baru.'
                        : 'Menu berubah atau tidak tersedia. Muat ulang halaman kasir.');
                }
                if ($ticket && $product->kind === 'service' && $product->flexible_price) {
                    $item['service_price'] = $ticket->lines[$index]['price'];
                }
                if (! $ticket && $actor->role === 'cashier' && isset($item['service_price']) && $item['service_price'] < $product->price) {
                    $this->reject('Harga jasa di bawah harga katalog memerlukan pemilik.');
                }
                $line = $this->priceLine($product, $item);
                if ($ticket && $line['price'] !== $ticket->lines[$index]['price']) {
                    $this->reject('Harga berbeda dengan penawaran yang disetujui.');
                }
                $lines[] = $line;
                $subtotal += $line['price'] * $line['quantity'];
            }

            if ($actor->role === 'cashier' && $subtotal * $merchant->cashier_discount < $data['discount'] * 100) {
                $this->reject('Diskon melampaui batas kasir. Hubungi pemilik.');
            }
            $total = $subtotal - $data['discount'];
            if ($total < 1 || $total > 999_999_999_999) {
                $this->reject('Total setelah diskon harus Rp1 hingga Rp999.999.999.999.');
            }
            $due = $total - ($deposit?->amount ?? 0);
            if ($due < 0 || ($ticket && $ticket->total !== $total)) {
                $this->reject('Periksa kembali penawaran dan uang muka.');
            }
            $method = $data['payment_method'];
            if ($due === 0) {
                $paid = 0;
                $method = $deposit->payment_method;
            } elseif ($method === 'qris') {
                if (! ($data['qris_confirmed'] ?? false)) {
                    $this->reject('Periksa dan konfirmasi pembayaran di aplikasi QRIS Anda.');
                }
                $paid = $due;
            } else {
                $paid = (int) ($data['paid'] ?? 0);
                if ($paid < $due) {
                    $this->reject('Uang tunai yang diterima kurang dari total belanja.');
                }
            }

            $sale = Sale::create([
                'merchant_id' => $merchant->id,
                'user_id' => $actor->id,
                'cashier_name' => $actor->name,
                'shift_id' => $shift->id,
                'number' => 'DK-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(6))),
                'idempotency_key' => $data['idempotency_key'],
                'request_hash' => $hash,
                'order_type' => $data['order_type'],
                'subtotal' => $subtotal,
                'discount' => $data['discount'],
                'total' => $total,
                'payment_method' => $method,
                'repair_reference' => $ticket?->number,
                'deposit' => $deposit?->amount ?? 0,
                'deposit_method' => $deposit?->payment_method,
                'paid' => $paid,
                'change' => $paid - $due,
                'status' => 'completed',
            ]);

            $sale->items()->createMany($lines);
            $held = Reservations::quantities($merchant->id, $ticket?->id);
            foreach ($lines as $line) {
                if ($line['track_stock']) {
                    $product = $products->get($line['product_id']);
                    $reserved = $held[$product->id] ?? 0;
                    if (($merchant->prevent_negative || $reserved) && $product->stock < $reserved + $line['quantity']) {
                        $this->reject("Stok {$product->name} tidak cukup. Kurangi jumlah pesanan.");
                    }
                    $this->move($actor, $product, $sale, -$line['quantity'], 'sale');
                }
            }
            if ($data['discount']) {
                audit('sale.discount', ['sale_id' => $sale->id, 'amount' => $data['discount']]);
            }
            audit('sale.completed', ['sale_id' => $sale->id, 'shift_id' => $shift->id]);

            return $sale;
        }, 3);
    }

    private function priceLine(Product $product, array $item): array
    {
        $price = (int) $product->price;
        if (isset($item['service_price'])) {
            if ($product->kind !== 'service' || ! $product->flexible_price) {
                $this->reject("Harga {$product->name} tidak dapat diubah di kasir.");
            }
            $price = (int) $item['service_price'];
            if ($price < 1 || $price > 999_999_999) {
                $this->reject('Harga jasa harus Rp1 hingga Rp999.999.999.');
            }
        }
        $options = [];
        $variant = $item['variant'] ?? null;
        if ($product->variants || $variant !== null) {
            $choice = $product->variants[$variant] ?? null;
            if (! $choice) {
                $this->reject("Pilih varian {$product->name} yang tersedia.");
            }
            $price += (int) $choice['price'];
            $options[] = $choice['name'];
        }

        $selected = [];
        foreach ($item['modifiers'] as $modifier) {
            $group = (int) $modifier['group'];
            $option = (int) $modifier['option'];
            $config = $product->modifiers[$group] ?? null;
            $choice = $config['options'][$option] ?? null;
            if (! $choice || isset($selected[$group][$option]) || (isset($selected[$group]) && ! $config['multiple'])) {
                $this->reject("Periksa pilihan tambahan untuk {$product->name}.");
            }
            $selected[$group][$option] = true;
            $price += (int) $choice['price'];
            $options[] = $config['name'].' · '.$choice['name'];
        }

        return [
            'merchant_id' => $product->merchant_id,
            'product_id' => $product->id,
            'name' => $product->name,
            'kind' => $product->kind,
            'price' => $price,
            'cost' => $product->cost,
            'quantity' => (int) $item['quantity'],
            'options' => $options,
            'note' => $item['note'] ?? null,
            'track_stock' => $product->kind !== 'service' && $product->track_stock,
        ];
    }

    private function move(User $actor, Product $product, Sale $sale, int $delta, string $type): void
    {
        $product->stock += $delta;
        $product->save();
        StockMovement::create([
            'merchant_id' => $sale->merchant_id,
            'user_id' => $actor->id,
            'product_id' => $product->id,
            'sale_id' => $sale->id,
            'type' => $type,
            'quantity' => $delta,
            'balance' => $product->stock,
            'note' => $sale->number,
        ]);
    }

    // Full reversals only. The original sale is the natural idempotency key.
    public function reverse(User $actor, int $id, array $data): void
    {
        abort_unless($actor->role === 'owner', 403);
        DB::transaction(function () use ($actor, $id, $data) {
            $merchant = $this->lockAccount($actor);
            $sale = Sale::forMerchant($merchant->id)->lockForUpdate()->findOrFail($id);
            if ($sale->status !== 'completed') {
                if ($sale->status === $data['status'] && $sale->refunded_by === $actor->id
                    && $sale->refund_reason === $data['reason'] && $sale->refund_shift_id === (int) $data['shift_id']) {
                    return;
                }
                $this->reject('Transaksi sudah dibatalkan atau dananya telah dikembalikan.');
            }
            $shift = $this->currentShift($actor, $data['shift_id']);
            if (! $shift) {
                $this->reject('Buka sif Anda sendiri untuk mencatat pengembalian dana.');
            }

            $sale->update([
                'status' => $data['status'],
                'refunded_by' => $actor->id,
                'refund_shift_id' => $shift->id,
                'refunded_at' => now(),
                'refund_reason' => $data['reason'],
            ]);

            if ($sale->repair_reference !== null) {
                RepairPayments::reverse($sale);
            }
            $items = $sale->items()->where('merchant_id', $merchant->id)->where('track_stock', true)->orderBy('product_id')->get();
            foreach ($items as $item) {
                $product = Product::forMerchant($merchant->id)->lockForUpdate()->findOrFail($item->product_id);
                $this->move($actor, $product, $sale, $item->quantity, $data['status'] === 'refunded' ? 'refund' : 'cancel');
            }
            audit('sale.'.$sale->status, ['sale_id' => $id, 'shift_id' => $shift->id, 'reason' => $data['reason']]);
        }, 3);
    }

    public function open(User $actor, int $cash): Shift
    {
        return DB::transaction(function () use ($actor, $cash) {
            $this->lockAccount($actor);
            if ($this->currentShift($actor)) {
                $this->reject('Anda sudah punya sif aktif.');
            }

            $shift = Shift::create([
                'merchant_id' => $actor->merchant_id, 'user_id' => $actor->id,
                'opening_cash' => $cash, 'opened_at' => now(),
            ]);
            audit('shift.opened', ['shift_id' => $shift->id]);

            return $shift;
        }, 3);
    }

    // Never rewrite a closed drawer. Deduct each cash reversal from the shift
    // where money was returned, including reversals of sales from earlier shifts.
    public function drawer(Shift $shift): array
    {
        $cash = Sale::forMerchant($shift->merchant_id)->where('payment_method', 'cash');
        $deposits = RepairDeposit::forMerchant($shift->merchant_id)->where('payment_method', 'cash');
        // Use a single database snapshot even when a sale or return occurs
        // while another terminal is displaying the balance.
        $totals = DB::query()
            ->selectSub((clone $cash)->where('shift_id', $shift->id)->selectRaw('sum(total - deposit)'), 'received')
            ->selectSub((clone $cash)->where('refund_shift_id', $shift->id)->selectRaw('sum(total - deposit)'), 'returned')
            ->selectSub((clone $deposits)->where('shift_id', $shift->id)->selectRaw('sum(amount)'), 'deposits')
            ->selectSub($deposits->where('refund_shift_id', $shift->id)->selectRaw('sum(amount)'), 'deposit_returns')
            ->first();
        $received = (int) $totals->received + (int) $totals->deposits;
        $returned = (int) $totals->returned + (int) $totals->deposit_returns;

        return [
            'received' => $received, 'returned' => $returned,
            'expected' => $shift->opening_cash + $received - $returned,
        ];
    }

    public function close(User $actor, int $id, int $actual, int $expected): void
    {
        DB::transaction(function () use ($actor, $id, $actual, $expected) {
            $this->lockAccount($actor);
            $shift = Shift::forMerchant($actor->merchant_id)
                ->when($actor->role !== 'owner', fn ($q) => $q->where('user_id', $actor->id))
                ->lockForUpdate()->findOrFail($id);
            if ($shift->closed_at) {
                $this->reject('Sif ini sudah ditutup.');
            }
            if ($expected !== $this->drawer($shift)['expected']) {
                $this->reject('Saldo kas berubah. Muat ulang dan hitung kembali uang di laci.');
            }
            $shift->update([
                'closed_at' => now(), 'actual_cash' => $actual,
                'expected_cash' => $expected, 'discrepancy' => $actual - $expected,
            ]);
            audit('shift.closed', ['shift_id' => $id, 'discrepancy' => $actual - $expected]);
        }, 3);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['transaction' => $message]);
    }
}
