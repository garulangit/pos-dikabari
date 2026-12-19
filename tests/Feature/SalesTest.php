<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $cashier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->cashier = User::factory()->create([
            'merchant_id' => $this->owner->merchant_id, 'name' => 'Sinta', 'role' => 'cashier',
        ]);
        $this->product = Product::factory()->create([
            'merchant_id' => $this->owner->merchant_id, 'name' => 'Kopi Susu', 'stock' => 4,
            'track_stock' => true, 'price' => 15000, 'cost' => 5117,
        ]);
        $this->actingAs($this->cashier);
    }

    private function open(User $user): Shift
    {
        $this->actingAs($user)->post('/shifts', ['opening_cash' => 100000])->assertRedirect('/pos');

        return Shift::where('user_id', $user->id)->whereNull('closed_at')->sole();
    }

    private function order(Shift $shift): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(), 'shift_id' => $shift->id,
            'order_type' => 'takeaway', 'payment_method' => 'cash', 'discount' => 1000, 'paid' => 50000,
            'items' => [[
                'product_id' => $this->product->id, 'catalog_key' => Sales::catalogKey($this->product),
                'quantity' => 2, 'modifiers' => [], 'note' => 'Tanpa sedotan',
            ]],
        ];
    }

    public function test_cashier_limit_and_status_are_scoped(): void
    {
        $order = $this->order($this->open($this->cashier));
        $this->postJson('/sales', ['discount' => 4000] + $order)->assertUnprocessable();
        $this->postJson('/sales', $order)->assertOk();
        $url = '/sales/status/'.$order['idempotency_key'];
        $this->getJson($url)->assertJsonPath('receipt', '/sales/'.Sale::sole()->id);
        $this->actingAs(User::factory()->create())->getJson($url)->assertJsonPath('receipt', null);
    }

    public function test_terminal_suggestions_only_use_current_users_completed_sales_and_available_items(): void
    {
        $shift = $this->open($this->cashier);
        $config = fn () => $this->get('/pos')->assertOk()->viewData('config');
        $first = $config();
        $this->assertSame([], $first['frequent']);
        $this->postJson('/sales', $this->order($shift))->assertOk();
        $this->assertSame([$this->product->id], $config()['frequent']);
        $this->assertSame($first['draftScope'], $config()['draftScope']);
        $this->open($this->owner);
        $this->assertNotSame($first['draftScope'], $config()['draftScope']);
        $this->assertSame([], $config()['frequent']);
        $this->actingAs($this->cashier);
        $this->product->update(['available' => false]);
        $this->assertSame([], $config()['frequent']);
    }

    private function reversal(Shift $shift): array
    {
        return ['status' => 'refunded', 'reason' => 'Pesanan tertukar', 'shift_id' => $shift->id, 'confirmed' => true];
    }

    public function test_cashier_sells_custom_items_with_server_prices_and_reprints_historical_receipt(): void
    {
        $this->cashier->merchant->update(['paper_width' => 80, 'receipt_footer' => 'Terima kasih, tetangga!']);
        $this->product->update([
            'variants' => [['name' => 'Besar', 'price' => 3000]],
            'modifiers' => [
                ['name' => 'Gula', 'multiple' => false, 'options' => [['name' => 'Sedikit', 'price' => 0]]],
                ['name' => 'Topping', 'multiple' => true, 'options' => [['name' => 'Boba', 'price' => 2000], ['name' => 'Jeli', 'price' => 1500]]],
            ],
        ]);
        $shift = $this->open($this->cashier);
        $this->get('/pos')->assertOk()->assertSee('Kopi Susu')->assertDontSee('5117');
        $order = $this->order($shift);
        $order['items'][0]['variant'] = 0;
        $order['items'][0]['modifiers'] = [['group' => 0, 'option' => 0], ['group' => 1, 'option' => 1], ['group' => 1, 'option' => 0]];
        $order['items'][0]['note'] = '<b>Gelas kertas</b>';
        $order['total'] = 1; // An injected client total must be ignored.
        $result = $this->postJson('/sales', $order)->assertOk();
        $sale = Sale::sole();
        $result->assertExactJson(['receipt' => route('sales.show', $sale->id)]);
        $this->assertDatabaseHas('sales', [
            'cashier_name' => 'Sinta', 'user_id' => $this->cashier->id, 'merchant_id' => $this->owner->merchant_id,
            'subtotal' => 43000, 'discount' => 1000, 'total' => 42000, 'paid' => 50000, 'change' => 8000, 'status' => 'completed',
        ]);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'price' => 21500, 'cost' => 5117, 'quantity' => 2, 'name' => 'Kopi Susu']);
        $this->assertDatabaseHas('stock_movements', ['sale_id' => $sale->id, 'type' => 'sale', 'quantity' => -2, 'balance' => 2]);
        $this->assertSame(2, $this->product->refresh()->stock);
        $this->product->update(['price' => 19999, 'cost' => 99, 'name' => 'Kopi Baru', 'modifiers' => []]);
        $this->cashier->update(['name' => 'Tari']);
        $this->get($result->json('receipt'))->assertOk()
            ->assertSee('Sinta')->assertSee('Kopi Susu')->assertDontSee('Kopi Baru')
            ->assertSee('Rp21.500')->assertSee('Rp42.000')->assertSee('Rp8.000')
            ->assertSee('Besar')->assertSee('Topping · Jeli')->assertSee('Gula · Sedikit')
            ->assertSee('<b>Gelas kertas</b>')->assertDontSee('<b>Gelas kertas</b>', false)
            ->assertSee('width: 80mm')->assertSee('58 mm')->assertSee('Terima kasih, tetangga!')
            ->assertSee('https://wa.me/?text=')->assertSee('Bawa pulang')->assertDontSee('Rp5.117')
            ->assertDontSee('Batalkan atau kembalikan dana');
    }

    public function test_checkout_retries_return_the_same_receipt_without_duplicate_money_or_inventory(): void
    {
        $shift = $this->open($this->cashier);
        $order = $this->order($shift);
        $receipt = $this->postJson('/sales', $order)->assertOk()->json('receipt');
        $this->postJson('/sales', $order)->assertOk()->assertJsonPath('receipt', $receipt);
        $this->postJson('/sales', ['discount' => 2000] + $order)->assertUnprocessable();
        $this->assertDatabaseCount('sales', 1)->assertDatabaseCount('sale_items', 1)->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(2, $this->product->refresh()->stock);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.completed', 'user_id' => $this->cashier->id]);
        $this->post('/shifts/'.$shift->id.'/close', ['expected_cash' => 129000, 'actual_cash' => 129000])->assertRedirect();
        $this->postJson('/sales', $order)->assertOk()->assertJsonPath('receipt', $receipt);
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_invalid_options_discounts_payments_and_stale_prices_are_rejected(): void
    {
        $this->product->update(['modifiers' => [
            ['name' => 'Es', 'multiple' => false, 'options' => [['name' => 'Sedikit', 'price' => 0], ['name' => 'Banyak', 'price' => 0]]],
        ]]);
        $order = $this->order($this->open($this->cashier));
        foreach ([['paid' => 28999], ['paid' => null], ['discount' => 30000], ['discount' => -1], ['discount' => 0.5], ['items' => []]] as $change) {
            $this->postJson('/sales', $change + $order)->assertUnprocessable();
        }
        $selection = ['group' => 0, 'option' => 0];
        foreach ([
            ['price' => 1], ['quantity' => true], ['quantity' => 0], ['variant' => 0], ['modifiers' => [$selection, $selection]],
            ['modifiers' => [$selection, ['group' => 0, 'option' => 1]]], ['modifiers' => [['group' => 1, 'option' => 0]]],
        ] as $change) {
            $this->postJson('/sales', ['items' => [$change + $order['items'][0]]] + $order)->assertUnprocessable();
        }
        $this->product->update(['price' => 10000]);
        $this->postJson('/sales', $order)->assertUnprocessable();
        $newOrder = $this->order(Shift::sole());
        $this->product->update(['available' => false]);
        $this->postJson('/sales', $newOrder)->assertUnprocessable();
        $this->assertDatabaseCount('sales', 0)->assertDatabaseCount('stock_movements', 0);
    }

    public function test_checkout_rechecks_session_version_after_waiting_for_write_lock(): void
    {
        $shift = $this->open($this->cashier);
        // The session used to pass middleware is stale after a password reset.
        User::whereKey($this->cashier->id)->increment('session_version');
        $this->postJson('/sales', $this->order($shift))->assertForbidden();
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_repeated_lines_share_stock_and_rollback_as_a_unit_if_insufficient(): void
    {
        $order = $this->order($this->open($this->cashier));
        $order['paid'] = 100000;
        $order['items'][] = ['quantity' => 3, 'note' => 'Pakai sedotan'] + $order['items'][0];
        $this->postJson('/sales', $order)->assertUnprocessable();
        $this->assertDatabaseCount('sales', 0)->assertDatabaseCount('sale_items', 0)->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(4, $this->product->refresh()->stock);
        $this->owner->merchant->update(['prevent_negative' => false]);
        $this->postJson('/sales', $order)->assertOk();
        $this->assertSame(-1, $this->product->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['quantity' => -3, 'balance' => -1]);
    }

    public function test_qris_requires_manual_confirmation_and_never_changes_cash_even_on_cancellation(): void
    {
        $shift = $this->open($this->owner);
        $order = ['payment_method' => 'qris', 'paid' => null] + $this->order($shift);
        $this->postJson('/sales', $order)->assertUnprocessable();
        $this->postJson('/sales', ['qris_confirmed' => false] + $order)->assertUnprocessable();
        $this->assertDatabaseCount('sales', 0);
        $this->postJson('/sales', ['qris_confirmed' => true] + $order)->assertOk();
        $sale = Sale::sole();
        $this->assertSame(29000, $sale->paid);
        $this->assertSame(0, $sale->change);
        $this->assertSame(100000, app(Sales::class)->drawer($shift)['expected']);
        $this->get('/sales?method=qris&date='.now()->toDateString())->assertOk()->assertSee($sale->number);
        $this->get('/sales?method=cash')->assertOk()->assertDontSee($sale->number);
        $this->get('/sales?date='.now()->subDay()->toDateString())->assertOk()->assertDontSee($sale->number);
        $this->post('/sales/'.$sale->id.'/reverse', ['status' => 'cancelled'] + $this->reversal($shift))->assertRedirect();
        $this->assertSame(4, $this->product->refresh()->stock);
        $this->get('/sales/'.$sale->id)->assertOk()->assertSee('Dibatalkan')->assertSee('QRIS');
        $this->assertSame(['received' => 0, 'returned' => 0, 'expected' => 100000], app(Sales::class)->drawer($shift));
    }

    public function test_owner_refund_restores_archived_stock_once_and_deducts_from_current_shift_only(): void
    {
        $shift = $this->open($this->cashier);
        $this->postJson('/sales', $this->order($shift))->assertOk();
        $sale = Sale::sole();
        $url = '/sales/'.$sale->id.'/reverse';
        $this->post($url, $this->reversal($shift))->assertForbidden();
        $this->post('/shifts/'.$shift->id.'/close', ['expected_cash' => 129000, 'actual_cash' => 128000])->assertRedirect();
        $this->assertSame(-1000, $shift->refresh()->discrepancy);
        $this->product->update(['archived_at' => now(), 'track_stock' => false]);
        $this->actingAs($this->owner)->postJson($url, $this->reversal($shift))->assertUnprocessable();
        $current = $this->open($this->owner);
        $reversal = $this->reversal($current);
        $this->postJson($url, ['confirmed' => false] + $reversal)->assertUnprocessable();
        $this->postJson($url, ['reason' => ''] + $reversal)->assertUnprocessable();
        $this->post($url, $reversal)->assertRedirect();
        $this->post($url, $reversal)->assertRedirect();
        $this->postJson($url, ['status' => 'cancelled'] + $reversal)->assertUnprocessable();
        $this->assertSame(4, $this->product->refresh()->stock);
        $this->assertSame(129000, $shift->refresh()->expected_cash);
        $this->assertSame(129000, app(Sales::class)->drawer($shift)['expected']);
        $this->assertSame(71000, app(Sales::class)->drawer($current)['expected']);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', ['type' => 'refund', 'balance' => 4, 'quantity' => 2, 'sale_id' => $sale->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.refunded', 'user_id' => $this->owner->id]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'refunded_by' => $this->owner->id, 'refund_shift_id' => $current->id, 'status' => 'refunded', 'refund_reason' => 'Pesanan tertukar']);
        $this->get('/shifts/'.$current->id)->assertOk()->assertSee('Rp71.000')->assertSee($sale->number);
        $this->get('/shifts/'.$shift->id)->assertOk()->assertSee('Kurang Rp1.000')->assertSee($sale->number);
        $this->get('/sales/'.$sale->id)->assertOk()->assertSee('Dana dikembalikan')->assertSee('Pesanan tertukar');
    }

    public function test_shift_open_close_and_stale_balance_guard(): void
    {
        $this->get('/shifts')->assertOk()->assertSee('Buka sif baru');
        $this->get('/pos')->assertOk()->assertSee('Buka sif');
        $this->postJson('/shifts', ['opening_cash' => -1])->assertUnprocessable();
        $shift = $this->open($this->cashier);
        $this->postJson('/shifts', ['opening_cash' => 20000])->assertUnprocessable();
        $this->assertDatabaseCount('shifts', 1);
        $url = '/shifts/'.$shift->id.'/close';
        $this->postJson('/sales', $this->order($shift))->assertOk();
        $this->get('/shifts')->assertOk()->assertSee('Rp129.000');
        $this->get('/shifts/'.$shift->id)->assertOk()->assertSee('Saldo seharusnya');
        $this->postJson($url, ['expected_cash' => 100000, 'actual_cash' => 100000])->assertUnprocessable();
        $this->assertNull($shift->refresh()->closed_at);
        $this->post($url, ['expected_cash' => 129000, 'actual_cash' => 130000])->assertRedirect();
        $this->postJson($url, ['expected_cash' => 129000, 'actual_cash' => 129000])->assertUnprocessable();
        $this->assertSame(1000, $shift->refresh()->discrepancy);
        $this->assertNotNull($shift->closed_at);
        $this->postJson('/sales', $this->order($shift))->assertUnprocessable();
        $this->assertDatabaseCount('sales', 1);
        $this->get('/shifts/'.$shift->id)->assertOk()->assertSee('Lebih Rp1.000');
    }

    public function test_shift_sale_and_inventory_access_is_scoped_to_merchant_and_cashier(): void
    {
        $shift = $this->open($this->cashier);
        $this->postJson('/sales', $this->order($shift))->assertOk();
        $sale = Sale::sole();
        $coworker = User::factory()->create(['role' => 'cashier', 'merchant_id' => $this->owner->merchant_id]);
        $otherOwner = User::factory()->create();
        foreach ([$coworker, $otherOwner] as $actor) {
            $this->actingAs($actor)->get('/shifts')->assertOk()->assertDontSee('Sinta');
            $this->get('/shifts/'.$shift->id)->assertNotFound();
            $this->postJson('/shifts/'.$shift->id.'/close', ['expected_cash' => 129000, 'actual_cash' => 129000])->assertNotFound();
            $this->get('/sales')->assertOk()->assertDontSee($sale->number);
            $this->get('/sales/'.$sale->id)->assertNotFound();
            $this->postJson('/sales', $this->order($shift))->assertUnprocessable();
        }
        $another = $this->open($otherOwner);
        $this->get('/pos')->assertOk()->assertDontSee('Kopi Susu');
        $this->postJson('/sales', $this->order($another))->assertUnprocessable();
        $this->postJson('/sales/'.$sale->id.'/reverse', $this->reversal($another))->assertNotFound();
        $this->assertDatabaseCount('sales', 1);
        $this->assertSame(2, $this->product->refresh()->stock);
        $this->assertNull($shift->refresh()->closed_at);
        $this->actingAs($this->owner)->get('/sales/'.$sale->id)->assertOk()->assertSee('Sinta');
        $this->get('/shifts/'.$shift->id)->assertOk()->assertSee('Sinta');
    }
}
