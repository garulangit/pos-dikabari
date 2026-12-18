<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RepairDeposit;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const STATUSES = [
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'refunded' => 'Dana kembali',
    ];

    private const PAYMENTS = ['cash' => 'Tunai', 'qris' => 'QRIS'];

    public function dashboard(Request $request): View
    {
        return $this->summary($request, true);
    }

    public function index(Request $request): View
    {
        return $this->summary($request, false);
    }

    /**
     * The sale's original date determines its reporting period. A full reversal
     * removes revenue AND cost in that period. Drawer movements use shift dates.
     */
    private function selection(Request $request, bool $dashboard): array
    {
        $input = $request->validate([
            'period' => ['sometimes', 'required', $dashboard ? 'in:day,week,month' : 'in:day,week,month,custom'],
            'from' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d'],
            'to' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:from', 'before:9999-12-31'],
        ], [
            'period.in' => 'Pilih periode laporan yang tersedia.',
            'from.required' => 'Pilih tanggal awal.',
            'to.required' => 'Pilih tanggal akhir.',
            'from.date_format' => 'Tanggal awal tidak valid.',
            'to.date_format' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            'to.before' => 'Tanggal akhir di luar jangkauan.',
        ]);

        $period = $input['period'] ?? ($dashboard ? 'day' : 'month');
        $today = CarbonImmutable::today();
        $from = match ($period) {
            'day' => $today,
            'week' => $today->startOfWeek(CarbonImmutable::MONDAY),
            'month' => $today->startOfMonth(),
            'custom' => CarbonImmutable::parse($input['from']),
        };
        $to = $period === 'custom' ? CarbonImmutable::parse($input['to']) : $today;
        $merchant = $request->user()->merchant_id;
        $sales = Sale::forMerchant($merchant)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to->addDay());

        return [$merchant, $sales, $period, $from, $to];
    }

    private function summary(Request $request, bool $dashboard): View
    {
        [$merchant, $sales, $period, $from, $to] = $this->selection($request, $dashboard);

        // Read all sections from the same snapshot, then release before rendering.
        $data = DB::transaction(function () use ($merchant, $sales, $period, $from, $to, $dashboard) {
            $completed = (clone $sales)->where('status', 'completed');
            $items = SaleItem::forMerchant($merchant)->whereIn('sale_id', (clone $completed)->select('id'));

            $totals = (clone $sales)
                ->selectRaw('COALESCE(SUM(subtotal), 0) AS subtotal, COALESCE(SUM(discount), 0) AS discounts')
                ->selectRaw("COUNT(CASE WHEN status = 'completed' THEN 1 END) AS transactions")
                ->selectRaw("COALESCE(SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END), 0) AS revenue")
                ->selectRaw("COALESCE(SUM(CASE WHEN status = 'refunded' THEN total ELSE 0 END), 0) AS refunds")
                ->selectRaw("COALESCE(SUM(CASE WHEN status = 'cancelled' THEN total ELSE 0 END), 0) AS cancellations")
                ->toBase()->first();

            $totals->cost = (int) (clone $items)->sum(DB::raw('quantity * cost'));
            $totals->profit = $totals->revenue - $totals->cost;
            $totals->average = $totals->transactions
                ? intdiv($totals->revenue + intdiv($totals->transactions, 2), $totals->transactions)
                : 0;

            // Group by stable IDs and display the latest name from the sales
            // in range, even if the product or cashier is renamed later.
            $ranking = $items->groupBy('product_id')
                ->selectRaw('product_id, MAX(id) AS last_item, SUM(quantity) AS units');
            $best = SaleItem::forMerchant($merchant)
                ->joinSub($ranking, 'ranking', 'sale_items.id', '=', 'ranking.last_item')
                ->select('sale_items.name', 'ranking.units')
                ->orderByDesc('ranking.units')->orderBy('ranking.product_id')
                ->limit($dashboard ? 5 : 10)->toBase()->get();

            $data = compact('totals', 'best');

            if ($dashboard) {
                $stock = Product::forMerchant($merchant)->whereNull('archived_at')
                    ->where('active', true)->where('track_stock', true)
                    ->whereColumn('stock', '<=', 'low_stock_threshold');

                return $data + [
                    'stockCount' => (clone $stock)->count(),
                    'stock' => $stock->orderBy('stock')->orderBy('name')->limit(5)->get(),
                    'recent' => $sales->latest()->orderByDesc('id')->limit(5)->get(),
                    'series' => $this->trend($completed, $period, $from),
                ];
            }

            // Revenue is recognized only on completion. A split tender sale
            // contributes its respective amount to each payment method.
            $flows = [];
            $payments = collect();
            foreach (self::PAYMENTS as $key => $label) {
                $deposits = RepairDeposit::forMerchant($merchant)->where('payment_method', $key);
                $tenders = Sale::forMerchant($merchant)->where('payment_method', $key);
                $flows[$key] = [
                    'Uang muka diterima' => (clone $deposits)->whereBetween('created_at', [$from, $to->endOfDay()])->sum('amount'),
                    'Penjualan dan pelunasan' => (clone $tenders)->whereBetween('created_at', [$from, $to->endOfDay()])->sum(DB::raw('total - deposit')),
                    'Pengembalian uang muka' => (clone $deposits)->whereBetween('refunded_at', [$from, $to->endOfDay()])->sum('amount'),
                    'Pengembalian penjualan' => (clone $tenders)->whereBetween('refunded_at', [$from, $to->endOfDay()])->sum(DB::raw('total - deposit')),
                ];
                $payments[$key] = (clone $completed)
                    ->where(fn ($q) => $q->where('payment_method', $key)->orWhere('deposit_method', $key))
                    ->selectRaw('COUNT(*) AS transactions')
                    ->selectRaw('COALESCE(SUM(CASE WHEN payment_method = ? THEN total - deposit ELSE 0 END + CASE WHEN deposit_method = ? THEN deposit ELSE 0 END), 0) AS revenue', [$key, $key])
                    ->toBase()->first();
            }
            $summary = $completed->selectRaw('COUNT(*) AS transactions, SUM(total) AS revenue, user_id, MAX(id) AS last_sale')->groupBy('user_id');

            return $data + [
                'payments' => $payments, 'flows' => $flows,
                'cashiers' => Sale::forMerchant($merchant)
                    ->joinSub($summary, 'summary', 'sales.id', '=', 'summary.last_sale')
                    ->select('sales.cashier_name', 'summary.transactions', 'summary.revenue')
                    ->orderByDesc('summary.revenue')->orderBy('summary.user_id')->toBase()->get(),
            ];
        });

        return view('reports.'.($dashboard ? 'dashboard' : 'index'), $data + compact('period', 'from', 'to') + [
            'statuses' => self::STATUSES,
            'methods' => self::PAYMENTS,
        ]);
    }

    private function trend(Builder $completed, string $period, CarbonImmutable $from): array
    {
        // Both SQLite and PostgreSQL store local sale times as YYYY-MM-DD HH:MM:SS.
        $hourly = $period === 'day';
        $bucket = $hourly ? 'substr(cast(created_at as text), 1, 13)' : 'substr(cast(created_at as text), 1, 10)';
        $amounts = $completed->selectRaw("$bucket AS bucket, SUM(total) AS revenue")
            ->groupByRaw($bucket)->toBase()->pluck('revenue', 'bucket');

        $points = [];
        $length = match ($period) {
            'day' => 24,
            'week' => 7,
            'month' => $from->daysInMonth,
        };
        for ($i = 0; $i < $length; $i++) {
            $date = $hourly ? $from->addHours($i) : $from->addDays($i);
            if ($date->isFuture()) {
                break;
            }
            $points[] = [
                'amount' => (int) $amounts->get($date->format($hourly ? 'Y-m-d H' : 'Y-m-d'), 0),
                'title' => $date->format($hourly ? 'H:i' : 'd/m/Y'),
                'label' => match ($period) {
                    'day' => $i % 4 === 0 ? $date->format('H') : '',
                    'week' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'][$i],
                    'month' => $i === 0 || ($i + 1) % 5 === 0 ? $date->format('j') : '',
                },
            ];
        }

        return $points;
    }

    public function export(Request $request): StreamedResponse
    {
        [$merchant, $sales, , $from, $to] = $this->selection($request, false);
        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages(['to' => 'Ekspor maksimal 366 hari.']);
        }
        audit('reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]);
        $cost = SaleItem::forMerchant($merchant)->whereColumn('sale_id', 'sales.id')
            ->selectRaw('SUM(quantity * cost)');
        $rows = $sales->select('sales.*')->selectSub($cost, 'item_cost')->oldest()->orderBy('id');
        $filename = 'penjualan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Waktu transaksi (WIB)', 'No. transaksi', 'Kasir', 'Pembayaran', 'Status',
                'Subtotal', 'Diskon', 'Nilai transaksi', 'Pengembalian dana', 'Pembatalan',
                'Omzet', 'HPP', 'Laba kotor', 'Waktu koreksi (WIB)',
            ], ',', '"', '');
            foreach ($rows->cursor() as $sale) {
                $revenue = $sale->status === 'completed' ? $sale->total : 0;
                $cost = $sale->status === 'completed' ? (int) $sale->item_cost : 0;
                fputcsv($stream, [
                    $sale->created_at->format('d/m/Y H:i'), $this->cell($sale->number),
                    $this->cell($sale->cashier_name), $sale->paymentLabel(),
                    self::STATUSES[$sale->status], $sale->subtotal, $sale->discount, $sale->total,
                    $sale->status === 'refunded' ? $sale->total : 0,
                    $sale->status === 'cancelled' ? $sale->total : 0,
                    $revenue, $cost, $revenue - $cost, $sale->refunded_at?->format('d/m/Y H:i'),
                ], ',', '"', '');
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function cell(string $value): string
    {
        // Neutralize spreadsheet formulas even if prefixed with invisible characters.
        return preg_match('/^[\p{Z}\p{C}]*[=+@\-＝＋－＠]/u', $value) ? "'".$value : $value;
    }
}
