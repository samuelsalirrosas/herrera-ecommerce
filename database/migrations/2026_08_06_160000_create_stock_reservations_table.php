<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hard lock temporal de inventario (10 min, ver Checkout::irAPago()):
     * al entrar al Step 3 (Pago) se aparta la cantidad del carrito para que
     * otro cliente no pueda comprar lo mismo mientras este completa el pago
     * manual (Yape/Plin/transferencia + comprobante). Es un "hold" aparte de
     * "stocks.quantity" (el saldo real, que StockService::adjust() solo
     * descuenta de verdad al confirmar el pedido) -- StockService::availableQuantity()
     * resta las reservas ACTIVAS (expires_at futuro) de otras sesiones al
     * calcular cuánto queda, sin tocar el saldo real hasta que la compra se
     * concreta.
     */
    public function up(): void
    {
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            // Agrupa todas las filas de UNA activación (todo el carrito de un
            // checkout puntual) -- session()->getId() en la práctica (ver
            // StockService::reserveCart()), así una recarga de página no
            // genera un token nuevo cada vez ni deja el hold viejo huérfano
            // contando en contra de la propia sesión.
            $table->string('reservation_token');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Mismo criterio que "stocks.variant_name" (ver esa migración):
            // '' (no null) cuando el producto no tiene variantes.
            $table->string('variant_name')->default('');
            $table->foreignId('pickup_point_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamp('expires_at');
            $table->timestamps();

            // Búsqueda principal: "¿cuánto hay reservado ahora mismo de ESTE
            // product+variante+punto?" (StockService::reservedQuantity()).
            $table->index(['product_id', 'variant_name', 'pickup_point_id', 'expires_at'], 'stock_reservations_lookup_idx');
            // Liberar/renovar todas las filas de una activación puntual
            // (Checkout::volverAEntrega()/procesarPedido()).
            $table->index('reservation_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
    }
};
