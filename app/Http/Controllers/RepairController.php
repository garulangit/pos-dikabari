<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RepairTicket;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\RepairWorkflow;
use App\Services\Sales;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class RepairController extends Controller
{
    private const GROUPS = [
        'queue' => ['received', 'queued'],
        'work' => ['inspecting', 'waiting_parts', 'repairing', 'testing'],
        'response' => ['approval', 'rejected'],
        'pickup' => ['ready'],
        'done' => ['completed'],
    ];

    public function index(Request $request): View
    {
        $merchant = $request->user()->merchant;
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'group' => ['nullable', Rule::in([...array_keys(self::GROUPS), 'late', 'open', 'all'])],
            'status' => ['nullable', Rule::in(array_keys(RepairTicket::STATUSES))],
            'technician' => ['nullable', 'integer', 'min:1'],
        ]);
        $all = RepairTicket::forMerchant($merchant->id);
        $counts = (clone $all)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $totals = [];
        foreach (self::GROUPS as $key => $statuses) {
            $totals[$key] = $counts->only($statuses)->sum();
        }
        $late = (clone $all)->whereNotIn('status', [...RepairTicket::TERMINAL, 'ready'])->where('expected_date', '<', today()->toDateString());
        $totals['late'] = (clone $late)->count();
        $income = null;
        if ($request->user()->role === 'owner') {
            $sales = Sale::forMerchant($merchant->id)->whereNotNull('repair_reference')->where('status', 'completed')->where('created_at', '>=', today()->startOfMonth());
            $income = SaleItem::forMerchant($merchant->id)->whereIn('sale_id', $sales->select('id'))
                ->selectRaw('kind, sum(price * quantity) as subtotal')->groupBy('kind')->pluck('subtotal', 'kind');
            $unpaid = (clone $all)->whereNull('sale_id')->whereNotIn('status', RepairTicket::TERMINAL);
            $income['deposit'] = (clone $unpaid)->sum('deposit');
            $income['due'] = $unpaid->where('decision', 'approved')->sum(DB::raw('total - deposit'));
        }
        $group = $filters['group'] ?? 'all';
        $query = match ($group) {
            'late' => $late,
            'all' => $all,
            'open' => $all->whereNotIn('status', RepairTicket::TERMINAL),
            default => $all->whereIn('status', self::GROUPS[$group]),
        };
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($term, $merchant) {
                $q->whereLike('number', $term)->orWhereLike('serial', $term)->orWhereLike('device', $term)->orWhereLike('brand', $term)->orWhereLike('model', $term)
                    ->orWhereHas('customer', fn ($q) => $q->forMerchant($merchant->id)->where(fn ($q) => $q->whereLike('name', $term)->orWhereLike('phone', $term)));
            });
        }
        $tickets = $query->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['technician'] ?? null, fn ($q, $tech) => $q->where('technician_id', $tech))
            ->with(['customer', 'technician'])
            ->orderByRaw('CASE WHEN status IN (?,?,?) THEN 1 ELSE 0 END', RepairTicket::TERMINAL)
            ->orderByDesc('priority')->latest('id')->paginate(20)->withQueryString();
        $technicians = $merchant->technicians()->orderBy('name')->get();
        $statuses = RepairTicket::STATUSES;

        return view('repairs.index', compact('merchant', 'tickets', 'statuses', 'totals', 'group', 'technicians', 'income', 'filters'));
    }

    public function show(Request $request, int $id, Sales $sales): View
    {
        $user = $request->user();
        $merchant = $user->merchant;
        $ticket = RepairTicket::forMerchant($merchant->id)->with(['customer', 'events', 'technician', 'sale'])->findOrFail($id);
        $ticket->setRelation('merchant', $merchant);
        $shift = $sales->currentShift($user);
        $statuses = RepairTicket::STATUSES;
        $next = RepairWorkflow::next($ticket);
        $revision = $ticket->events->last()?->id ?? 0;
        $technicians = $merchant->technicians()->where('active', true)->orderBy('name')->get();
        $catalog = [];
        if (! $ticket->terminal() && ! $ticket->sale_id) {
            $catalog = Product::forMerchant($merchant->id)->whereNull('archived_at')->where('active', true)->where('available', true)
                ->orderByDesc('kind')->orderBy('name')->get(['id', 'name', 'kind', 'price', 'flexible_price', 'variants', 'modifiers'])
                ->reject(fn ($product) => $product->variants || $product->modifiers)
                ->map(fn ($product) => ['id' => $product->id, 'label' => Product::KINDS[$product->kind].' · '.$product->name, 'price' => $product->price, 'flexible' => $product->flexible_price])
                ->values()->all();
        }
        $history = DB::table('repair_quote_history')->where('merchant_id', $merchant->id)->where('ticket_id', $id)->orderByDesc('version')->get();

        return view('repairs.show', compact('ticket', 'merchant', 'user', 'shift', 'statuses', 'next', 'technicians', 'catalog', 'revision', 'history'));
    }

    public function receipt(Request $request, int $id): View
    {
        $merchant = $request->user()->merchant;
        $ticket = RepairTicket::forMerchant($merchant->id)->with('customer')->findOrFail($id);
        $ticket->setRelation('merchant', $merchant);
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd));
        $qr = base64_encode($writer->writeString($ticket->trackingUrl()));

        return view('repairs.receipt', compact('ticket', 'merchant', 'qr'));
    }

    public function progress(Request $request, int $id, RepairWorkflow $workflow): RedirectResponse
    {
        $input = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(array_keys(RepairTicket::STATUSES))],
            'technician_id' => ['nullable', 'integer', 'min:1'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'public_note' => ['nullable', 'string', 'max:500'],
            'expected_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $workflow->progress($request->user(), $id, $input);

        return to_route('repairs.show', $id)->with('success', 'Progres tiket tersimpan.');
    }

    public function quote(Request $request, int $id, RepairWorkflow $workflow): RedirectResponse
    {
        $integer = $request->isJson() ? 'integer:strict' : 'integer';
        $input = $request->validate([
            'revision' => ['required', $integer, 'min:0'],
            'diagnosis' => ['required', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'lines.*' => ['array:product_id,price,quantity'],
            'lines.*.product_id' => ['required', $integer, 'min:1', 'distinct'],
            'lines.*.price' => ['sometimes', 'required', $integer, 'between:1,999999999'],
            'lines.*.quantity' => ['required', $integer, 'between:1,999'],
        ], ['lines.*.product_id.distinct' => 'Gabungkan item yang sama dengan mengubah jumlahnya.']);
        $workflow->quote($request->user(), $id, $input);

        return to_route('repairs.show', [$id, 'share' => 1])->with('success', 'Penawaran tersimpan. Bagikan tautan persetujuan kepada pelanggan.');
    }
}
