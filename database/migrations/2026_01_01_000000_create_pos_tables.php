<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function tenant(Blueprint $t): void
    {
        $t->id();
        $t->foreignId('merchant_id')->constrained();
        $t->unique(['merchant_id', 'id']);
        $t->timestamps();
    }

    // The database also rejects cross-merchant references when writing via SQL.
    private function reference(Blueprint $t, string $column, string $table, bool $optional = false): void
    {
        $t->foreignId($column)->nullable($optional);
        $t->foreign(['merchant_id', $column])->references(['merchant_id', 'id'])->on($table);
    }

    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $this->tenant($t);
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->string('category');
            $t->bigInteger('price');
            $t->bigInteger('cost');
            foreach (['sku', 'barcode'] as $field) {
                $t->string($field)->nullable();
                $t->unique(['merchant_id', $field]);
            }
            $t->json('variants')->nullable();
            $t->json('modifiers')->nullable();
            $t->integer('stock')->default(0);
            $t->integer('low_stock_threshold')->default(5);
            $t->boolean('track_stock')->default(false);
            $t->boolean('available')->default(true);
            $t->boolean('active')->default(true);
            $t->dateTime('archived_at')->nullable();
            $t->index(['merchant_id', 'archived_at', 'category']);
        });
        Schema::create('shifts', function (Blueprint $t) {
            $this->tenant($t);
            $this->reference($t, 'user_id', 'users');
            $t->dateTime('opened_at');
            $t->dateTime('closed_at')->nullable();
            $t->bigInteger('opening_cash');
            $t->bigInteger('expected_cash')->nullable();
            $t->bigInteger('actual_cash')->nullable();
            $t->bigInteger('discrepancy')->nullable();
            $t->index(['merchant_id', 'user_id', 'opened_at']);
        });
        DB::statement('CREATE UNIQUE INDEX shifts_one_open ON shifts(merchant_id,user_id) WHERE closed_at IS NULL');
        Schema::create('sales', function (Blueprint $t) {
            $this->tenant($t);
            $this->reference($t, 'user_id', 'users');
            $this->reference($t, 'shift_id', 'shifts');
            $t->string('number')->unique();
            $t->string('idempotency_key');
            $t->unique(['merchant_id', 'idempotency_key']);
            $t->string('request_hash');
            $t->string('cashier_name');
            $t->enum('order_type', ['dine_in', 'takeaway']);
            foreach (['subtotal', 'discount', 'total', 'paid', 'change'] as $field) {
                $t->bigInteger($field);
            }
            $t->enum('payment_method', ['cash', 'qris']);
            $t->enum('status', ['completed', 'refunded', 'cancelled'])->default('completed');
            $this->reference($t, 'refund_shift_id', 'shifts', true);
            $this->reference($t, 'refunded_by', 'users', true);
            $t->dateTime('refunded_at')->nullable();
            $t->text('refund_reason')->nullable();
            $t->index(['merchant_id', 'created_at']);
            $t->index(['merchant_id', 'user_id', 'created_at']);
            $t->index(['merchant_id', 'shift_id']);
            $t->index(['merchant_id', 'refund_shift_id']);
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $this->tenant($t);
            $this->reference($t, 'sale_id', 'sales');
            $this->reference($t, 'product_id', 'products');
            $t->string('name');
            $t->bigInteger('price');
            $t->bigInteger('cost');
            $t->integer('quantity');
            $t->json('options')->nullable();
            $t->text('note')->nullable();
            $t->boolean('track_stock')->default(false);
            $t->index(['sale_id', 'product_id']);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $this->tenant($t);
            $this->reference($t, 'user_id', 'users');
            $this->reference($t, 'product_id', 'products');
            $this->reference($t, 'sale_id', 'sales', true);
            $t->string('type');
            $t->integer('quantity');
            $t->integer('balance');
            $t->text('note')->nullable();
            $t->index(['merchant_id', 'product_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['stock_movements', 'sale_items', 'sales', 'shifts', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
