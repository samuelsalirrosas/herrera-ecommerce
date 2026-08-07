<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained()->cascadeOnDelete();
            // '' (NO null) cuando el producto no tiene variantes -- en SQLite/MySQL los
            // NULL se consideran distintos entre sí en un índice único, así que dos filas
            // con variant_name=null para el mismo producto+punto no violarían el unique de
            // abajo. '' sí garantiza una sola fila cuando no hay variantes. El valor, cuando
            // sí hay variante, es el mismo "name" que ya vive en Product::variants (JSON) y
            // que OrderItem.variant_name ya guarda como string plano -- no hay tabla de
            // variantes propia en este proyecto, así que el nombre ES la clave natural.
            $table->string('variant_name')->default('');
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->timestamps();

            $table->unique(['product_id', 'pickup_point_id', 'variant_name'], 'stocks_product_point_variant_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
