<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $t) {
            $t->string('repair_reference')->nullable();
            $t->bigInteger('deposit')->default(0);
            $t->enum('deposit_method', ['cash', 'qris'])->nullable();
        });

        Schema::create('repair_deposits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained();
            foreach (['ticket_id' => 'repair_tickets', 'user_id' => 'users', 'shift_id' => 'shifts',
                'sale_id' => 'sales', 'refunded_by' => 'users', 'refund_shift_id' => 'shifts'] as $column => $table) {
                $t->foreignId($column)->nullable(in_array($column, ['sale_id', 'refunded_by', 'refund_shift_id'], true));
                $t->foreign(['merchant_id', $column])->references(['merchant_id', 'id'])->on($table);
            }
            $t->uuid('idempotency_key');
            $t->unique(['merchant_id', 'idempotency_key']);
            $t->unique(['merchant_id', 'sale_id']);
            $t->index(['merchant_id', 'ticket_id']);
            $t->index(['merchant_id', 'shift_id']);
            $t->index(['merchant_id', 'refund_shift_id']);
            $t->bigInteger('amount');
            $t->enum('payment_method', ['cash', 'qris']);
            $t->timestamp('refunded_at')->nullable();
            $t->string('reason')->nullable();
            $t->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX repair_deposits_unreturned ON repair_deposits(merchant_id, ticket_id) WHERE refunded_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_deposits');
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn(['repair_reference', 'deposit', 'deposit_method']));
    }
};
