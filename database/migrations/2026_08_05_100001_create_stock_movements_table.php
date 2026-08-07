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
        // Ledger inmutable de movimientos de inventario (append-only, ver
        // StockMovement::booted()) -- "stocks.quantity" es el saldo cacheado que se
        // recalcula acá en cada fila; esta tabla es la fuente de verdad para auditoría
        // (quién, cuándo, por qué cambió el stock de cada producto+variante+punto).
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained()->cascadeOnDelete();
            $table->string('variant_name')->default('');
            // entrada | devolucion | merma | ajuste | salida_venta | cancelacion -- ver
            // StockService, es la única puerta de entrada que escribe filas acá.
            $table->string('type');
            $table->integer('quantity_change');
            $table->unsignedInteger('quantity_after');
            // Pedido que originó el movimiento (salida_venta/cancelacion) -- null en
            // movimientos manuales (entrada/merma/ajuste/devolución sin pedido).
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            // Admin que hizo un ajuste manual desde Filament -- null en movimientos
            // automáticos (checkout, cancelación de pedido).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
