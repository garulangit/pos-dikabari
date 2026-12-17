<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function item(string $kind): array
    {
        return [
            'kind' => $kind, 'name' => Product::KINDS[$kind].' TV', 'category' => 'Elektronik',
            'price' => 55000, 'cost' => 13257, 'active' => true, 'available' => true,
            'track_stock' => $kind !== 'service',
        ];
    }

    public function test_catalog_separates_non_stock_services_and_tracked_parts(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->get('/products/create')->assertOk()->assertSee('Suku cadang')->assertSee('Jasa');
        $this->post('/products', ['track_stock' => true] + $this->item('service'))->assertSessionHasErrors('track_stock');
        $this->post('/products', ['stock' => 1] + $this->item('service'))->assertSessionHasErrors('track_stock');
        $this->post('/products', ['flexible_price' => true] + $this->item('part'))->assertSessionHasErrors('flexible_price');
        $this->post('/products', ['kind' => 'other'] + $this->item('product'))->assertSessionHasErrors('kind');
        $this->post('/products', ['flexible_price' => true] + $this->item('service'))->assertSessionHasNoErrors();
        $this->post('/products', ['stock' => 2] + $this->item('part'))->assertSessionHasNoErrors();
        $service = Product::where('kind', 'service')->sole();
        $part = Product::where('kind', 'part')->sole();
        $this->assertTrue($service->flexible_price);
        $this->assertFalse($service->track_stock);
        $this->assertSame(0, $service->stock);
        $this->get('/products?kind=service')->assertOk()->assertSee('Jasa TV')->assertDontSee('Suku cadang TV');
        $this->get('/inventory')->assertOk()->assertSee('Suku cadang TV')->assertDontSee('Jasa TV');
        $this->get('/inventory/'.$service->id)->assertNotFound();
        $this->put('/products/'.$part->id, $this->item('service'))->assertSessionHasErrors('kind');
        $this->assertSame('part', $part->refresh()->kind);
        $this->assertSame(2, $part->stock);
    }

    private function order(User $cashier, Product ...$products): array
    {
        $this->actingAs($cashier);
        $shift = app(Sales::class)->open($cashier, 0);

        return [
            'idempotency_key' => (string) Str::uuid(), 'shift_id' => $shift->id,
            'order_type' => 'takeaway', 'payment_method' => 'cash', 'discount' => 0, 'paid' => 200000,
            'items' => array_map(fn (Product $item) => [
                'product_id' => $item->id, 'catalog_key' => Sales::catalogKey($item),
                'quantity' => 1, 'modifiers' => [],
            ], $products),
        ];
    }

    public function test_checkout_sells_service_with_negotiated_price_and_part_without_ticket(): void
    {
        $owner = User::factory()->create();
        $shop = ['merchant_id' => $owner->merchant_id];
        $cashier = User::factory()->create(['role' => 'cashier'] + $shop);
        $service = Product::factory()->create($shop + [
            'flexible_price' => true, 'variants' => [['name' => 'Ekspres', 'price' => 5000]],
        ] + $this->item('service'));
        $part = Product::factory()->create($shop + ['stock' => 2] + $this->item('part'));
        $order = $this->order($cashier, $service, $part);
        $this->get('/pos')->assertOk()->assertSee('Suku cadang TV')->assertSee('Jasa TV')->assertDontSee('13257');
        $order['items'][0] += ['service_price' => 75000, 'variant' => 0];
        $this->postJson('/sales', $order)->assertOk();
        $this->postJson('/sales', $order)->assertOk();
        $sale = Sale::sole();
        $this->assertSame(135000, $sale->total);
        $this->assertDatabaseHas('sale_items', ['product_id' => $service->id, 'kind' => 'service', 'price' => 80000, 'track_stock' => false]);
        $this->assertDatabaseHas('sale_items', ['product_id' => $part->id, 'kind' => 'part', 'price' => 55000, 'track_stock' => true]);
        $this->assertSame(1, $part->refresh()->stock);
        $this->assertSame(0, $service->movements()->count());
        $this->assertSame(55000, $service->refresh()->price);
        $this->get('/sales/'.$sale->id)->assertOk()->assertSee('Transaksi langsung')->assertSee('Rp80.000');
    }

    public function test_price_override_requires_valid_amount_and_current_authorization(): void
    {
        $owner = User::factory()->create();
        $service = Product::factory()->create(['merchant_id' => $owner->merchant_id, 'flexible_price' => true] + $this->item('service'));
        $order = $this->order($owner, $service);
        foreach ([0, -1, 1000000000, 1.5, true] as $price) {
            $order['items'][0]['service_price'] = $price;
            $this->postJson('/sales', $order)->assertUnprocessable();
        }
        $order['items'][0]['service_price'] = 25000;
        $service->update(['flexible_price' => false]);
        $this->postJson('/sales', $order)->assertUnprocessable();
        foreach (array_keys(Product::KINDS) as $kind) {
            $service->update(['kind' => $kind]);
            $order['items'][0]['catalog_key'] = Sales::catalogKey($service);
            $this->postJson('/sales', $order)->assertUnprocessable();
        }
        $this->assertDatabaseCount('sales', 0);
    }
}
