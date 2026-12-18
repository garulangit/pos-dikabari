<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Reservations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $merchantId = $request->user()->merchant_id;
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'low' => ['nullable', 'boolean']]);
        $products = $this->tracked($merchantId);
        $lowCount = (clone $products)->where('active', true)->whereColumn('stock', '<=', 'low_stock_threshold')->count();

        if ($filters['low'] ?? false) {
            $products->where('active', true)->whereColumn('stock', '<=', 'low_stock_threshold');
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $products->where(function ($query) use ($term) {
                $query->whereLike('name', $term)->orWhereLike('sku', $term)->orWhereLike('barcode', $term);
            });
        }

        return view('inventory.index', [
            'products' => $products->orderBy('stock')->orderBy('id')->paginate(12)->withQueryString(),
            'movements' => $this->history($merchantId)->paginate(12, ['*'], 'history')->withQueryString(),
            'lowCount' => $lowCount, 'filters' => $filters,
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $merchantId = $request->user()->merchant_id;
        $product = $this->tracked($merchantId)->findOrFail($id);

        return view('inventory.show', [
            'product' => $product,
            'movements' => $this->history($merchantId)->where('product_id', $id)->paginate(12),
        ]);
    }

    public function adjust(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'type' => ['required', 'in:restock,adjustment'],
            'quantity' => ['required', 'integer', 'between:0,999999999'],
            'expected' => ['required', 'integer'],
            'note' => ['required', 'string', 'max:255'],
        ], [], ['quantity' => 'jumlah', 'note' => 'catatan', 'type' => 'jenis perubahan', 'expected' => 'stok terakhir']);

        DB::transaction(function () use ($user, $id, $data) {
            $product = $this->tracked($user->merchant_id)->lockForUpdate()->findOrFail($id);
            if ($product->stock !== (int) $data['expected']) {
                throw ValidationException::withMessages(['expected' => 'Stok berubah sejak halaman dibuka. Periksa saldo terbaru sebelum menyimpan lagi.']);
            }
            $balance = (int) $data['quantity'];
            if ($data['type'] === 'restock') {
                $balance += $product->stock;
            }
            if ($balance === $product->stock) {
                throw ValidationException::withMessages(['quantity' => 'Masukkan jumlah yang mengubah stok.']);
            }
            if ($balance > 999999999) {
                throw ValidationException::withMessages(['quantity' => 'Stok akhir maksimal 999.999.999 unit.']);
            }
            if ($balance < (Reservations::quantities($user->merchant_id)[$id] ?? 0)) {
                throw ValidationException::withMessages(['quantity' => 'Stok masih dipesan untuk servis.']);
            }
            $delta = $balance - $product->stock;
            $product->update(['stock' => $balance]);
            $movement = StockMovement::create([
                'merchant_id' => $user->merchant_id, 'product_id' => $id, 'user_id' => $user->id,
                'type' => $data['type'], 'quantity' => $delta, 'balance' => $balance, 'note' => $data['note'],
            ]);
            audit('stock.changed', ['movement_id' => $movement->id, 'product_id' => $id, 'quantity' => $delta]);
        }, 3);

        return to_route('inventory.show', $id)->with('success', 'Perubahan stok sudah dicatat.');
    }

    private function tracked(int $merchantId): Builder
    {
        return Product::forMerchant($merchantId)->where('track_stock', true)->whereNull('archived_at');
    }

    private function history(int $merchantId): Builder
    {
        return StockMovement::forMerchant($merchantId)->with([
            'product' => fn ($query) => $query->where('merchant_id', $merchantId),
            'user' => fn ($query) => $query->where('merchant_id', $merchantId),
        ])->latest('id');
    }
}
