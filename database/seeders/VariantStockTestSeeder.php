<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Services\Inventory\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Matriz de escenarios "variantes × stock" para pruebas MANUALES funcionales
 * en la tienda real (/tienda, detalle, carrito, checkout) -- a diferencia de
 * TestEdgeCaseProductSeeder (manual-only, pensado para borrarse después) o
 * ProductQaCoverageSeeder (idem, cobertura de validaciones de Filament),
 * ESTE seeder SÍ está registrado en DatabaseSeeder a propósito, porque el
 * pedido es verlos y probarlos en /tienda, no solo en el panel.
 *
 * Cada producto aísla UNA combinación de "cuántas variantes" × "cómo está
 * repartido el stock entre ellas", con nombre "TEST - ..." explícito para
 * ubicarlos fácil en el listado. La regla de negocio central que se puede
 * probar acá es Product::isOutOfStock(): CON variantes, la card/detalle solo
 * se marca "Agotado" cuando TODAS están en 0 -- si queda una sola con stock,
 * sigue siendo comprable (ver #5, el caso más importante de la matriz).
 *
 * Corre después de ProductSeeder/PickupPointSeeder/CatalogStockSeeder en
 * DatabaseSeeder (mismo motivo que CatalogStockSeeder: necesita un punto de
 * venta activo para registrar una "entrada" real vía StockService::adjust()).
 * Idempotente: updateOrCreate() por slug + un backfill de
 * StockService::initializeForProduct() antes de cargar cantidades (ver
 * CatalogStockSeeder para el porqué, mismo motivo -- DatabaseSeeder usa
 * WithoutModelEvents).
 *
 * Para sacarlos de /tienda más adelante:
 *   Product::where('slug', 'like', 'test-%variante%')->delete();
 */
class VariantStockTestSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::whereIn('slug', ['cafe', 'cacao-y-chocolate', 'bebidas-probioticas', 'miel-y-derivados'])
            ->get()
            ->keyBy('slug');

        $pickupPoints = PickupPoint::where('active', true)->get();
        $headquarters = $pickupPoints->firstWhere('is_headquarters', true) ?? $pickupPoints->first();

        if (! $headquarters) {
            $this->command?->warn('VariantStockTestSeeder: no hay puntos de venta activos -- corre PickupPointSeeder primero. Los productos se crean igual, pero quedan sin stock cargado.');
        }

        $stockService = app(StockService::class);

        $scenarios = [
            [
                'slug_seed' => 'test-1-variante-con-stock',
                'name' => 'TEST - 1 Variante Con Stock',
                'category' => 'cafe',
                'description' => 'Una sola presentación registrada, CON stock disponible -- caso base "comprable normal" para comparar contra el resto de la matriz.',
                'variants' => [['name' => '250 gr', 'price' => 25.00]],
                'stock' => ['250 gr' => 25],
            ],
            [
                'slug_seed' => 'test-1-variante-sin-stock-agotado',
                'name' => 'TEST - 1 Variante Sin Stock (Agotado)',
                'category' => 'cafe',
                'description' => 'Una sola presentación, en 0 -- única variante agotada = producto agotado. Debe mostrar el badge "Agotado" y no dejar agregar al carrito.',
                'variants' => [['name' => '250 gr', 'price' => 25.00]],
                'stock' => ['250 gr' => 0],
            ],
            [
                'slug_seed' => 'test-2-variantes-ambas-con-stock',
                'name' => 'TEST - 2 Variantes, Ambas Con Stock',
                'category' => 'cacao-y-chocolate',
                'description' => 'Dos presentaciones, ambas con stock disponible -- caso base sin ninguna restricción.',
                'variants' => [
                    ['name' => '100 gr', 'price' => 18.00],
                    ['name' => '250 gr', 'price' => 38.00],
                ],
                'stock' => ['100 gr' => 20, '250 gr' => 15],
            ],
            [
                'slug_seed' => 'test-2-variantes-ambas-agotadas',
                'name' => 'TEST - 2 Variantes, Ambas Agotadas',
                'category' => 'cacao-y-chocolate',
                'description' => 'Dos presentaciones, LAS DOS en 0 -- acá sí debe verse "Agotado": todas las variantes están sin stock, no queda ninguna comprable.',
                'variants' => [
                    ['name' => '100 gr', 'price' => 18.00],
                    ['name' => '250 gr', 'price' => 38.00],
                ],
                'stock' => ['100 gr' => 0, '250 gr' => 0],
            ],
            [
                'slug_seed' => 'test-2-variantes-una-agotada-otra-disponible',
                'name' => 'TEST - 2 Variantes, Una Agotada y Otra Disponible',
                'category' => 'bebidas-probioticas',
                'description' => 'EL CASO MÁS IMPORTANTE de la matriz: una presentación en 0, la otra con stock. El producto NO debe marcarse "Agotado" (todavía queda una comprable) -- pero al entrar al detalle y elegir la variante sin stock, esa sí debe bloquear la compra. Ver Product::isOutOfStock().',
                'variants' => [
                    ['name' => '330 ml', 'price' => 10.00],
                    ['name' => '500 ml', 'price' => 15.00],
                ],
                'stock' => ['330 ml' => 12, '500 ml' => 0],
            ],
            [
                'slug_seed' => 'test-3-variantes-mezcla-alta-baja-agotada',
                'name' => 'TEST - 3 Variantes: Stock Alto, Bajo y Agotada',
                'category' => 'miel-y-derivados',
                'description' => 'Tres presentaciones con los tres niveles a la vez: una con stock alto, una con "pocas unidades" (< 6, dispara el badge automático), y una agotada. Para ver el selector de variantes con estados mixtos en una sola pantalla.',
                'variants' => [
                    ['name' => '250 gr', 'price' => 25.00],
                    ['name' => '500 gr', 'price' => 45.00],
                    ['name' => '1 kg', 'price' => 80.00],
                ],
                'stock' => ['250 gr' => 30, '500 gr' => 4, '1 kg' => 0],
            ],
            [
                'slug_seed' => 'test-5-variantes-todas-con-poco-stock',
                'name' => 'TEST - 5 Variantes, Todas Con Poco Stock',
                'category' => 'cafe',
                'description' => 'Cinco presentaciones, TODAS por debajo del umbral de "pocas unidades" (Product::LOW_STOCK_THRESHOLD = 6) pero ninguna en 0 -- el producto no está agotado, pero cada variante debería mostrar el aviso de últimas unidades.',
                'variants' => [
                    ['name' => '100 gr', 'price' => 12.00],
                    ['name' => '250 gr', 'price' => 25.00],
                    ['name' => '500 gr', 'price' => 45.00],
                    ['name' => '1 kg', 'price' => 85.00],
                    ['name' => '2 kg', 'price' => 160.00],
                ],
                'stock' => ['100 gr' => 3, '250 gr' => 2, '500 gr' => 4, '1 kg' => 1, '2 kg' => 5],
            ],
            [
                'slug_seed' => 'test-8-variantes-stock-variado',
                'name' => 'TEST - 8 Variantes, Stock Variado',
                'category' => 'cafe',
                'description' => 'Ocho presentaciones combinadas (100 gr a 25 kg) con los tres niveles de stock repartidos entre ellas -- prueba el selector/grid de variantes al tope de opciones, con estados mixtos (disponible / pocas unidades / agotada) a la vez.',
                'variants' => [
                    ['name' => '100 gr', 'price' => 15.00],
                    ['name' => '250 gr', 'price' => 32.00],
                    ['name' => '500 gr', 'price' => 58.00],
                    ['name' => '1 kg', 'price' => 105.00],
                    ['name' => '2 kg', 'price' => 195.00],
                    ['name' => '5 kg (saco)', 'price' => 450.00],
                    ['name' => '10 kg (saco mayorista)', 'price' => 850.00],
                    ['name' => '25 kg (saco industrial)', 'price' => 1950.00],
                ],
                'stock' => [
                    '100 gr' => 0,
                    '250 gr' => 4,
                    '500 gr' => 40,
                    '1 kg' => 0,
                    '2 kg' => 12,
                    '5 kg (saco)' => 2,
                    '10 kg (saco mayorista)' => 60,
                    '25 kg (saco industrial)' => 5,
                ],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $category = $categories[$scenario['category']] ?? null;

            if (! $category) {
                $this->command?->warn("VariantStockTestSeeder: no existe la categoría \"{$scenario['category']}\" -- corre CategorySeeder primero. Se salta \"{$scenario['name']}\".");

                continue;
            }

            $slug = Str::slug($scenario['name']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'name' => ['es' => $scenario['name']],
                    'brand' => 'Herrera',
                    'description' => ['es' => $scenario['description']],
                    'features' => null,
                    'price' => min(array_column($scenario['variants'], 'price')), // Obligatorio en el form aunque se ignore en pantalla al haber variantes.
                    'variants' => $scenario['variants'],
                    'is_active' => true,
                    'discount_type' => null,
                    'discount_value' => null,
                    'discount_scope' => null,
                    'image' => $this->downloadRealImage($scenario['slug_seed']),
                    'images' => null,
                ]
            );

            // Backfill de filas en 0 por cada punto de venta activo -- ver
            // docblock de la clase (DatabaseSeeder usa WithoutModelEvents,
            // que apaga Product::booted() -> saved() -> initializeForProduct()
            // mientras corre "php artisan db:seed" completo).
            $stockService->initializeForProduct($product);

            if (! $headquarters) {
                continue;
            }

            foreach ($scenario['stock'] as $variantName => $quantity) {
                if ($quantity <= 0) {
                    continue; // Agotado a propósito -- ya queda en 0 por defecto, sin movimiento.
                }

                $stockService->adjust(
                    product: $product,
                    pickupPoint: $headquarters,
                    variantName: $variantName,
                    delta: $quantity,
                    type: 'entrada',
                    reason: 'Carga inicial de datos de prueba (VariantStockTestSeeder).',
                );
            }
        }
    }

    /**
     * Foto real de prueba (Lorem Picsum, mismo servicio que usa
     * Faker::imageUrl() por debajo) con seed determinística -- correr el
     * seeder de nuevo no vuelve a descargar ni duplica archivos. Sin
     * internet, cae a un placeholder SVG.
     */
    private function downloadRealImage(string $seed): string
    {
        $path = "products/{$seed}.jpg";

        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        try {
            $response = Http::timeout(8)->get("https://picsum.photos/seed/{$seed}/800/800");

            if ($response->successful() && str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                Storage::disk('public')->put($path, $response->body());

                return $path;
            }
        } catch (\Throwable $e) {
            // Sin internet o Picsum caído -- seguimos al placeholder de abajo.
        }

        return $this->fallbackPlaceholder($seed);
    }

    private function fallbackPlaceholder(string $seed): string
    {
        $path = "products/{$seed}-placeholder.svg";

        if (! Storage::disk('public')->exists($path)) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <rect width="800" height="800" fill="#6F4E37"/>
  <text x="400" y="380" font-family="Arial, sans-serif" font-size="36" fill="#F5E9DA" text-anchor="middle" dominant-baseline="middle">TEST</text>
  <text x="400" y="430" font-family="Arial, sans-serif" font-size="18" fill="#F5E9DA" fill-opacity="0.85" text-anchor="middle">sin conexión a internet</text>
</svg>
SVG;
            Storage::disk('public')->put($path, $svg);
        }

        return $path;
    }
}
