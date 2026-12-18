<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $t) {
            $t->boolean('repairs_enabled')->default(false);
            $t->string('repair_slug', 48)->nullable()->unique();
            $t->string('repair_prefix', 8)->default('SRV');
            $t->boolean('repair_show_logo')->default(false);
            $t->string('repair_phone', 15)->nullable();
            $t->text('repair_terms')->nullable();
            $t->text('repair_message')->nullable();
            $t->unsignedSmallInteger('repair_warranty_days')->default(0);
            $t->json('repair_labels')->nullable();
            $t->json('repair_fields')->nullable();
            $t->json('repair_categories')->nullable();
        });

        Schema::create('repair_technicians', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained();
            $t->string('name', 80);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['merchant_id', 'id']);
            $t->unique(['merchant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_technicians');
        Schema::table('merchants', function (Blueprint $t) {
            $t->dropUnique(['repair_slug']);
            $t->dropColumn([
                'repairs_enabled', 'repair_slug', 'repair_prefix', 'repair_show_logo', 'repair_phone',
                'repair_terms', 'repair_message', 'repair_warranty_days', 'repair_labels', 'repair_fields',
                'repair_categories',
            ]);
        });
    }
};
