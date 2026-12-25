<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'name' => 'Es Kelapa', 'category' => 'Minuman', 'price' => '12000', 'cost' => '7500',
            'active' => '1', 'available' => '1', 'track_stock' => '1', 'low_stock_threshold' => 3,
            'sku' => 'es-kelapa', 'barcode' => '000123',
            'variants' => [['name' => 'Gelas', 'price' => '0'], ['name' => 'Botol', 'price' => '2000']],
            'modifiers' => [
                ['name' => 'Es', 'multiple' => '0', 'options' => [['name' => 'Normal', 'price' => '0']]],
                ['name' => 'Gula', 'multiple' => '0', 'options' => [['name' => 'Normal', 'price' => '0']]],
                ['name' => 'Topping', 'multiple' => '1', 'options' => [['name' => 'Boba', 'price' => '3000']]],
            ],
        ];
    }

    public function test_owner_manages_products_without_overwriting_stock_or_merchant(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);
        $this->get(route('products.create'))->assertOk();
        $this->post(route('products.store'), $this->payload() + ['stock' => 8, 'merchant_id' => $other->merchant_id])
            ->assertRedirect(route('products.index'))->assertSessionHasNoErrors();
        $product = Product::sole();
        $this->assertSame($owner->merchant_id, $product->merchant_id);
        $this->assertSame('ES-KELAPA', $product->sku);
        $this->assertSame('000123', $product->barcode);
        $this->assertSame(2000, $product->variants[1]['price']);
        $this->assertTrue($product->modifiers[2]['multiple']);
        $this->assertSame(3000, $product->modifiers[2]['options'][0]['price']);
        $this->assertDatabaseHas('stock_movements', [
            'type' => 'initial', 'merchant_id' => $owner->merchant_id, 'product_id' => $product->id,
            'user_id' => $owner->id, 'quantity' => 8, 'balance' => 8,
        ]);
        $this->get(route('products.edit', $product->id))->assertOk()->assertSee('Es Kelapa');
        $this->put(route('products.update', $product->id), $this->payload() + ['stock' => 123])
            ->assertSessionHasErrors('stock');
        $this->put(route('products.update', $product->id), ['name' => 'Kelapa Jeruk', 'available' => '0'] + $this->payload())
            ->assertRedirect(route('products.index'));
        $this->assertSame(8, $product->refresh()->stock);
        $this->assertFalse($product->available);
        $this->assertSame(1, StockMovement::count());

        $this->get(route('products.index', ['q' => '0012', 'status' => 'unavailable', 'category' => 'Minuman']))
            ->assertOk()->assertSee('Kelapa Jeruk');
        $this->post(route('products.archive', $product->id))->assertRedirect(route('products.index'));
        $this->get(route('products.index'))->assertOk()->assertDontSee('Kelapa Jeruk');
        $this->get(route('products.index', ['status' => 'archived']))->assertOk()->assertSee('Kelapa Jeruk');
        $this->get(route('inventory.show', $product->id))->assertNotFound();
        $this->post(route('products.restore', $product->id))->assertRedirect(route('products.index'));
        $this->assertNull($product->refresh()->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.archived', 'user_id' => $owner->id]);
    }

    public function test_option_integrity_and_merchant_specific_unique_codes(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->payload();
        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('products.store'), $data)->assertSessionHasErrors(['sku', 'barcode']);

        $this->actingAs(User::factory()->create());
        $bad = $data;
        $bad['variants'][0]['price'] = '-1000';
        $bad['modifiers'][0]['options'][0]['price'] = '123.45';
        $this->post(route('products.store'), $bad)->assertSessionHasErrors([
            'variants.0.price', 'modifiers.0.options.0.price',
        ]);
        $bad = $data;
        $bad['modifiers'][0]['options'][] = ['name' => 'normal', 'price' => '2000'];
        $this->post(route('products.store'), $bad)->assertSessionHasErrors('modifiers');
        $this->post(route('products.store'), $data)->assertRedirect(route('products.index'));
        $this->assertSame(2, Product::count());
    }

    public function test_members_of_another_merchant_cannot_read_or_modify_catalog_and_cashiers_cannot_manage_it(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create([
            'merchant_id' => $owner->merchant_id, 'name' => 'Kue Rahasia', 'track_stock' => true,
        ]);
        $adjust = ['type' => 'restock', 'quantity' => 10, 'expected' => 0, 'note' => 'Barang datang'];
        $this->actingAs(User::factory()->create());
        $this->get(route('products.index', ['q' => 'Kue']))->assertOk()->assertDontSee('Kue Rahasia');
        $this->get(route('products.edit', $product->id))->assertNotFound();
        $this->put(route('products.update', $product->id), $this->payload())->assertNotFound();
        $this->post(route('products.archive', $product->id))->assertNotFound();
        $this->get(route('inventory.index'))->assertOk()->assertDontSee('Kue Rahasia');
        $this->get(route('inventory.show', $product->id))->assertNotFound();
        $this->post(route('inventory.adjust', $product->id), $adjust)->assertNotFound();

        $this->actingAs(User::factory()->create(['merchant_id' => $owner->merchant_id, 'role' => 'cashier']));
        $this->get(route('products.index'))->assertForbidden();
        $this->get(route('products.edit', $product->id))->assertForbidden();
        $this->post(route('products.store'), $this->payload())->assertForbidden();
        $this->get(route('inventory.index'))->assertForbidden();
        $this->post(route('inventory.adjust', $product->id), $adjust)->assertForbidden();
        $this->assertSame(0, $product->refresh()->stock);
        $this->assertNull($product->archived_at);
    }

    public function test_images_are_validated_reencoded_and_only_accessible_to_their_merchant(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $fake = UploadedFile::fake()->createWithContent('foto.jpg', '<script>alert(1)</script>');
        $this->post(route('products.store'), $this->payload() + ['image' => $fake])->assertSessionHasErrors('image');
        $file = UploadedFile::fake()->image('foto.png', 1200, 300);
        $this->post(route('products.store'), $this->payload() + ['image' => $file])->assertRedirect(route('products.index'));
        $product = Product::sole();
        $path = $product->image;
        $this->assertStringStartsWith('products/'.$owner->merchant_id.'/', $path);
        $this->assertNotEmpty(Storage::disk('local')->get($path));
        $this->assertSame(800, getimagesizefromstring(Storage::disk('local')->get($path))[0]);
        $url = route('products.image', $product->id);
        $this->actingAs(User::factory()->create(['merchant_id' => $owner->merchant_id, 'role' => 'cashier']))
            ->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $thumb = $this->get($url.'?thumbnail=1')->assertOk()->streamedContent();
        $this->assertSame([320, 80], array_slice(getimagesizefromstring($thumb), 0, 2));
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->get($url.'?thumbnail=1')->assertNotFound();
        $this->actingAs($owner)->put(route('products.update', $product->id), $this->payload() + ['remove_image' => 1])
            ->assertRedirect(route('products.index'));
        Storage::disk('local')->assertMissing([$path, 'thumbnails/'.$path]);
        $this->get($url)->assertNotFound();
    }

    public function test_stock_reconciliation_detects_stale_counts_and_preserves_audit_trail(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create([
            'merchant_id' => $owner->merchant_id, 'stock' => 2, 'track_stock' => true, 'name' => 'Roti Tawar',
        ]);
        $disabled = Product::factory()->create(['merchant_id' => $owner->merchant_id, 'track_stock' => false]);
        $this->actingAs($owner);
        $this->get(route('inventory.index', ['low' => 1]))->assertOk()->assertSee('Roti Tawar');
        $this->get(route('inventory.show', $product->id))->assertOk()->assertSee('Roti Tawar');
        $restock = ['type' => 'restock', 'quantity' => 10, 'expected' => 2, 'note' => 'Barang datang'];
        $this->post(route('inventory.adjust', $disabled->id), $restock)->assertNotFound();
        $url = route('inventory.adjust', $product->id);
        $this->post($url, $restock)->assertRedirect(route('inventory.show', $product->id));
        $this->post($url, $restock)->assertSessionHasErrors('expected');
        $this->assertSame(12, $product->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['type' => 'restock', 'quantity' => 10, 'balance' => 12]);
        $this->post($url, ['quantity' => -10, 'expected' => 12] + $restock)->assertSessionHasErrors('quantity');
        $this->post($url, ['type' => 'adjustment', 'quantity' => 4, 'expected' => 12, 'note' => 'Hitung ulang'])
            ->assertRedirect(route('inventory.show', $product->id));
        $this->assertSame(4, $product->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment', 'quantity' => -8, 'balance' => 4]);
        $this->assertSame(2, StockMovement::count());
        $this->get(route('inventory.index'))->assertOk()->assertSee('Hitung ulang')->assertSee('Barang datang');
        $this->actingAs(User::factory()->create())->get(route('inventory.index'))->assertOk()->assertDontSee('Barang datang');
    }
}
