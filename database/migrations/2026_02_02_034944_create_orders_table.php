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
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        // Relación con el usuario que compra (puedes cambiarlo a 'customers' si prefieres)
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        
        $table->string('number')->unique(); // Número de orden (ej: OR-0001)
        $table->decimal('total_price', 10, 2);
        
        // Estado del pedido (usaremos un Enum o texto simple por ahora)
        $table->string('status')->default('pending'); // pending, processing, completed, cancelled
        
        $table->decimal('shipping_price', 10, 2)->default(0);
        $table->text('notes')->nullable();
        
        // SoftDeletes por si borramos un pedido por error (opcional, pero recomendado)
        $table->softDeletes();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
