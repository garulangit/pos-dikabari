<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        // Wednesday in Jakarta, after both a month and week boundary.
        $this->travelTo(now()->setDate(2026, 5, 6)->setTime(15, 31));
        $this->owner = User::factory()->create(['name' => 'Mawar']);
        $this->product = Product::factory()->create([
            'merchant_id' => $this->owner->merchant_id,
            'name' => 'Es cokelat',
            'price' => 15000,
            'cost' => 5000,
        ]);
    }

    private function sale(
        string $number,
        string $date = '2026-05-06 11:30:00',
        int $quantity = 1,
        int $discount = 0,
        string $method = 'cash',
        string $status = 'completed',
        ?User $user = null,
        ?Product $product = null,
    ): Sale {
        $user ??= $this->owner;
        $product ??= $this->product;
        $merchant = $user->merchant_id;
        $shift = Shift::firstOrCreate(
            ['merchant_id' => $merchant, 'user_id' => $user->id],
            ['opening_cash' => 0, 'opened_at' => '2026-04-30 07:00:00']
        );
        $total = $product->price * $quantity - $discount;
        $sale = Sale::create([
            'merchant_id' => $merchant, 'user_id' => $user->id, 'shift_id' => $shift->id,
            'number' => $number, 'cashier_name' => $user->name,
            'idempotency_key' => $number, 'request_hash' => hash('sha256', $number),
            'subtotal' => $product->price * $quantity, 'discount' => $discount, 'total' => $total,
            'order_type' => 'takeaway', 'payment_method' => $method, 'paid' => $total, 'change' => 0,
            'status' => $status, 'created_at' => $date,
            'refunded_at' => $status === 'completed' ? null : now(),
        ]);
        $sale->items()->create([
            'merchant_id' => $merchant, 'product_id' => $product->id, 'name' => $product->name,
            'price' => $product->price, 'cost' => $product->cost, 'quantity' => $quantity,
        ]);

        return $sale;
    }

    public function test_reports_and_dashboard_use_historical_prices_and_exclude_reversed_sales(): void
    {
        $cashier = User::factory()->create([
            'role' => 'cashier', 'merchant_id' => $this->owner->merchant_id, 'name' => 'Melati',
        ]);
        $this->sale('IN-1', quantity: 2, discount: 2000);
        $this->sale('IN-2', method: 'qris', user: $cashier);
        $this->sale('IN-3', quantity: 10, discount: 1000, status: 'refunded');
        $this->sale('IN-4', status: 'cancelled');
        $this->product->update(['name' => 'Nama baru', 'price' => 20000, 'cost' => 9000]);
        $cashier->update(['name' => 'Kasir baru']);

        $report = $this->actingAs($this->owner)->get('/reports?period=day')->assertOk()
            ->assertSee('Es cokelat')->assertSee('Melati')->assertDontSee('Kasir baru')
            ->assertSee('Rp43.000')->assertSee('Rp28.000')->assertSee('Rp21.500');
        $totals = $report->viewData('totals');
        $this->assertSame(2, $totals->transactions);
        $this->assertSame(43000, $totals->revenue);
        $this->assertSame(15000, $totals->cost);
        $this->assertSame(28000, $totals->profit);
        $this->assertSame(21500, $totals->average);
        $this->assertSame(149000, $totals->refunds);
        $this->assertSame(15000, $totals->cancellations);
        $this->assertSame(3, $report->viewData('best')->first()->units);
        $this->assertSame(28000, $report->viewData('payments')['cash']->revenue);
        $this->assertSame(15000, $report->viewData('payments')['qris']->revenue);
        $this->assertSame(['Mawar' => 28000, 'Melati' => 15000],
            $report->viewData('cashiers')->pluck('revenue', 'cashier_name')->all());

        $dashboard = $this->get('/dashboard')->assertOk()->assertSee('IN-4')->assertSee('Rp43.000');
        $this->assertEquals($totals, $dashboard->viewData('totals'));
        $this->assertSame(43000, $dashboard->viewData('series')[11]['amount']);
    }

    public function test_name_changes_are_counted_once_and_the_average_rounds_to_whole_rupiah(): void
    {
        $this->sale('OLD', discount: 1);
        $this->owner->update(['name' => 'Mawar Putih']);
        $this->product->update(['name' => 'Cokelat susu', 'price' => 20000, 'cost' => 8000]);
        $this->sale('NEW');

        $report = $this->actingAs($this->owner)->get('/reports')->assertOk();
        $this->assertCount(1, $report->viewData('cashiers'));
        $this->assertSame(2, $report->viewData('cashiers')->first()->transactions);
        $this->assertSame('Mawar Putih', $report->viewData('cashiers')->first()->cashier_name);
        $this->assertCount(1, $report->viewData('best'));
        $this->assertSame('Cokelat susu', $report->viewData('best')->first()->name);
        $this->assertSame(2, $report->viewData('best')->first()->units);
        $this->assertSame(17500, $report->viewData('totals')->average);
        $this->assertSame(13000, $report->viewData('totals')->cost);
    }

    public function test_period_boundaries_and_later_refunds_follow_original_sale_dates(): void
    {
        $this->sale('APRIL', '2026-04-30 23:59:59', quantity: 3);
        $this->sale('FRIDAY', '2026-05-01 00:00:00', quantity: 2);
        $this->sale('SUNDAY', '2026-05-03 23:59:59', status: 'refunded');
        $this->sale('MONDAY', '2026-05-04 00:00:00', quantity: 2);
        $this->sale('WEDNESDAY', '2026-05-06 00:00:00');

        $this->actingAs($this->owner);
        foreach (['day' => 15000, 'week' => 45000, 'month' => 75000] as $period => $expected) {
            $dash = $this->get("/dashboard?period=$period")->assertOk();
            $this->assertSame($expected, array_sum(array_column($dash->viewData('series'), 'amount')));
            $this->assertSame($expected, $this->get("/reports?period=$period")->assertOk()->viewData('totals')->revenue);
        }
        $totals = $this->get('/reports?period=custom&from=2026-05-01&to=2026-05-03')
            ->assertOk()->viewData('totals');
        $this->assertSame(30000, $totals->revenue);
        $this->assertSame(15000, $totals->refunds);
        $this->get('/reports?period=custom&from=2026-05-04&to=2026-05-01')->assertSessionHasErrors('to');
        $this->get('/reports/export?period=custom&from=2026-02-30&to=2026-05-01')->assertSessionHasErrors('from');
    }

    public function test_owners_only_see_their_merchant_including_stock_and_csv(): void
    {
        $other = User::factory()->create(['name' => 'Kasir Rahasia']);
        $foreign = Product::factory()->create([
            'merchant_id' => $other->merchant_id, 'name' => 'Produk Rahasia', 'stock' => 1, 'track_stock' => true,
        ]);
        $this->sale('SECRET-01', user: $other, product: $foreign);
        $this->product->update(['track_stock' => true, 'stock' => 5, 'low_stock_threshold' => 5]);
        Product::factory()->create([
            'merchant_id' => $this->owner->merchant_id, 'track_stock' => false, 'stock' => 0,
        ]);
        $this->actingAs($this->owner);
        $this->get('/dashboard?merchant_id='.$other->merchant_id)->assertOk()
            ->assertSee('Es cokelat')->assertViewHas('stockCount', 1)
            ->assertDontSee('SECRET-01')->assertDontSee('Produk Rahasia')->assertDontSee('Kasir Rahasia');
        $totals = $this->get('/reports?merchant_id='.$other->merchant_id)->assertOk()
            ->assertDontSee('Kasir Rahasia')->assertDontSee('Produk Rahasia')->viewData('totals');
        $this->assertSame(0, $totals->transactions);
        $this->assertSame(0, $totals->average);
        $csv = $this->get('/reports/export?merchant_id='.$other->merchant_id)->assertOk()->streamedContent();
        $this->assertCount(1, explode("\n", trim($csv)));
        $this->assertStringNotContainsString('SECRET-01', $csv);
    }

    public function test_csv_respects_dates_reports_reversals_and_neutralizes_formula_cells(): void
    {
        $this->owner->update(['name' => ' =SUM(5,10)']);
        $this->sale('PREV', '2026-05-04 08:20:00');
        $this->sale('OK', '2026-05-05 10:00:00', quantity: 3, discount: 4000);
        $this->sale('REFUND', '2026-05-05 12:00:00', status: 'refunded');
        $this->sale('NEXT', '2026-05-06 00:00:00');

        $csv = $this->actingAs($this->owner)
            ->get('/reports/export?period=custom&from=2026-05-05&to=2026-05-05')
            ->assertDownload('penjualan-20260505-20260505.csv')->streamedContent();
        $lines = explode("\n", trim($csv));
        $this->assertCount(3, $lines);
        $this->assertSame([
            '05/05/2026 10:00', 'OK', "' =SUM(5,10)", 'Tunai', 'Selesai', '45000', '4000',
            '41000', '0', '0', '41000', '15000', '26000', '',
        ], str_getcsv($lines[1], ',', '"', ''));
        $this->assertSame([
            '05/05/2026 12:00', 'REFUND', "' =SUM(5,10)", 'Tunai', 'Dana kembali', '15000', '0',
            '15000', '15000', '0', '0', '0', '0', '06/05/2026 15:31',
        ], str_getcsv($lines[2], ',', '"', ''));
    }

    public function test_cashiers_and_platform_admins_cannot_access_merchant_reports(): void
    {
        foreach (['cashier', 'superadmin'] as $role) {
            $this->actingAs(User::factory()->create([
                'role' => $role, 'merchant_id' => $role === 'cashier' ? $this->owner->merchant_id : null,
            ]));
            foreach (['/dashboard', '/reports', '/reports/export'] as $url) {
                $this->get($url)->assertForbidden();
            }
        }
    }
}
