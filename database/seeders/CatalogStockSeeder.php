<?php

namespace Database\Seeders;

use App\Models\PickupPoint;
use App\Models\Product;
use App\Services\Inventory\StockService;
use Illuminate\Database\Seeder;

/**
 * Carga niveles de stock para el catálogo real de ProductSeeder -- separado
 * en su propio seeder (en vez de vivir dentro de ProductSeeder) porque
 * DEPENDE de que ya existan puntos de venta activos (PickupPointSeeder) para
 * poder registrar una "entrada" real vía StockService::adjust(), la única
 * puerta de entrada al inventario (ver su docblock). Por eso corre AL FINAL
 * en DatabaseSeeder, después de ProductSeeder Y PickupPointSeeder.
 *
 * A propósito mezcla ambas casuísticas en el catálogo visible de /tienda:
 * productos con stock (alto/bajo) y productos totalmente agotados (0), más
 * un par de productos con variantes MIXTAS (una presentación agotada,
 * otra no) para ver la regla de Product::isOutOfStock() en la tienda real:
 * con variantes, la card solo se marca "Agotado" cuando TODAS lo están.
 *
 * Idempotente y no destructivo: si el producto no existe (ProductSeeder no
 * corrió, o el nombre cambió) se salta con un warning en vez de fallar;
 * cantidad 0 no genera ningún movimiento (el producto ya nace en 0 por
 * defecto, ver Product::booted()) -- correrlo de nuevo solo AGREGA más
 * "entradas" sobre el saldo ya cargado (mismo comportamiento que una
 * reposición real), nunca resetea a 0 lo que ya haya vendido/movido.
 *
 * No registrado individualmente para correr aparte -- va dentro de
 * DatabaseSeeder::run(). Si hace falta reiniciar el catálogo a como queda
 * acá, hay que ajustar/borrar stock desde el panel (Gestión > Stock) o vía
 * StockService::adjust() con delta negativo, igual que cualquier ajuste real.
 */
class CatalogStockSeeder extends Seeder
{
    /**
     * [slug del producto => cantidades].
     * - Sin variantes: clave '' (mismo criterio que Product::variantNames()).
     * - Con variantes: una clave por nombre EXACTO de variante (ver
     *   ProductSeeder -- ej. "250gr" sin espacio en la Pasta de Cacao).
     * 0 = agotado a propósito (se salta, ver seedStock()).
     */
    private array $plan = [
        'cafe-herrera-tostado-en-grano-1400-msnm' => ['250 gr' => 40],           // Stock alto.
        'cafe-herrera-tostado-en-grano-1600-msnm' => ['250 gr' => 4],            // Stock bajo.
        'cafe-herrera-molido-fino-chanchamayo' => ['250 gr' => 15, '500 gr' => 0], // Mixto: una variante agotada, la otra no.
        'cafe-herrera-organico-especial' => ['250 gr' => 10, '500 gr' => 6, '1 kg' => 3],
        'cascara-de-cafe-cascarilla' => ['500 gr' => 0],                          // Agotado.
        'pasta-de-cacao-de-la-tierra-bendita-de-chanchamayo-tan-rica-como-la-lechi' => ['250gr' => 25],
        'chocolate-artesanal-70-cacao' => ['100 gr' => 0, '250 gr' => 18],       // Mixto.
        'nibs-de-cacao-tostado' => ['' => 0],                                     // Agotado, sin variantes.
        'cacao-en-polvo-puro' => ['250 gr' => 20, '500 gr' => 12],
        'kemari-bebida-probiotica' => ['330 ml' => 5],                            // Stock bajo.
        'kemari-bebida-probiotica-sabor-maracuya' => ['330 ml' => 0],            // Agotado.
        'kemari-pack-x6' => ['' => 30],
        'miel-de-abeja-silvestre' => ['250 gr' => 18, '500 gr' => 9],
        'miel-con-panal' => ['' => 0],                                            // Agotado, sin variantes.
    ];

    public function run(): void
    {
        $pickupPoints = PickupPoint::where('active', true)->get();
        $headquarters = $pickupPoints->firstWhere('is_headquarters', true) ?? $pickupPoints->first();

        if (! $headquarters) {
            $this->command?->warn('CatalogStockSeeder: no hay puntos de venta activos -- corre PickupPointSeeder primero. El catálogo queda sin stock cargado (0 en todos, por defecto -- no es un error).');

            return;
        }

        $stockService = app(StockService::class);

        // DatabaseSeeder usa WithoutModelEvents (ver su docblock), que apaga
        // TODOS los hooks de modelo mientras corre -- incluido
        // Product::booted() -> saved -> StockService::initializeForProduct(),
        // que normalmente deja una fila en 0 por cada punto de venta activo
        // apenas se crea un producto. Sin ese hook, un producto creado
        // durante "php artisan db:seed" completo solo tendría fila de stock
        // en el punto de venta que toque explícitamente más abajo (adjust()
        // crea la fila si falta, pero SOLO para ese punto puntual) -- los
        // otros 4 locales activos quedarían sin ninguna fila, distinto del
        // comportamiento normal de la app. Se restaura ese invariante acá a
        // mano, para TODO el catálogo (no solo los 14 de $plan) antes de
        // cargar cantidades -- firstOrCreate() adentro no pisa saldos
        // existentes, así que repetirlo en corridas futuras es inofensivo.
        Product::all()->each(fn (Product $product) => $stockService->initializeForProduct($product));

        foreach ($this->plan as $slug => $quantitiesByVariant) {
            $product = Product::where('slug', $slug)->first();

            if (! $product) {
                $this->command?->warn("CatalogStockSeeder: no existe el producto \"{$slug}\" -- corre ProductSeeder primero, o el nombre/slug cambió. Se salta.");

                continue;
            }

            foreach ($quantitiesByVariant as $variantName => $quantity) {
                if ($quantity <= 0) {
                    continue; // Agotado a propósito -- ya queda en 0 por defecto, sin movimiento.
                }

                $stockService->adjust(
                    product: $product,
                    pickupPoint: $headquarters,
                    variantName: $variantName,
                    delta: $quantity,
                    type: 'entrada',
                    reason: 'Carga inicial de datos de prueba (CatalogStockSeeder).',
                );
            }
        }
    }
}
