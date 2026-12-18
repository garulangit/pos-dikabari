<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function tenant(Blueprint $table): void
    {
        $table->id();
        $table->foreignId('merchant_id')->constrained();
        $table->unique(['merchant_id', 'id']);
        $table->timestamps();
    }

    private function reference(Blueprint $table, string $column, string $target, bool $nullable = false): void
    {
        $table->foreignId($column)->nullable($nullable);
        $table->foreign(['merchant_id', $column])->references(['merchant_id', 'id'])->on($target);
    }

    public function up(): void
    {
        Schema::create('repair_customers', function (Blueprint $table) {
            $this->tenant($table);
            $table->string('name');
            $table->string('phone');
            $table->text('address')->nullable();
            $table->unique(['merchant_id', 'phone']);
        });

        Schema::create('repair_tickets', function (Blueprint $table) {
            $this->tenant($table);
            $this->reference($table, 'user_id', 'users');
            $this->reference($table, 'customer_id', 'repair_customers');
            $this->reference($table, 'technician_id', 'repair_technicians', true);
            $this->reference($table, 'sale_id', 'sales', true);
            $table->unique(['merchant_id', 'sale_id']);
            $table->uuid('intake_key');
            $table->string('intake_hash', 64)->nullable();
            $table->unique(['merchant_id', 'intake_key']);
            $table->string('number');
            $table->unique(['merchant_id', 'number']);
            $table->string('token', 48)->unique();
            $table->string('device');
            $table->text('complaint');
            foreach (['brand', 'model', 'serial', 'photo'] as $field) {
                $table->string($field)->nullable();
            }
            foreach (['accessories', 'condition', 'internal_note', 'public_note', 'diagnosis'] as $field) {
                $table->text($field)->nullable();
            }
            $table->json('extra')->nullable();
            $table->boolean('priority')->default(false);
            $table->date('expected_date')->nullable();
            $table->unsignedSmallInteger('warranty_days')->default(0);
            $table->date('warranty_until')->nullable();
            $table->string('status')->default('received');
            $table->unsignedInteger('quote_version')->default(0);
            $table->json('lines')->nullable();
            $table->bigInteger('total')->default(0);
            $table->bigInteger('deposit')->default(0);
            $table->enum('decision', ['pending', 'approved', 'rejected'])->nullable();
            $table->string('approval_token', 48)->nullable()->unique();
            $table->dateTime('approval_expires_at')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            foreach (['status', 'customer_id', 'technician_id', 'expected_date'] as $field) {
                $table->index(['merchant_id', $field]);
            }
        });

        Schema::create('repair_events', function (Blueprint $table) {
            $this->tenant($table);
            $this->reference($table, 'ticket_id', 'repair_tickets');
            $table->string('status');
            $table->text('message')->nullable();
            $table->index(['merchant_id', 'ticket_id']);
        });
        Schema::create('repair_quote_history', function (Blueprint $table) {
            $this->tenant($table);
            $this->reference($table, 'ticket_id', 'repair_tickets');
            $table->integer('version');
            $table->json('snapshot');
            $table->unique(['merchant_id', 'ticket_id', 'version']);
        });
    }

    public function down(): void
    {
        foreach (['repair_quote_history', 'repair_events', 'repair_tickets', 'repair_customers'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
