<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Paleta por categoría, usada solo para generar las fotos placeholder
     * (SVG) de este seeder -- no hay fotografía real que restaurar, así que
     * se genera un marcador visual consistente por categoría en vez de dejar
     * el catálogo sin imagen.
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
                'principal' => ['Últimas unidades', 'Lanzamiento'],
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
                'principal' => ['Últimas unidades', 'Favorito'],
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
                'description' => 'Miel de abeja silvestre con trozo de panal natural incluido.',
                'features' => ['Presentación' => 'Frasco de vidrio'],
                'variants' => [],
                'price' => 30,
                'principal' => [],
                'secundario' => ['Artesanal'],
            ],
        ];

        foreach ($products as $data) {
            $category = $categories[$data['category']];
            $colors = $this->palette[$data['category']];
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
                    'image' => $this->placeholderImage($slug . '-main', $data['name'], $data['brand'], $colors),
                    'images' => [
                        $this->placeholderImage($slug . '-gallery-1', $data['name'], $data['brand'], $colors),
                    ],
                ]
            );

            if (! empty($data['principal'])) {
                $ids = \App\Models\Badge::where('group', 'principal')->whereIn('name', $data['principal'])->pluck('id');
                $product->principalBadges()->sync($ids);
            }

            if (! empty($data['secundario'])) {
                $ids = \App\Models\Badge::where('group', 'secundario')->whereIn('name', $data['secundario'])->pluck('id');
                $product->secundarioBadges()->sync($ids);
            }
        }
    }

    /**
     * Genera una foto placeholder (SVG) con el nombre del producto -- no hay
     * GD/Imagick disponible en este entorno y no hay fotografía real que
     * restaurar, así que esto deja el catálogo con una imagen consistente
     * por categoría en vez de un ícono roto.
     */
    private function placeholderImage(string $filename, string $title, string $subtitle, array $colors): string
    {
        $lines = $this->wrapText($title, 20);
        $tspans = '';
        $startDy = -((count($lines) - 1) * 23);

        foreach ($lines as $i => $line) {
            $dy = $i === 0 ? $startDy : 46;
            $tspans .= sprintf(
                '<tspan x="400" dy="%d">%s</tspan>',
                $dy,
                htmlspecialchars($line, ENT_XML1)
            );
        }

        $bg = $colors['bg'];
        $fg = $colors['fg'];
        $subtitleUpper = htmlspecialchars(mb_strtoupper($subtitle), ENT_XML1);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <rect width="800" height="800" fill="{$bg}"/>
  <circle cx="400" cy="400" r="270" fill="none" stroke="{$fg}" stroke-opacity="0.22" stroke-width="2"/>
  <circle cx="400" cy="400" r="210" fill="none" stroke="{$fg}" stroke-opacity="0.14" stroke-width="2"/>
  <text x="400" y="400" font-family="Georgia, 'Times New Roman', serif" font-size="38" fill="{$fg}" text-anchor="middle">{$tspans}</text>
  <text x="400" y="470" font-family="Arial, sans-serif" font-size="18" letter-spacing="4" fill="{$fg}" fill-opacity="0.85" text-anchor="middle">{$subtitleUpper}</text>
</svg>
SVG;

        $path = 'products/' . $filename . '.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    /**
     * Envuelve texto en máximo 3 líneas por ancho aproximado de caracteres,
     * cortando por palabra completa.
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = trim($current . ' ' . $word);
            if (mb_strlen($candidate) > $maxChars && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return array_slice($lines, 0, 3);
    }
}
