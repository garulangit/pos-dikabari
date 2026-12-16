<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platforms', function (Blueprint $t) {
            $t->id();
            $t->integer('monthly_price')->default(35000);
            $t->integer('trial_days')->default(14);
            $t->timestamps();
        });
        DB::table('platforms')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('merchants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('address')->nullable();
            $t->string('phone')->nullable();
            $t->string('logo')->nullable();
            $t->text('receipt_footer')->nullable();
            $t->integer('paper_width')->default(58);
            $t->boolean('prevent_negative')->default(true);
            foreach (['trial_ends_at', 'subscription_ends_at', 'suspended_at'] as $field) {
                $t->dateTime($field)->nullable()->index();
            }
            $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->nullable()->constrained();
            $t->enum('role', ['owner', 'cashier', 'superadmin']);
            $t->string('name');
            $t->string('email')->unique();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->boolean('active')->default(true);
            $t->integer('session_version')->default(1);
            $t->rememberToken();
            $t->timestamps();
            $t->unique(['merchant_id', 'id']);
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->nullable()->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action');
            $t->json('details')->nullable();
            $t->timestamps();
            $t->index(['merchant_id', 'created_at']);
            $t->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'password_reset_tokens', 'users', 'merchants', 'platforms'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
