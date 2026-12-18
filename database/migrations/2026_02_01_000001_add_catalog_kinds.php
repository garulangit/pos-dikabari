<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->enum('kind', ['product', 'service', 'part'])->default('product');
            $table->boolean('flexible_price')->default(false);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->enum('kind', ['product', 'service', 'part'])->default('product');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', fn (Blueprint $table) => $table->dropColumn('kind'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['kind', 'flexible_price']));
    }
};
