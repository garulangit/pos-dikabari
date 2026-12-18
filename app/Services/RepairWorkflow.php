<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Product;
use App\Models\RepairTechnician;
use App\Models\RepairTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RepairWorkflow
{
    public static function lockMerchant(User $user): Merchant
    {
        $merchant = app(Sales::class)->lockAccount($user);
        abort_unless($merchant->repairs_enabled, 403);

        return $merchant;
    }

    // Only the public approval endpoint can grant permission to start work.
    public static function next(RepairTicket $ticket): array
    {
        if ($ticket->terminal()) {
            return [];
        }
        if ($ticket->sale_id) {
            return $ticket->status === 'ready' ? ['completed'] : [];
        }
        $steps = match ($ticket->status) {
            'received' => ['queued', 'inspecting'],
            'queued','rejected' => ['inspecting'],
            'inspecting' => $ticket->decision === 'approved' ? ['repairing', 'waiting_parts'] : [],
            'waiting_parts' => ['repairing'],
            'repairing' => ['testing', 'ready', 'waiting_parts'],
            'testing' => ['ready', 'repairing'],
            'ready' => ['repairing'],
            default => [],
        };
        if (! $ticket->deposit) {
            $steps[] = 'cancelled';
            $steps[] = 'unrepairable';
        }

        return $steps;
    }

    private function current(User $actor, int $id, int $revision): RepairTicket
    {
        $merchant = self::lockMerchant($actor);
        $ticket = RepairTicket::forMerchant($merchant->id)->lockForUpdate()->findOrFail($id);
        if ($ticket->terminal() || $revision !== (int) $ticket->events()->max('id')) {
            throw ValidationException::withMessages(['revision' => 'Tiket sudah berubah atau ditutup. Muat ulang halaman sebelum melanjutkan.']);
        }

        return $ticket;
    }

    public function progress(User $actor, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $ticket = $this->current($actor, $id, $data['revision']);
            $status = $data['status'];
            if ($status !== $ticket->status && ! in_array($status, self::next($ticket), true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status belum diizinkan. Periksa persetujuan dan pembayaran tiket.']);
            }
            if (isset($data['technician_id']) && (int) $data['technician_id'] !== $ticket->technician_id) {
                RepairTechnician::forMerchant($actor->merchant_id)->where('active', true)->findOrFail($data['technician_id']);
            }
            if ($status === 'completed') {
                if (! $ticket->sale_id || $ticket->sale?->status !== 'completed') {
                    throw ValidationException::withMessages(['status' => 'Lunasi tiket sebelum penyerahan.']);
                }
                $ticket->completed_at = now();
                $ticket->warranty_until = $ticket->warranty_days ? today()->addDays($ticket->warranty_days) : null;
            }
            $ticket->fill(collect($data)->only(['status', 'technician_id', 'internal_note', 'public_note', 'expected_date'])->all());
            if ($ticket->terminal()) {
                $ticket->approval_token = null;
                if ($ticket->decision === 'pending') {
                    $ticket->decision = null;
                }
            }
            if (! $ticket->isDirty()) {
                return;
            }
            $ticket->save();
            $ticket->record($status, $ticket->wasChanged('public_note') ? $ticket->public_note : null);
            audit('repair.progress', ['ticket_id' => $id, 'status' => $status, 'technician_id' => $ticket->technician_id]);
        }, 3);
    }

    public function quote(User $actor, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $ticket = $this->current($actor, $id, $data['revision']);
            if ($ticket->sale_id) {
                throw ValidationException::withMessages(['lines' => 'Tiket sudah dilunasi.']);
            }
            $catalog = Product::forMerchant($actor->merchant_id)->whereIn('id', array_column($data['lines'], 'product_id'))
                ->whereNull('archived_at')->where('active', true)->where('available', true)->get()->keyBy('id');
            $lines = [];
            $total = 0;
            foreach ($data['lines'] as $item) {
                $product = $catalog->get((int) $item['product_id']);
                if (! $product || $product->variants || $product->modifiers) {
                    throw ValidationException::withMessages(['lines' => 'Gunakan item aktif tanpa varian atau tambahan.']);
                }
                $flexible = $product->kind === 'service' && $product->flexible_price;
                if (isset($item['price']) && ! $flexible && (int) $item['price'] !== $product->price) {
                    throw ValidationException::withMessages(['lines' => 'Harga katalog berubah. Muat ulang sebelum menawarkan biaya.']);
                }
                if ($actor->role === 'cashier' && isset($item['price']) && $item['price'] < $product->price) {
                    throw ValidationException::withMessages(['lines' => 'Harga di bawah katalog memerlukan pemilik.']);
                }
                $price = (int) ($item['price'] ?? $product->price);
                $quantity = (int) $item['quantity'];
                $total += $price * $quantity;
                $lines[] = [
                    'product_id' => $product->id, 'name' => $product->name, 'kind' => $product->kind,
                    'flexible_price' => $flexible, 'price' => $price, 'quantity' => $quantity, 'catalog_key' => Sales::catalogKey($product),
                ];
            }
            if ($total < 1 || $total < $ticket->deposit || $total > 999_999_999_999) {
                throw ValidationException::withMessages(['lines' => 'Periksa total penawaran. Nilainya harus positif dan minimal sebesar uang muka.']);
            }
            // Keep superseded terms and the response time without archiving bearer tokens.
            if ($ticket->quote_version) {
                DB::table('repair_quote_history')->insert([
                    'merchant_id' => $ticket->merchant_id, 'ticket_id' => $id, 'version' => $ticket->quote_version,
                    'snapshot' => json_encode($ticket->only(['diagnosis', 'lines', 'total', 'decision', 'decided_at', 'approval_expires_at']), JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $ticket->update([
                'status' => 'approval', 'decision' => 'pending', 'diagnosis' => $data['diagnosis'],
                'lines' => $lines, 'total' => $total, 'quote_version' => $ticket->quote_version + 1,
                'decided_at' => null, 'approval_token' => Str::random(48), 'approval_expires_at' => now()->addDays(3),
            ]);
            $ticket->record('approval', 'Penawaran baru tersedia. Silakan periksa tautan dari toko.');
            audit('repair.quote', ['ticket_id' => $id, 'version' => $ticket->quote_version, 'total' => $total]);
        }, 3);
    }
}
