<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', fn (Blueprint $t) => $t->index(['merchant_id', 'sale_id']));
    }

    public function down(): void
    {
        Schema::table('sale_items', fn (Blueprint $t) => $t->dropIndex(['merchant_id', 'sale_id']));
    }
};
