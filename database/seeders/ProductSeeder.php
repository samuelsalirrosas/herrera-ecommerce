<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Paleta por categoría, usada solo para el placeholder (SVG) de
     * respaldo cuando no hay internet (ver downloadRealImage()) -- con
     * conexión, cada producto lleva una foto real descargada en su lugar.
     */
    private array $palette = [
        'cafe' => ['bg' => '#6F4E37', 'fg' => '#F5E9DA'],
        'cacao-y-chocolate' => ['bg' => '#3B2417', 'fg' => '#E8D5C4'],
        'bebidas-probioticas' => ['bg' => '#2F7A6A', 'fg' => '#EAF6F1'],
        'miel-y-derivados' => ['bg' => '#C98A1D', 'fg' => '#FFF6E5'],
    ];

    public function run(): void
    {
        $categories = Category::whereIn('slug', array_keys($this->palette))->get()->keyBy('slug');

        $products = [
            // ================= CAFÉ =================
            [
                'category' => 'cafe',
                'name' => 'Café Herrera Tostado en Grano | 1400 msnm',
                'brand' => 'Herrera',
                'description' => 'Café arábica tostado en grano, cultivado a 1400 msnm en Chanchamayo. Perfil dulce y balanceado, notas a caramelo y frutos rojos.',
                'features' => ['Altitud' => '1400 msnm', 'Variedad' => 'Typica, Caturra', 'Proceso' => 'Lavado'],
                'variants' => [['name' => '250 gr', 'price' => 30]],
                'principal' => ['Nuevo'],
                'secundario' => ['Envío gratis', 'Retiro en tienda'],
            ],
            [
                'category' => 'cafe',
                'name' => 'Café Herrera Tostado en Grano | 1600 msnm',
                'brand' => 'Herrera',
                'description' => 'Café arábica de altura extrema (1600 msnm), tueste medio. Acidez cítrica marcada y cuerpo sedoso.',
                'features' => ['Altitud' => '1600 msnm', 'Variedad' => 'Bourbon, Caturra', 'Proceso' => 'Lavado'],
                'variants' => [['name' => '250 gr', 'price' => 40]],
                'principal' => ['Recomendado'],
                'secundario' => ['Envío gratis'],
            ],
            [
                'category' => 'cafe',
                'name' => 'Café Herrera Molido Fino | Chanchamayo',
                'brand' => 'Herrera',
                'description' => 'Café molido fino listo para cafetera italiana o filtro, tueste medio-oscuro.',
                'features' => ['Molienda' => 'Fina', 'Origen' => 'Chanchamayo, Junín'],
                'variants' => [
                    ['name' => '250 gr', 'price' => 28],
                    ['name' => '500 gr', 'price' => 52],
                ],
                'principal' => ['Más vendido'],
                'secundario' => ['Envío a todo el Perú', 'Aceptamos Yape / Plin'],
            ],
            [
                'category' => 'cafe',
                'name' => 'Café Herrera Orgánico Especial',
                'brand' => 'Herrera',
                'description' => 'Lote especial de café orgánico certificado, cosecha seleccionada a mano.',
                'features' => ['Certificación' => 'Orgánico', 'Proceso' => 'Honey', 'Puntaje SCA' => '86'],
                'variants' => [
                    ['name' => '250 gr', 'price' => 35],
                    ['name' => '500 gr', 'price' => 65],
                    ['name' => '1 kg', 'price' => 120],
                ],
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'discount_scope' => 'all_variants',
                'principal' => ['Edición Limitada'],
                'secundario' => ['100% Natural', 'Compra protegida'],
            ],
            [
                'category' => 'cafe',
                'name' => 'Cáscara de Café (Cascarilla)',
                'brand' => 'Herrera',
                'description' => 'Cascarilla de café tostada, ideal para infusión tipo "café cascara" (cascara tea).',
                'features' => ['Uso' => 'Infusión', 'Origen' => 'Chanchamayo, Junín'],
                'variants' => [['name' => '500 gr', 'price' => 25]],
                'principal' => [],
                'secundario' => ['Eco-amigable'],
            ],

            // ================= CACAO Y CHOCOLATE =================
            [
                'category' => 'cacao-y-chocolate',
                'name' => 'Pasta de Cacao de la tierra bendita de Chanchamayo tan rica como la lechi',
                'brand' => 'Herrera',
                'description' => 'Pasta de cacao 100% pura, sin aditivos, lista para chocolate casero o repostería.',
                'features' => ['Pureza' => '100% cacao', 'Origen' => 'Chanchamayo, Junín'],
                'variants' => [['name' => '250gr', 'price' => 14, 'discount_type' => 'percentage', 'discount_value' => 10]],
                // "Últimas unidades" ya no es asignable a mano (pasó a ser 100%
                // automático por stock bajo, ver migración
                // 2026_08_08_001710_remove_ultimas_unidades_badge_from_manual_catalog
                // y Product::principalBadgesParaListado()) -- se reemplaza acá por
                // otro badge real del catálogo en vez de dejar una referencia muerta.
                'principal' => ['Lanzamiento', 'Edición Limitada'],
                'secundario' => ['Envío gratis', 'Llega hoy'],
            ],
            [
                'category' => 'cacao-y-chocolate',
                'name' => 'Chocolate Artesanal 70% Cacao',
                'brand' => 'Herrera',
                'description' => 'Barra de chocolate artesanal, 70% cacao, elaborado en pequeños lotes.',
                'features' => ['Cacao' => '70%', 'Elaboración' => 'Artesanal'],
                'variants' => [
                    ['name' => '100 gr', 'price' => 18],
                    ['name' => '250 gr', 'price' => 38],
                ],
                'principal' => ['Top Ventas'],
                'secundario' => ['Artesanal', 'Hecho a mano'],
            ],
            [
                'category' => 'cacao-y-chocolate',
                'name' => 'Nibs de Cacao Tostado',
                'brand' => 'Herrera',
                'description' => 'Nibs de cacao tostado, crujientes, ideales para toppings y snacks saludables.',
                'features' => ['Presentación' => 'A granel', 'Tueste' => 'Medio'],
                'variants' => [],
                'price' => 22,
                // Descuento general de MONTO FIJO -- variedad de tipo frente al resto
                // del catálogo, que solo usa porcentual (ver minApplicablePrice() en
                // ProductResource: 22 - 5 = 17, muy por debajo del tope permitido).
                'discount_type' => 'fixed',
                'discount_value' => 5,
                'discount_scope' => 'base',
                'principal' => [],
                'secundario' => ['Vegano', '100% Natural'],
            ],
            [
                'category' => 'cacao-y-chocolate',
                'name' => 'Cacao en Polvo Puro',
                'brand' => 'Herrera',
                'description' => 'Cacao en polvo puro sin azúcar añadida, ideal para repostería y bebidas.',
                'features' => ['Azúcar añadida' => 'No', 'Origen' => 'Chanchamayo, Junín'],
                'variants' => [
                    ['name' => '250 gr', 'price' => 20],
                    ['name' => '500 gr', 'price' => 36],
                ],
                'principal' => [],
                'secundario' => ['Devolución gratis'],
            ],

            // ================= BEBIDAS PROBIÓTICAS =================
            [
                'category' => 'bebidas-probioticas',
                'name' => 'Kemari Bebida Probiótica',
                'brand' => 'Yucatron',
                'description' => 'Bebida probiótica fermentada a base de café, camu camu y yuca. Refrescante y funcional.',
                'features' => ['Probióticos' => 'Cultivos vivos', 'Sabor' => 'Café y camu camu'],
                'variants' => [['name' => '330 ml', 'price' => 10, 'discount_type' => 'percentage', 'discount_value' => 15]],
                'principal' => ['Favorito', 'Recomendado'], // Ver nota de "Últimas unidades" en Pasta de Cacao, arriba.
                'secundario' => ['Envío gratis', 'Retiro en tienda'],
            ],
            [
                'category' => 'bebidas-probioticas',
                'name' => 'Kemari Bebida Probiótica Sabor Maracuyá',
                'brand' => 'Yucatron',
                'description' => 'Versión sabor maracuyá de la bebida probiótica Kemari, misma base fermentada funcional.',
                'features' => ['Probióticos' => 'Cultivos vivos', 'Sabor' => 'Maracuyá'],
                'variants' => [['name' => '330 ml', 'price' => 11]],
                'principal' => ['Nuevo'],
                'secundario' => ['Envío gratis'],
            ],
            [
                'category' => 'bebidas-probioticas',
                'name' => 'Kemari Pack x6',
                'brand' => 'Yucatron',
                'description' => 'Pack de 6 unidades de Kemari Bebida Probiótica sabor original, para toda la semana.',
                'features' => ['Contenido' => '6 unidades x 330 ml'],
                'variants' => [],
                'price' => 54,
                'principal' => ['Recomendado'],
                'secundario' => ['Envío a todo el Perú'],
            ],

            // ================= MIEL Y DERIVADOS =================
            [
                'category' => 'miel-y-derivados',
                'name' => 'Miel de Abeja Silvestre',
                'brand' => 'Herrera',
                'description' => 'Miel de abeja 100% pura, recolectada de forma silvestre en la selva central.',
                'features' => ['Pureza' => '100% pura', 'Origen' => 'Selva Central'],
                'variants' => [
                    ['name' => '250 gr', 'price' => 25],
                    ['name' => '500 gr', 'price' => 45],
                ],
                'principal' => [],
                'secundario' => ['100% Natural', 'Garantía de 1 año'],
            ],
            [
                'category' => 'miel-y-derivados',
                'name' => 'Miel con Panal',
                'brand' => 'Herrera',
                // Descripción deliberadamente corta -- contraste frente a las demás
                // (varias líneas) para probar el layout con texto mínimo.
                'description' => 'Miel con panal natural.',
                'features' => ['Presentación' => 'Frasco de vidrio'],
                'variants' => [],
                'price' => 30,
                // Sin NINGÚN badge (ni principal ni secundario) -- caso explícito para
                // probar que la card/detalle no rompan cuando no hay ninguno.
                'principal' => [],
                'secundario' => [],
            ],
        ];

        foreach ($products as $data) {
            $category = $categories[$data['category']];
            $slug = Str::slug($data['name']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'brand' => $data['brand'],
                    'description' => $data['description'],
                    'price' => $data['price'] ?? 0,
                    'is_active' => true,
                    'features' => $data['features'] ?? [],
                    'variants' => $data['variants'],
                    'discount_type' => $data['discount_type'] ?? null,
                    'discount_value' => $data['discount_value'] ?? null,
                    'discount_scope' => $data['discount_scope'] ?? null,
                    'image' => $this->downloadRealImage($slug, $data['category']),
                    'images' => [
                        $this->downloadRealImage($slug . '-galeria-1', $data['category']),
                    ],
                ]
            );

            $product->principalBadges()->sync($this->resolveBadgeIds('principal', $data['principal'] ?? []));
            $product->secundarioBadges()->sync($this->resolveBadgeIds('secundario', $data['secundario'] ?? []));
        }
    }

    /**
     * IDs de badges por nombre en español, dentro de un grupo -- "name" es
     * JSON traducible ({"es": "..."}), así que un whereIn('name', [...])
     * plano compara contra el texto crudo del JSON y nunca matchea nada
     * (bug real que tenía este método antes: los badges de este seeder nunca
     * llegaban a sincronizarse). Se resuelve en PHP filtrando por el
     * accessor traducible en vez de un where() SQL sobre la columna --
     * mismo criterio que ya usa la migración
     * 2026_08_08_001710_remove_ultimas_unidades_badge_from_manual_catalog
     * (evita depender de cómo cada motor serializa/compara JSON), y son
     * pocas filas (~10-15 por grupo) así que cargarlas todas es barato.
     */
    private function resolveBadgeIds(string $group, array $names): \Illuminate\Support\Collection
    {
        if (empty($names)) {
            return collect();
        }

        return \App\Models\Badge::where('group', $group)
            ->get()
            ->filter(fn (\App\Models\Badge $badge) => in_array($badge->getTranslation('name', 'es'), $names, true))
            ->pluck('id');
    }

    /**
     * Foto real de prueba para el catálogo, descargada desde Lorem Picsum
     * (el mismo servicio que usa internamente Faker::imageUrl() -- Unsplash
     * Source quedó deprecada en 2023) con una seed determinística por
     * producto, así correr el seeder de nuevo no vuelve a descargar ni
     * duplica archivos. Sin internet, cae a un placeholder SVG con la
     * paleta de la categoría (ver $palette) -- el seeder nunca debe fallar
     * por falta de red.
     */
    private function downloadRealImage(string $seed, string $categorySlug): string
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

        return $this->fallbackPlaceholder($seed, $categorySlug);
    }

    /**
     * Placeholder SVG con la paleta de la categoría -- solo para cuando
     * downloadRealImage() no tiene internet disponible.
     */
    private function fallbackPlaceholder(string $seed, string $categorySlug): string
    {
        $path = "products/{$seed}-placeholder.svg";

        if (! Storage::disk('public')->exists($path)) {
            $colors = $this->palette[$categorySlug] ?? ['bg' => '#6F4E37', 'fg' => '#F5E9DA'];

            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <rect width="800" height="800" fill="{$colors['bg']}"/>
  <circle cx="400" cy="400" r="270" fill="none" stroke="{$colors['fg']}" stroke-opacity="0.22" stroke-width="2"/>
  <text x="400" y="400" font-family="Arial, sans-serif" font-size="24" fill="{$colors['fg']}" text-anchor="middle" dominant-baseline="middle">Herrera</text>
  <text x="400" y="440" font-family="Arial, sans-serif" font-size="16" fill="{$colors['fg']}" fill-opacity="0.85" text-anchor="middle">sin conexión a internet</text>
</svg>
SVG;
            Storage::disk('public')->put($path, $svg);
        }

        return $path;
    }
}
