<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Productos "TEST - ..." deliberadamente rotos/límite, para cazar bugs de
 * diseño o de flujo de compra (carrito, checkout, detalle) en casos que el
 * catálogo ficticio "normal" (ProductSeeder) no cubre a propósito. No se
 * registra en DatabaseSeeder -- correr a mano con:
 *   php artisan db:seed --class=TestEdgeCaseProductSeeder
 * Fáciles de borrar después: Product::where('name', 'like', 'TEST - %')->delete().
 */
class TestEdgeCaseProductSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::where('slug', 'cafe')->first();
        $testImage = $this->sharedPlaceholder();

        $cases = [
            [
                'name' => 'TEST - Sin Foto',
                'brand' => 'Herrera',
                'description' => 'Producto sin imagen principal ni galería -- para probar el fallback a placeholder en /tienda, /carrito y detalle.',
                'variants' => [['name' => '250 gr', 'price' => 20]],
                'image' => null,
                'images' => null,
            ],
            [
                'name' => 'TEST - Sin Variantes Ni Descuento',
                'brand' => 'Herrera',
                'description' => 'Producto simple sin variantes, precio base plano, sin descuento, sin badges.',
                'variants' => [],
                'price' => 18,
            ],
            [
                'name' => 'TEST - Una Variante Con Descuento Individual',
                'brand' => 'Herrera',
                'description' => 'Una sola variante con descuento propio (sin descuento general del producto) -- prueba que variantPriceInfo() use el descuento individual.',
                'variants' => [['name' => '250 gr', 'price' => 30, 'discount_type' => 'percentage', 'discount_value' => 20]],
            ],
            [
                'name' => 'TEST - Seis Variantes',
                'brand' => 'Herrera',
                'description' => 'Seis presentaciones distintas -- prueba el grid/selector de variantes con muchas opciones (bottom sheet móvil / modal web).',
                'variants' => [
                    ['name' => '100 gr', 'price' => 12],
                    ['name' => '250 gr', 'price' => 25],
                    ['name' => '500 gr', 'price' => 45],
                    ['name' => '1 kg', 'price' => 85],
                    ['name' => '2 kg', 'price' => 160],
                    ['name' => '5 kg (saco)', 'price' => 370],
                ],
            ],
            [
                'name' => 'TEST - Sin Marca',
                'brand' => null,
                'description' => 'Producto sin marca (brand null) -- prueba que la fila de marca no rompa el layout cuando está vacía.',
                'variants' => [['name' => '250 gr', 'price' => 22]],
            ],
            [
                'name' => 'TEST - Producto Con Un Nombre Extremadamente Largo Que Debería Probar El Wrap De Varias Líneas En Todas Las Vistas Del Catálogo Y Del Carrito Sin Romper El Layout Ni Desbordar La Tarjeta',
                'brand' => 'Herrera',
                'description' => 'Nombre deliberadamente larguísimo -- prueba truncado a 2 líneas en /tienda y wrap sin truncar en /carrito.',
                'variants' => [
                    ['name' => '250 gr', 'price' => 22],
                    ['name' => '500 gr', 'price' => 40],
                ],
            ],
            [
                'name' => 'TEST - <b>Café</b> & "Especial" <script>alert(1)</script>',
                'brand' => '<i>Marca</i> & Cía',
                'description' => 'Nombre y marca con HTML/caracteres especiales -- confirma que Blade escapa todo (sin XSS) en /tienda, /carrito y detalle.',
                'variants' => [['name' => '250 gr', 'price' => 22]],
            ],
            [
                'name' => 'TEST - Descuento 100 Porciento',
                'brand' => 'Herrera',
                'description' => 'Descuento general del 100% -- el precio efectivo debería quedar en S/ 0.00 sin romper el cálculo de subtotal ni el badge de descuento.',
                'variants' => [['name' => '250 gr', 'price' => 30]],
                'discount_type' => 'percentage',
                'discount_value' => 100,
                'discount_scope' => 'all_variants',
            ],
            [
                'name' => 'TEST - Inactivo',
                'brand' => 'Herrera',
                'description' => 'is_active=false -- no debe aparecer en /tienda ni carruseles, pero probar qué pasa si se visita /producto/{slug} directo.',
                'variants' => [['name' => '250 gr', 'price' => 22]],
                'is_active' => false,
            ],
            [
                'name' => 'TEST - Galería Grande',
                'brand' => 'Herrera',
                'description' => 'Seis imágenes en la galería -- prueba el carrusel de la card y la galería del detalle con varias miniaturas.',
                'variants' => [['name' => '250 gr', 'price' => 25]],
                'images' => array_fill(0, 6, $testImage),
            ],
            [
                'name' => 'TEST - Variante Con Nombre Largo',
                'brand' => 'Herrera',
                'description' => 'Una variante con nombre de presentación muy largo -- prueba que la tarjeta de variante y el badge "Presentación:" no rompan el layout.',
                'variants' => [['name' => 'Bolsa Familiar Gigante Para Eventos y Reuniones De Más De Cincuenta Personas', 'price' => 150]],
            ],
            [
                'name' => 'TEST - Sin Categoría',
                'brand' => 'Herrera',
                'description' => 'category_id null -- prueba breadcrumbs, filtro de categoría en /tienda y el panel de Filament con un producto huérfano.',
                'variants' => [['name' => '250 gr', 'price' => 22]],
                'category_id' => null,
            ],
        ];

        foreach ($cases as $data) {
            $slug = Str::slug($data['name']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $category->id,
                    'name' => $data['name'],
                    'brand' => $data['brand'] ?? null,
                    'description' => $data['description'],
                    'price' => $data['price'] ?? 0,
                    'is_active' => $data['is_active'] ?? true,
                    'features' => [],
                    'variants' => $data['variants'],
                    'discount_type' => $data['discount_type'] ?? null,
                    'discount_value' => $data['discount_value'] ?? null,
                    'discount_scope' => $data['discount_scope'] ?? null,
                    'image' => array_key_exists('image', $data) ? $data['image'] : $testImage,
                    'images' => array_key_exists('images', $data) ? $data['images'] : null,
                ]
            );

            // Sin badges en la mayoría a propósito -- ya se prueban badges en ProductSeeder.
            // Le damos 2 badges de cada grupo solo al de "seis variantes" para probar esa
            // combinación (fila larga de variantes + badges) en un mismo producto.
            if ($data['name'] === 'TEST - Seis Variantes') {
                $principalIds = Badge::where('group', 'principal')->limit(2)->pluck('id');
                $secundarioIds = Badge::where('group', 'secundario')->limit(2)->pluck('id');
                $product->principalBadges()->sync($principalIds);
                $product->secundarioBadges()->sync($secundarioIds);
            }
        }
    }

    private function sharedPlaceholder(): string
    {
        $path = 'products/test-placeholder.svg';

        if (! Storage::disk('public')->exists($path)) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <rect width="800" height="800" fill="#555555"/>
  <text x="400" y="400" font-family="Arial, sans-serif" font-size="48" fill="#FFFFFF" text-anchor="middle" dominant-baseline="middle">TEST</text>
</svg>
SVG;
            Storage::disk('public')->put($path, $svg);
        }

        return $path;
    }
}
