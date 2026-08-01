<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "value" es nullable y solo tiene sentido para el tipo "min_order_amount"
     * (monto mínimo) -- los tipos basados en badges ("any_product_badge",
     * "all_products_badge") lo dejan en null. Ver App\Support\ShippingFreeRules
     * para la evaluación por tipo y App\Models\ShippingFreeRule::TYPES para el
     * catálogo de tipos soportados.
     */
    public function up(): void
    {
        Schema::create('shipping_free_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->decimal('value', 10, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Migra el comportamiento ya activo en producción (promoción "Envío
        // gratis" con al menos 1 producto badge) a este sistema de reglas -- sin
        // este insert, desplegar esta migración apagaría esa promoción.
        DB::table('shipping_free_rules')->insert([
            'name' => 'Envío gratis por producto con badge',
            'type' => 'any_product_badge',
            'value' => null,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_free_rules');
    }
};
