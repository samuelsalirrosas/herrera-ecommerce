<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * "features" ya era una columna json (no cambia de tipo); solo se envuelve
     * el valor existente bajo {"es": {...}} para que calce con
     * Product::$translatable (ver Product::class). El resto de columnas
     * traducibles (name/description) ya se migraron en
     * 2026_07_29_024710_translate_name_and_description_on_products_table.
     */
    public function up(): void
    {
        DB::table('products')->select('id', 'features')->orderBy('id')->each(function ($product) {
            if ($product->features === null) {
                return;
            }

            $decoded = json_decode($product->features, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return;
            }

            // Ya está envuelto (ej. si esta migración corrió antes) -- no lo envuelvas dos veces.
            if (is_array($decoded) && array_key_exists('es', $decoded) && count($decoded) === 1) {
                return;
            }

            DB::table('products')->where('id', $product->id)->update([
                'features' => json_encode(['es' => $decoded], JSON_UNESCAPED_UNICODE),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('products')->select('id', 'features')->orderBy('id')->each(function ($product) {
            if ($product->features === null) {
                return;
            }

            $decoded = json_decode($product->features, true);

            if (! is_array($decoded) || ! array_key_exists('es', $decoded)) {
                return;
            }

            DB::table('products')->where('id', $product->id)->update([
                'features' => json_encode($decoded['es'], JSON_UNESCAPED_UNICODE),
            ]);
        });
    }
};
