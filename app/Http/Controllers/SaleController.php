<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RepairTicket;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\Reservations;
use App\Services\Sales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private Sales $sales) {}

    public function pos(Request $request): View
    {
        $actor = $request->user();
        $shift = $this->sales->currentShift($actor);
        $held = $shift ? Reservations::quantities($actor->merchant_id) : [];
        $fields = [
            'id', 'name', 'category', 'price', 'sku', 'barcode', 'description',
            'variants', 'modifiers', 'stock', 'track_stock', 'kind', 'flexible_price',
        ];
        $products = $shift
            ? Product::forMerchant($actor->merchant_id)
                ->where('active', true)->where('available', true)->whereNull('archived_at')
                ->orderBy('name')->orderBy('id')->get([...$fields, 'image'])
                ->map(fn (Product $product) => $product->only($fields) + [
                    'kind_label' => Product::KINDS[$product->kind],
                    'reserved' => $held[$product->id] ?? 0,
                    'photo' => $product->image ? route('products.image', ['id' => $product->id, 'thumbnail' => 1], false) : null,
                    'key' => Sales::catalogKey($product),
                ])
            : collect();
        // Rank only the operator's own completed sales. Do not expose volumes to other staff.
        $frequent = $shift ? SaleItem::forMerchant($actor->merchant_id)
            ->whereIn('sale_id', Sale::forMerchant($actor->merchant_id)
                ->where('user_id', $actor->id)->where('status', 'completed')
                ->where('created_at', '>=', now()->subDays(30))->select('id'))
            ->groupBy('product_id')->orderByRaw('SUM(quantity) DESC')->orderBy('product_id')
            ->limit(24)->pluck('product_id')->intersect($products->pluck('id'))->values()->all() : [];
        $account = [$actor->merchant_id, $actor->id, $actor->session_version];
        $config = [
            'frequent' => $frequent,
            'draftScope' => hash_hmac('sha256', implode(':', [...$account, $shift?->id]), config('app.key')),
            'products' => $products,
            'strict' => $actor->merchant->prevent_negative,
            'account' => $account,
            'shiftId' => $shift?->id,
            'token' => csrf_token(),
            'uuid' => (string) Str::uuid(),
            'endpoint' => route('sales.store', [], false),
        ];

        return view('sales.pos', compact('shift', 'config'));
    }

    public function status(Request $request, string $key): JsonResponse
    {
        $actor = $request->user();
        $sale = Sale::forMerchant($actor->merchant_id)->where('user_id', $actor->id)->where('idempotency_key', $key)->first();

        return response()->json(['receipt' => $sale ? route('sales.show', $sale->id, false) : null]);
    }

    public function store(Request $request): JsonResponse
    {
        $integer = $request->isJson() ? 'integer:strict' : 'integer';
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'shift_id' => ['required', $integer, 'min:1'],
            'order_type' => ['required', 'in:dine_in,takeaway'],
            'discount' => ['required', $integer, 'between:0,999999999999'],
            'payment_method' => ['required', 'in:cash,qris'],
            'paid' => ['required_if:payment_method,cash', 'nullable', $integer, 'between:0,999999999999'],
            'qris_confirmed' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:product_id,catalog_key,quantity,variant,modifiers,note,service_price'],
            'items.*.product_id' => ['required', $integer, 'min:1'],
            'items.*.catalog_key' => ['required', 'string', 'size:64'],
            'items.*.service_price' => ['sometimes', 'required', $integer, 'between:1,999999999'],
            'items.*.quantity' => ['required', $integer, 'between:1,999'],
            'items.*.variant' => ['nullable', $integer, 'between:0,11'],
            'items.*.modifiers' => ['present', 'array', 'list', 'max:96'],
            'items.*.modifiers.*' => ['required', 'array:group,option'],
            'items.*.modifiers.*.group' => ['required', $integer, 'between:0,7'],
            'items.*.modifiers.*.option' => ['required', $integer, 'between:0,11'],
            'items.*.note' => ['nullable', 'string', 'max:150'],
        ]);
        $sale = $this->sales->checkout($request->user(), $data);

        return response()->json(['receipt' => route('sales.show', $sale->id)]);
    }

    private function visibleSales(User $actor): Builder
    {
        return Sale::forMerchant($actor->merchant_id)
            ->when($actor->role !== 'owner', fn ($query) => $query->where('user_id', $actor->id));
    }

    public function index(Request $request): View
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'method' => ['nullable', 'in:cash,qris'],
            'number' => ['nullable', 'string', 'max:40'],
        ]);
        $sales = $this->visibleSales($request->user())
            ->when($request->filled('date'), fn ($q) => $q->whereBetween('created_at', [
                $request->date('date')->startOfDay(), $request->date('date')->endOfDay(),
            ]))
            ->when($request->filled('method'), fn ($q) => $q->where(fn ($methods) => $methods->where('payment_method', $request->input('method'))->orWhere('deposit_method', $request->input('method'))))
            ->when($request->filled('number'), fn ($q) => $q->where('number', 'like', '%'.$request->input('number').'%'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('sales.index', compact('sales'));
    }

    public function show(Request $request, int $id): View
    {
        $actor = $request->user();
        $merchant = $actor->merchant;
        $sale = $this->visibleSales($actor)
            ->with(['items' => fn ($q) => $q->where('merchant_id', $merchant->id)->orderBy('id')])
            ->findOrFail($id);
        $shift = $this->sales->currentShift($actor);
        $ticketId = $merchant->repairs_enabled && $sale->repair_reference
            ? RepairTicket::forMerchant($merchant->id)->where('sale_id', $sale->id)->value('id')
            : null;
        $reversedBy = $sale->refunded_by
            ? User::where('merchant_id', $merchant->id)->whereKey($sale->refunded_by)->value('name')
            : null;
        $status = ['completed' => 'Lunas', 'refunded' => 'Dana dikembalikan', 'cancelled' => 'Dibatalkan'][$sale->status];
        $method = $sale->paymentLabel();
        $orderType = match (true) {
            $sale->repair_reference !== null => 'Servis '.$sale->repair_reference,
            $sale->items->contains(fn ($item) => $item->kind !== 'product') => 'Transaksi langsung',
            $sale->order_type === 'dine_in' => 'Makan di tempat',
            default => 'Bawa pulang',
        };

        $lines = [
            '*'.$merchant->name.'*', $merchant->address, $merchant->phone,
            $sale->number.' · '.$sale->created_at->format('d/m/Y H:i'),
            'Kasir: '.$sale->cashier_name, $orderType, '------------------------',
        ];
        foreach ($sale->items as $item) {
            $lines[] = $item->quantity.' × '.$item->name.'  '.rp($item->quantity * $item->price);
            $lines[] = implode(', ', $item->options ?? []);
            $lines[] = $item->note;
        }
        $lines[] = '------------------------';
        if ($sale->discount > 0) {
            $lines[] = 'Subtotal '.rp($sale->subtotal);
            $lines[] = 'Diskon −'.rp($sale->discount);
        }
        $lines[] = '*Total '.rp($sale->total).'*';
        if ($sale->deposit) {
            $lines[] = 'Uang muka '.($sale->deposit_method === 'cash' ? 'tunai' : 'QRIS').' '.rp($sale->deposit);
            $lines[] = 'Pelunasan '.($sale->payment_method === 'cash' ? 'tunai' : 'QRIS').' '.rp($sale->total - $sale->deposit);
        }
        $lines[] = $method.' · '.$status;
        if ($sale->payment_method === 'cash') {
            $lines[] = 'Tunai '.rp($sale->paid).' · Kembali '.rp($sale->change);
        }
        $lines[] = $merchant->receipt_footer;
        $message = implode("\n", array_filter($lines, fn ($line) => filled($line)));

        return view('sales.show', compact('sale', 'merchant', 'shift', 'status', 'method', 'orderType', 'message', 'reversedBy', 'ticketId'));
    }

    public function reverse(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:cancelled,refunded'],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
            'shift_id' => ['required', 'integer', 'min:1'],
            'confirmed' => ['required', 'accepted'],
        ]);
        $this->sales->reverse($request->user(), $id, $data);

        return to_route('sales.show', $id)->with('success', 'Pengembalian dana dan stok tercatat.');
    }
}
