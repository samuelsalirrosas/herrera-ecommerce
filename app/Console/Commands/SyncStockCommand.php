<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Inventory\StockService;
use Illuminate\Console\Command;

/**
 * Backfill de filas de stock (en 0) para todo el catálogo × puntos de venta
 * activos existentes -- necesario una sola vez al desplegar el módulo de
 * inventario, porque los hooks Product::saved()/PickupPoint::saved() (ver
 * StockService) solo disparan a futuro, no retroactivamente sobre filas que
 * ya existían. También sirve para re-sincronizar si se crean productos o
 * puntos de venta por seeder/tinker sin pasar por Filament.
 *
 * No pisa saldos existentes (firstOrCreate adentro de StockService), así que
 * correrlo de nuevo en cualquier momento es seguro.
 */
class SyncStockCommand extends Command
{
    protected $signature = 'inventory:sync-stock';

    protected $description = 'Crea las filas de stock (en 0) faltantes para cada producto × punto de venta activo';

    public function handle(StockService $stock): int
    {
        $productos = Product::query()->select(['id', 'name', 'variants'])->get();

        $this->withProgressBar($productos, function (Product $product) use ($stock) {
            $stock->initializeForProduct($product);
        });

        $this->newLine(2);
        $this->info("Listo: stock sincronizado para {$productos->count()} producto(s).");

        return self::SUCCESS;
    }
}
