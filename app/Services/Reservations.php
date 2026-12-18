<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RepairTicket;
use Illuminate\Validation\ValidationException;

final class Reservations
{
    // Derived from live offers, so cancellation, replacement and settlement release units atomically.
    public static function quantities(int $merchant, ?int $except = null): array
    {
        $held = [];
        $tickets = RepairTicket::forMerchant($merchant)->where('decision', 'approved')
            ->whereNull('sale_id')->whereNotIn('status', RepairTicket::TERMINAL)
            ->when($except, fn ($q) => $q->whereKeyNot($except))->select('lines')->cursor();
        foreach ($tickets as $ticket) {
            foreach ($ticket->lines ?? [] as $line) {
                if (isset($line['product_id'])) {
                    $id = $line['product_id'];
                    $held[$id] = ($held[$id] ?? 0) + $line['quantity'];
                }
            }
        }

        return $held;
    }

    public static function check(RepairTicket $ticket): void
    {
        $lines = collect($ticket->lines)->groupBy('product_id');
        $products = Product::forMerchant($ticket->merchant_id)->whereIn('id', $lines->keys())
            ->where('active', true)->where('available', true)->whereNull('archived_at')
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $held = self::quantities($ticket->merchant_id);
        foreach ($lines as $id => $items) {
            $product = $products->get($id);
            if (! $product || $items->contains(fn ($line) => $line['catalog_key'] !== Sales::catalogKey($product))
                || ($product->track_stock && $product->stock < ($held[$id] ?? 0) + $items->sum('quantity'))) {
                throw ValidationException::withMessages(['decision' => 'Harga atau ketersediaan item berubah. Hubungi toko untuk memperbarui penawaran.']);
            }
        }
    }
}
