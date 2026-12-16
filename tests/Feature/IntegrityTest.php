<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Sales;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class IntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sqlite_also_rejects_cross_tenant_stock_references(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $this->assertNotSame($user->merchant_id, $product->merchant_id);
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');
        StockMovement::create([
            'merchant_id' => $user->merchant_id, 'user_id' => $user->id, 'product_id' => $product->id,
            'type' => 'restock', 'quantity' => 2, 'balance' => 2,
        ]);
    }

    public function test_seeder_fails_closed_outside_local_development(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Data contoh hanya untuk lingkungan lokal');
        (new DatabaseSeeder)->run(app(Sales::class));
    }

    public function test_sensitive_pages_have_no_store_and_frame_protection(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');
        $response->assertOk()->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
