<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            // SQLite rebuilds users for the nullable email change. Preserve the role CHECK.
            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->enum('role', ['owner', 'cashier', 'superadmin'])->change();
            }
            $table->string('username', 40)->nullable()->unique();
        });
        Schema::table('merchants', function (Blueprint $table) {
            $table->unsignedTinyInteger('cashier_discount')->default(10);
            $table->string('approval')->default('approved');
        });
    }
};
