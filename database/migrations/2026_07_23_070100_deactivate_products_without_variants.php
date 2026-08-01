<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migración de datos, de una sola vez: oculta del ecommerce los productos
     * que no tienen ninguna presentación (variants) registrada, ya que sin
     * "Precio Base" en el formulario no hay forma de fijarles un precio.
     * Quedan is_active=false hasta que el admin les agregue una variante y
     * los reactive manualmente -- no se borra ningún dato.
     */
    public function up(): void
    {
        $ids = DB::table('products')
            ->select('id', 'variants')
            ->get()
            ->filter(function ($product) {
                $variants = json_decode($product->variants ?? '[]', true) ?: [];

                return count($variants) === 0;
            })
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('products')->whereIn('id', $ids)->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        // Migración de datos de una sola vez: no reversible (no registramos
        // el estado is_active previo de cada producto).
    }
};
