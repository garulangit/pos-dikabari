<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RepairDeposit;
use App\Models\RepairTicket;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\CreatesRepairs;
use Tests\TestCase;

class RepairPaymentsTest extends TestCase
{
    use CreatesRepairs, RefreshDatabase;

    private User $owner;

    private User $cashier;

    private Sales $sales;

    private Shift $shift;

    private RepairTicket $ticket;

    private Product $part;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $shop = $this->owner->merchant;
        $this->cashier = User::factory()->create(['merchant_id' => $shop->id, 'role' => 'cashier']);
        $this->ticket = $this->repairTicket($shop, $this->cashier);
        $this->url = '/servis/'.$this->ticket->id;
        $this->actingAs($this->cashier);
        $this->sales = app(Sales::class);
        $this->shift = $this->sales->open($this->cashier, 50000);
        $this->part = Product::factory()->create([
            'merchant_id' => $shop->id, 'name' => 'Modul daya', 'kind' => 'part',
            'price' => 250000, 'cost' => 150073, 'track_stock' => true, 'stock' => 1,
        ])->refresh();
    }

    public function test_reserved_part_cannot_be_sold_at_pos_until_released(): void
    {
        $this->approve();
        $order = ['idempotency_key' => (string) Str::uuid(), 'shift_id' => $this->shift->id, 'order_type' => 'takeaway', 'payment_method' => 'cash', 'paid' => 250000, 'discount' => 0, 'items' => [['product_id' => $this->part->id, 'catalog_key' => Sales::catalogKey($this->part), 'quantity' => 1, 'modifiers' => []]]];
        $this->postJson('/sales', $order)->assertUnprocessable();
        $this->assertSame(1, $this->part->refresh()->stock);
        $this->ticket->update(['status' => 'cancelled']);
        $this->postJson('/sales', $order)->assertOk();
        $this->assertSame(0, $this->part->refresh()->stock);
    }

    private function approve(): void
    {
        $labor = Product::factory()->create([
            'merchant_id' => $this->owner->merchant_id, 'name' => 'Jasa perbaikan', 'kind' => 'service',
            'price' => 200000, 'flexible_price' => true, 'cost' => 0,
        ])->refresh();
        $lines = [];
        foreach ([$labor, $this->part] as $product) {
            $lines[] = [
                'product_id' => $product->id, 'name' => $product->name, 'kind' => $product->kind, 'catalog_key' => Sales::catalogKey($product),
                'quantity' => 1, 'price' => $product === $labor ? 100000 : $product->price,
            ];
        }
        $this->ticket->update([
            'lines' => $lines, 'total' => 350000, 'quote_version' => 1, 'decision' => 'approved',
            'decided_at' => now(), 'status' => 'ready',
        ]);
    }

    private function payment(array $fields = []): array
    {
        return $fields + [
            'shift_id' => $this->shift->id, 'idempotency_key' => (string) Str::uuid(),
            'quote_version' => $this->ticket->quote_version, 'payment_method' => 'cash',
        ];
    }

    public function test_split_checkout_replays_safely_and_full_reversal_hits_only_the_current_drawer(): void
    {
        $dp = $this->payment(['amount' => 100000]);
        $this->post($this->url.'/uang-muka', $dp)->assertRedirect($this->url);
        $this->post($this->url.'/uang-muka', $dp)->assertRedirect($this->url);
        $this->postJson($this->url.'/uang-muka', ['amount' => 300000] + $dp)->assertUnprocessable();
        $this->postJson($this->url.'/uang-muka', $this->payment(['amount' => 100000]))->assertUnprocessable();
        $this->assertDatabaseCount('sales', 0);
        $deposit = RepairDeposit::sole();
        $this->assertSame(100000, $this->ticket->refresh()->deposit);
        $this->assertSame(150000, $this->sales->drawer($this->shift)['expected']);
        $this->get('/shifts/'.$this->shift->id)->assertOk()->assertSee($this->ticket->number);
        $this->sales->close($this->cashier, $this->shift->id, 150000, 150000);
        $old = $this->shift;
        $this->shift = $this->sales->open($this->cashier, 0);
        $this->approve();
        $pay = $this->payment(['payment_method' => 'qris', 'deposit_id' => $deposit->id]);
        $this->postJson($this->url.'/bayar', $pay)->assertUnprocessable();
        $pay['qris_confirmed'] = true;
        $this->post($this->url.'/bayar', $pay)->assertRedirect();
        $sale = Sale::sole();
        $this->post($this->url.'/bayar', $pay)->assertRedirect('/sales/'.$sale->id);
        $this->postJson($this->url.'/bayar', ['idempotency_key' => (string) Str::uuid()] + $pay)->assertUnprocessable();
        $this->assertSame($sale->id, $this->ticket->refresh()->sale_id);
        $this->assertSame(350000, $sale->total);
        $this->assertSame(250000, $sale->paid);
        $this->assertSame(0, $this->part->refresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(0, $this->sales->drawer($this->shift)['expected']);
        $this->assertSame(150000, $this->sales->drawer($old)['expected']);
        $this->get('/sales/'.$sale->id)->assertOk()->assertSee('Kembali ke tiket')->assertSee($this->ticket->number)
            ->assertSee('Tunai + QRIS')->assertSee('Rp250.000')->assertDontSee('Rp150.073');
        $this->get('/sales?method=cash')->assertSee($sale->number);
        $this->get('/sales?method=qris')->assertSee($sale->number);
        $report = $this->actingAs($this->owner)->get('/reports')->assertOk();
        $this->assertSame(350000, $report->viewData('totals')->revenue);
        $this->assertSame(199927, $report->viewData('totals')->profit);
        $this->assertSame(100000, $report->viewData('payments')['cash']->revenue);
        $this->assertSame(250000, $report->viewData('payments')['qris']->revenue);

        $this->ticket->update(['status' => 'completed', 'warranty_until' => today()->addMonth(), 'completed_at' => now()]);
        $ownerShift = $this->sales->open($this->owner, 200000);
        $refund = ['shift_id' => $ownerShift->id, 'confirmed' => true, 'reason' => 'Retur perangkat'];
        $this->postJson($this->url.'/kembalikan', ['deposit_id' => $deposit->id] + $refund)->assertUnprocessable();
        foreach ([1, 2] as $retry) {
            $this->post('/sales/'.$sale->id.'/reverse', ['status' => 'refunded'] + $refund)->assertRedirect();
        }
        $this->assertSame('cancelled', $this->ticket->refresh()->status);
        $this->assertNull($this->ticket->warranty_until);
        $this->assertSame(0, $this->ticket->deposit);
        $this->assertSame(1, $this->part->refresh()->stock);
        $this->assertSame(100000, $this->sales->drawer($ownerShift)['expected']);
        $this->assertSame(150000, $this->sales->drawer($old)['expected']);
        $this->assertSame(0, $this->get('/reports')->viewData('totals')->revenue);
    }

    public function test_qris_deposit_requires_confirmation_and_only_owner_can_refund_before_cancellation(): void
    {
        $dp = $this->payment(['payment_method' => 'qris', 'amount' => 100000]);
        $this->postJson($this->url.'/uang-muka', $dp)->assertUnprocessable();
        $this->post($this->url.'/uang-muka', ['qris_confirmed' => true] + $dp)->assertRedirect();
        $this->assertSame(50000, $this->sales->drawer($this->shift)['expected']);
        $deposit = RepairDeposit::sole();
        $this->ticket->update(['decision' => 'rejected', 'status' => 'rejected']);
        $refund = ['confirmed' => true, 'deposit_id' => $deposit->id, 'reason' => 'Biaya ditolak', 'shift_id' => $this->shift->id];
        $this->postJson($this->url.'/kembalikan', $refund)->assertForbidden();
        $this->actingAs($this->owner)->postJson($this->url.'/kembalikan', $refund)->assertUnprocessable();
        $ownerShift = $this->sales->open($this->owner, 200000);
        $refund['shift_id'] = $ownerShift->id;
        $this->postJson($this->url.'/kembalikan', ['confirmed' => false] + $refund)->assertUnprocessable();
        $this->post($this->url.'/kembalikan', $refund)->assertRedirect();
        $this->post($this->url.'/kembalikan', $refund)->assertRedirect();
        $this->assertSame(0, $this->ticket->refresh()->deposit);
        $this->assertSame(200000, $this->sales->drawer($ownerShift)['expected']);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_only_approved_ready_tickets_can_settle_and_stock_failure_rolls_back_everything(): void
    {
        $this->approve();
        $pay = $this->payment(['paid' => 400000, 'deposit_id' => 0]);
        $this->ticket->update(['decision' => 'pending']);
        $this->postJson($this->url.'/bayar', $pay)->assertUnprocessable();
        $this->ticket->update(['decision' => 'approved', 'status' => 'repairing']);
        $this->postJson($this->url.'/bayar', $pay)->assertUnprocessable();
        $this->ticket->update(['status' => 'ready']);
        $this->postJson($this->url.'/bayar', ['quote_version' => 0] + $pay)->assertUnprocessable();
        $this->postJson($this->url.'/bayar', ['paid' => 349999] + $pay)->assertUnprocessable();
        $this->part->update(['stock' => 0]);
        $this->postJson($this->url.'/bayar', $pay)->assertUnprocessable();
        $this->assertNull($this->ticket->refresh()->sale_id);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->part->update(['stock' => 1]);
        $this->post($this->url.'/bayar', ['total' => 1, 'discount' => 140000] + $pay)->assertRedirect();
        $this->assertSame(50000, Sale::sole()->change);
        $this->assertSame(400000, $this->sales->drawer($this->shift)['expected']);
    }

    public function test_full_prepayment_and_stale_balance_guard(): void
    {
        $this->approve();
        $this->postJson($this->url.'/uang-muka', $this->payment(['amount' => 350001]))->assertUnprocessable();
        $this->post($this->url.'/uang-muka', $this->payment(['amount' => 350000]))->assertRedirect();
        $this->postJson($this->url.'/bayar', $this->payment(['paid' => 350000, 'deposit_id' => 0]))->assertUnprocessable();
        $this->post($this->url.'/bayar', $this->payment(['deposit_id' => RepairDeposit::sole()->id]))->assertRedirect();
        $this->assertSame(0, Sale::sole()->paid);
        $this->assertSame(400000, $this->sales->drawer($this->shift)['expected']);
    }

    public function test_stale_part_details_cannot_change_the_inventory_or_price_of_an_approved_repair(): void
    {
        $this->approve();
        $pay = $this->payment(['paid' => 350000, 'deposit_id' => 0]);
        $this->part->update(['price' => 275000]);
        $this->postJson($this->url.'/bayar', $pay)->assertUnprocessable();
        $this->part->update(['price' => 250000, 'track_stock' => false]);
        $this->postJson($this->url.'/bayar', $pay)->assertUnprocessable();
        $this->assertNull($this->ticket->refresh()->sale_id);
        $this->assertSame(50000, $this->sales->drawer($this->shift)['expected']);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_qris_deposit_then_cash_payment_in_a_later_shift_is_counted_once_at_settlement(): void
    {
        $this->freezeTime();
        $dp = $this->payment(['payment_method' => 'qris', 'qris_confirmed' => true, 'amount' => 100000]);
        $this->post($this->url.'/uang-muka', $dp)->assertSessionHasNoErrors();
        $this->sales->close($this->cashier, $this->shift->id, 50000, 50000);
        $old = $this->shift;
        $this->travel(1)->day();
        $this->shift = $this->sales->open($this->cashier, 10000);
        $this->approve();
        $pay = $this->payment(['deposit_id' => RepairDeposit::sole()->id, 'paid' => 300000]);
        $this->post($this->url.'/bayar', $pay)->assertSessionHasNoErrors();
        $sale = Sale::sole();
        $this->assertSame(250000, $sale->cashAmount());
        $this->assertSame(50000, $sale->change);
        $this->assertSame(260000, $this->sales->drawer($this->shift)['expected']);
        $this->assertSame(50000, $this->sales->drawer($old)['expected']);
        $this->actingAs($this->owner)->get('/dashboard')->assertOk()->assertSee('Tunai + QRIS');
        $day = today()->subDay()->toDateString();
        $this->assertSame(0, $this->get("/reports?period=custom&from=$day&to=$day")->viewData('totals')->revenue);
        $report = $this->get('/reports?period=day')->assertOk();
        $this->assertSame(1, $report->viewData('totals')->transactions);
        $this->assertSame(350000, $report->viewData('totals')->revenue);
        $this->assertSame(250000, $report->viewData('payments')['cash']->revenue);
        $this->assertSame(100000, $report->viewData('payments')['qris']->revenue);
        $this->assertStringContainsString('Tunai + QRIS', $this->get('/reports/export?period=day')->streamedContent());
    }

    public function test_other_store_cannot_write_to_the_ticket_even_with_a_valid_shift(): void
    {
        $this->approve();
        $other = User::factory()->create();
        $this->repairTicket($other->merchant, $other);
        $this->actingAs($other);
        $this->shift = $this->sales->open($other, 0);
        $this->postJson($this->url.'/uang-muka', $this->payment(['amount' => 100000]))->assertNotFound();
        $this->postJson($this->url.'/bayar', $this->payment(['deposit_id' => 0, 'paid' => 350000]))->assertNotFound();
        $this->postJson($this->url.'/kembalikan', [
            'deposit_id' => 1, 'shift_id' => $this->shift->id, 'confirmed' => true, 'reason' => 'Salah toko',
        ])->assertNotFound();
        $this->assertDatabaseCount('repair_deposits', 0);
        $this->assertDatabaseCount('sales', 0);
    }
}
