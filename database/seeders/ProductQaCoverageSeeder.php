<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\Category;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Services\Inventory\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cobertura de QA (boundary-value analysis) de las reglas reales de
 * validación de ProductResource + Product::booted(), no del catálogo de
 * negocio (eso es ProductSeeder) ni de casos de layout/XSS (eso es
 * TestEdgeCaseProductSeeder). Cada método cubre UNA combinación de reglas:
 *
 * - Campo obligatorio vs. opcional: brand, name.es, category_id, price e
 *   image son ->required() en ProductResource -- todo lo demás
 *   (name.en, description, features, variants, images/galería, badges,
 *   discount_type/value/scope) es opcional y se deja explícitamente null en
 *   el caso "solo obligatorios".
 * - "price" y "variants.*.price" son ->minValue(0.01) -- 0 o negativo lo
 *   rechaza el form Y Product::booted() (segunda capa a nivel modelo).
 * - "discount_value" porcentual (general o por variante) es ->maxValue(99.99)
 *   -- 100% o más lo rechaza Product::booted() (>= 100 explota).
 * - "discount_value" fijo (general) es ->maxValue(precio más bajo - 0.01)
 *   (ver ProductResource::minApplicablePrice()) -- fijo por variante es
 *   ->maxValue(precio de esa variante - 0.01).
 * - "images" (galería) es opcional -- FileUpload::make('image') (principal)
 *   SÍ es ->required(), así que a diferencia de TestEdgeCaseProductSeeder
 *   (que sí prueba layout sin imagen principal) acá TODOS los productos
 *   llevan foto principal real descargada; lo que varía es si tienen
 *   galería o no.
 * - Stock: no es un campo de ProductResource (vive en "stocks", gestionado
 *   por StockService/StockResource, ver StocksRelationManager), pero se
 *   cubre igual acá porque cada producto nuevo nace con una fila en 0 por
 *   cada punto de venta activo × variante (Product::booted() -> saved ->
 *   StockService::initializeForProduct()) -- "sin stock" es literalmente el
 *   estado por defecto, no hace falta ninguna llamada extra; "con stock" sí
 *   requiere una "entrada" explícita vía StockService::adjust() (única
 *   puerta de entrada del inventario, ver su docblock -- nunca se escribe
 *   "stocks"/"stock_movements" directo).
 *
 * Idempotente y NO destructivo: usa updateOrCreate() por slug único
 * ("qa-...") -- correrlo varias veces actualiza sus propios 9+ productos de
 * prueba, nunca trunca ni borra nada preexistente en "products" (el catálogo
 * real de ProductSeeder, o cualquier otro producto, quedan intactos).
 *
 * No registrado en DatabaseSeeder -- correr a mano con:
 *   php artisan db:seed --class=ProductQaCoverageSeeder
 * Requiere que CategorySeeder, BadgeSeeder y PickupPointSeeder ya hayan
 * corrido (sin puntos de venta activos, los productos igual se crean, solo
 * quedan sin stock cargado -- ver seedStock()).
 * Limpiar después (slug, no name -- "name" es JSON traducible):
 *   Product::where('slug', 'like', 'qa-%')->delete();
 */
class ProductQaCoverageSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::where('slug', 'cafe')->first();

        if (! $category) {
            $this->command?->warn('ProductQaCoverageSeeder: no existe la categoría "cafe" -- corre CategorySeeder primero.');

            return;
        }

        // "name" es JSON traducible ({"es": "..."}) -- un whereIn('name', [...])
        // plano compara contra el texto crudo del JSON y nunca matchea nada
        // (mismo bug ya presente en ProductSeeder.php/TestEdgeCaseProductSeeder.php,
        // fuera de alcance tocar acá). where('name->es', ...) sí compara contra
        // el valor real del idioma español (mismo mecanismo que usa
        // HasTranslations::scopeWhereJsonContainsLocale() internamente --
        // no se usa ese scope directo porque no tiene variante orWhere...()).
        $principalBadgeIds = Badge::where('group', 'principal')
            ->where(fn ($q) => $q->where('name->es', 'Nuevo')->orWhere('name->es', 'Recomendado'))
            ->pluck('id');

        $secundarioBadgeIds = Badge::where('group', 'secundario')
            ->where(fn ($q) => $q->where('name->es', 'Envío gratis')->orWhere('name->es', 'Garantía de 1 año'))
            ->pluck('id');

        $pickupPoints = PickupPoint::where('active', true)->get();
        $headquarters = $pickupPoints->firstWhere('is_headquarters', true) ?? $pickupPoints->first();

        if (! $headquarters) {
            $this->command?->warn('ProductQaCoverageSeeder: no hay puntos de venta activos -- corre PickupPointSeeder primero. Los productos se crean igual, pero todos quedan sin stock cargado (0 en todos, por defecto -- no es un error).');
        }

        // -- 0 variantes --
        $soloObligatorios = $this->caseOnlyRequiredFields($category);
        $this->seedStock($soloObligatorios, ['' => 0], $headquarters); // Sin stock a propósito (ver docblock de esta variable/caso).

        $precioMinimo = $this->caseMinBoundaryPrice($category);
        $this->seedStock($precioMinimo, ['' => 50], $headquarters); // Con stock alto.

        $simple = $this->caseSimpleNoVariants($category);
        $this->seedStock($simple, ['' => 3], $headquarters); // Con stock BAJO (< Stock::low_stock_threshold=5 y < Product::LOW_STOCK_THRESHOLD=6) -- dispara el badge/alerta de "pocas unidades".

        // -- 1 variante --
        $unaVariante = $this->caseSingleVariantNoDiscount($category);
        $this->seedStock($unaVariante, ['250 gr' => 20], $headquarters); // Con stock normal.

        $unaVariantePct = $this->caseSingleVariantPercentageDiscountAtLimit($category);
        $this->seedStock($unaVariantePct, ['250 gr' => 0], $headquarters); // Sin stock -- única variante agotada = producto agotado (ver Product::isOutOfStock()).

        $unaVarianteFija = $this->caseSingleVariantFixedDiscountAtLimit($category);
        $this->seedStock($unaVarianteFija, ['500 gr' => 4], $headquarters); // Con stock bajo.

        // -- 0 y 3 variantes (descuentos generales al límite) --
        $descuentoPct = $this->caseGeneralPercentageDiscountAtLimit($category);
        $this->seedStock($descuentoPct, ['' => 15], $headquarters);

        $descuentoFijoMultiple = $this->caseGeneralFixedDiscountAtLimitMultipleVariants($category);
        // Mezcla a propósito: una variante agotada y dos con stock -- cubre la
        // regla de negocio de Product::isOutOfStock() con variantes: el
        // producto NO se marca "Agotado" a menos que TODAS lo estén (acá
        // "500 gr" y "1 kg" siguen siendo comprables aunque "250 gr" no).
        $this->seedStock($descuentoFijoMultiple, ['250 gr' => 0, '500 gr' => 8, '1 kg' => 30], $headquarters);

        // -- 8 variantes (máxima capacidad) --
        $maximo = $this->caseMaxCapacityEightVariants($category, $principalBadgeIds, $secundarioBadgeIds);
        $this->seedStock($maximo, [
            '100 gr' => 0,                     // Agotada.
            '250 gr' => 4,                      // Baja.
            '500 gr' => 40,                     // Alta.
            '1 kg' => 0,                         // Agotada.
            '2 kg' => 12,                        // Normal.
            '5 kg (saco)' => 2,                  // Baja.
            '10 kg (saco mayorista)' => 60,      // Alta.
            '25 kg (saco industrial)' => 5,      // Baja (justo en el umbral de Stock::low_stock_threshold).
        ], $headquarters);

        // -- Casos de stock dedicados, con nombre explícito para ubicarlos
        //    fácil en el panel sin tener que inspeccionar cada producto de
        //    arriba --
        $agotado = $this->caseOutOfStockDedicated($category);
        $this->seedStock($agotado, ['250 gr' => 0], $headquarters); // Explícito, aunque ya nace en 0 -- documenta la intención.

        $multiPunto = $this->caseMultiPickupPointStock($category);
        $this->seedStockAcrossPickupPoints($multiPunto, '250 gr', $pickupPoints);
    }

    /**
     * Bullet "solo los campos estrictamente obligatorios": brand, name.es,
     * category_id, price, image -- el resto queda explícitamente null/vacío.
     * También sirve como caso "0 variantes" (variants = []).
     */
    private function caseOnlyRequiredFields(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Solo Campos Obligatorios')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Solo Campos Obligatorios'],
                'brand' => 'Herrera',
                'description' => null,
                'features' => null,
                'price' => 18.00,
                'variants' => [],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'compare_at_price' => null,
                'image' => $this->downloadRealImage('qa-solo-obligatorios'),
                'images' => null,
            ]
        );
    }

    /**
     * "price" en su mínimo permitido exacto (0.01) -- un centavo menos (0.00
     * o negativo) ya lo rechaza tanto el form como Product::booted().
     */
    private function caseMinBoundaryPrice(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Precio Base En El Limite Minimo')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Precio Base En El Límite Mínimo', 'en' => 'QA - Base Price At The Minimum Boundary'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Precio base fijado exactamente en S/ 0.01, el mínimo permitido por la validación (minValue). Sin variantes -- este es el precio real de venta.'],
                'features' => ['es' => ['Uso' => 'Prueba de límite de precio']],
                'price' => 0.01,
                'variants' => [],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-precio-minimo'),
                'images' => null,
            ]
        );
    }

    /**
     * Bullet "productos simples (cero variantes)" -- caso realista y
     * "normal" (no un boundary extremo como los dos de arriba), con
     * descripción/características típicas de un producto de café a granel.
     */
    private function caseSimpleNoVariants(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Producto Simple Sin Variantes')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'Café Herrera Molido a Granel', 'en' => 'Herrera Ground Coffee (Bulk)'],
                'brand' => 'Herrera',
                'description' => [
                    'es' => '<p>Café molido a granel, tueste medio, ideal para cafetera de filtro. Precio único sin presentaciones -- se vende por el precio base del producto.</p>',
                    'en' => '<p>Bulk ground coffee, medium roast, ideal for filter coffee makers. Single price with no size options.</p>',
                ],
                'features' => [
                    'es' => ['Molienda' => 'Media', 'Origen' => 'Chanchamayo, Junín', 'Tueste' => 'Medio'],
                    'en' => ['Grind' => 'Medium', 'Origin' => 'Chanchamayo, Junín', 'Roast' => 'Medium'],
                ],
                'price' => 22.90,
                'variants' => [],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-simple-sin-variantes'),
                'images' => $this->downloadGallery('qa-simple-sin-variantes-galeria', 2),
            ]
        );
    }

    /**
     * Bullet "exactamente 1 variante", caso base sin ningún descuento.
     */
    private function caseSingleVariantNoDiscount(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Una Variante Sin Descuento')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Una Variante Sin Descuento'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Producto con exactamente una presentación registrada, sin ningún descuento (ni general ni individual).'],
                'features' => ['es' => ['Presentación' => 'Única']],
                'price' => 10.00, // Ignorado en pantalla porque hay variantes, pero sigue siendo obligatorio en el form.
                'variants' => [
                    ['name' => '250 gr', 'price' => 25.00],
                ],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-una-variante-sin-descuento'),
                'images' => null,
            ]
        );
    }

    /**
     * "1 variante" + descuento INDIVIDUAL porcentual en su límite exacto
     * (99.99%) -- 100% o más lo rechaza Product::booted().
     */
    private function caseSingleVariantPercentageDiscountAtLimit(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Una Variante Descuento Porcentual Limite')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Una Variante, Descuento % en el Límite'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Una sola presentación con descuento individual porcentual de 99.99% -- el máximo permitido (100% ya lo rechaza el modelo).'],
                'features' => null,
                'price' => 10.00,
                'variants' => [
                    ['name' => '250 gr', 'price' => 30.00, 'discount_type' => 'percentage', 'discount_value' => 99.99],
                ],
                'is_active' => true,
                'discount_type' => null, // Sin descuento general -- así el individual de la variante sí aplica (ver Product::variantPriceInfo()).
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-una-variante-descuento-pct-limite'),
                'images' => null,
            ]
        );
    }

    /**
     * "1 variante" + descuento INDIVIDUAL fijo en su límite exacto
     * (precio de la variante - 0.01) -- igual o mayor al precio dejaría el
     * precio efectivo en S/ 0 o negativo (ver minApplicablePrice() en
     * ProductResource, misma lógica aplicada a nivel de variante).
     */
    private function caseSingleVariantFixedDiscountAtLimit(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Una Variante Descuento Fijo Limite')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Una Variante, Descuento Fijo en el Límite'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Una sola presentación (S/ 50.00) con descuento individual fijo de S/ 49.99 -- un centavo por debajo del precio, el máximo permitido.'],
                'features' => null,
                'price' => 10.00,
                'variants' => [
                    ['name' => '500 gr', 'price' => 50.00, 'discount_type' => 'fixed', 'discount_value' => 49.99],
                ],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-una-variante-descuento-fijo-limite'),
                'images' => null,
            ]
        );
    }

    /**
     * Descuento GENERAL porcentual en su límite exacto (99.99%), sin
     * variantes -- aplica sobre el precio base.
     */
    private function caseGeneralPercentageDiscountAtLimit(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Descuento General Porcentual Limite')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Descuento General % en el Límite'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Descuento general porcentual de 99.99% sobre el precio base (sin variantes) -- el precio efectivo queda en centavos, sin llegar a S/ 0.'],
                'features' => null,
                'price' => 40.00,
                'variants' => [],
                'is_active' => true,
                'discount_type' => 'percentage',
                'discount_value' => 99.99,
                'discount_scope' => 'base',
                'image' => $this->downloadRealImage('qa-descuento-general-pct-limite'),
                'images' => null,
            ]
        );
    }

    /**
     * Descuento GENERAL fijo en su límite exacto, con MÚLTIPLES variantes --
     * el tope depende de la presentación más barata de las tres (S/ 20.00),
     * no de la más cara: máximo permitido = 20.00 - 0.01 = 19.99 (ver
     * ProductResource::minApplicablePrice()). Sirve además como segundo caso
     * de "múltiples variantes" (3), aparte del de 8 combinadas.
     */
    private function caseGeneralFixedDiscountAtLimitMultipleVariants(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Descuento General Fijo Limite Multiples Variantes')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Descuento General Fijo en el Límite (3 Variantes)'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Descuento general fijo de S/ 19.99 -- un centavo por debajo de la presentación más barata (S/ 20.00), el máximo permitido. Aplica por igual a las 3 presentaciones.'],
                'features' => null,
                'price' => 10.00,
                'variants' => [
                    ['name' => '250 gr', 'price' => 20.00],
                    ['name' => '500 gr', 'price' => 38.00],
                    ['name' => '1 kg', 'price' => 70.00],
                ],
                'is_active' => true,
                'discount_type' => 'fixed',
                'discount_value' => 19.99,
                'discount_scope' => 'all_variants',
                'image' => $this->downloadRealImage('qa-descuento-general-fijo-limite'),
                'images' => null,
            ]
        );
    }

    /**
     * Bullets "todos los campos llenos al máximo" + "múltiples variantes (8
     * combinadas)" en un solo producto: nombre/marca/descripción/features en
     * ambos idiomas, 8 presentaciones (cada una con su propio descuento
     * individual también lleno, aunque el general las pise en pantalla --
     * ambos son válidos de forma independiente), descuento general en su
     * límite, galería de 6 fotos, 2 badges principales + 2 secundarios (el
     * máximo de ->maxItems(2) en ambos), y compare_at_price relleno (columna
     * legada que existe en la tabla pero ya NO se expone en ProductResource
     * -- se incluye igual para dejar la fila 100% llena a nivel de base de
     * datos, no solo de formulario).
     *
     * No hay ->maxLength() explícito en brand/name/description/features en
     * ProductResource (el límite real es el tamaño de columna JSON/text de
     * la BD, sin tope práctico) -- "al máximo de su capacidad" se interpreta
     * acá como contenido largo y realista en TODOS los campos opcionales,
     * más los límites NUMÉRICOS que sí son explícitos (99.99% de descuento,
     * 8 variantes, 2+2 badges).
     */
    private function caseMaxCapacityEightVariants(Category $category, $principalBadgeIds, $secundarioBadgeIds): Product
    {
        $variantDefinitions = [
            ['name' => '100 gr', 'price' => 15.00],
            ['name' => '250 gr', 'price' => 32.00],
            ['name' => '500 gr', 'price' => 58.00],
            ['name' => '1 kg', 'price' => 105.00],
            ['name' => '2 kg', 'price' => 195.00],
            ['name' => '5 kg (saco)', 'price' => 450.00],
            ['name' => '10 kg (saco mayorista)', 'price' => 850.00],
            ['name' => '25 kg (saco industrial)', 'price' => 1950.00],
        ];

        // Cada variante lleva SU PROPIO descuento individual también al
        // límite, alternando fijo/porcentual -- inerte en pantalla mientras
        // el descuento general esté activo (ver Product::variantPriceInfo(),
        // el general siempre gana), pero es una combinación de datos
        // igualmente válida y vale la pena dejarla poblada para la prueba de
        // "todos los campos llenos".
        $variants = [];
        foreach ($variantDefinitions as $i => $variant) {
            $variants[] = $i % 2 === 0
                ? [...$variant, 'discount_type' => 'fixed', 'discount_value' => round($variant['price'] - 0.01, 2)]
                : [...$variant, 'discount_type' => 'percentage', 'discount_value' => 99.99];
        }

        $product = Product::updateOrCreate(
            ['slug' => Str::slug('QA - Catalogo Maximo 8 Variantes')],
            [
                'category_id' => $category->id,
                'name' => [
                    'es' => 'QA - Café Herrera Reserva Especial de Altura Extrema | Selección de Catación 2026, Lote Trazable con 8 Presentaciones Disponibles de 100 Gramos a 25 Kilos',
                    'en' => 'QA - Herrera Special Reserve Extreme-Altitude Coffee | 2026 Cupping Selection, Traceable Lot with 8 Available Sizes From 100g to 25kg',
                ],
                'brand' => 'Herrera Reserva Especial de la Selva Central del Perú',
                'description' => [
                    'es' => '<p><strong>Lote de altura extrema (1850 msnm)</strong>, cosecha 2026, seleccionado a mano grano por grano. Este es el producto de prueba con TODOS los campos opcionales llenos, incluyendo las 8 presentaciones combinadas de peso disponibles.</p>'
                        .'<ul><li>Notas de cata: chocolate amargo, frutos rojos, panela, final prolongado.</li>'
                        .'<li>Proceso honey con secado en camas africanas durante 21 días.</li>'
                        .'<li>Certificación orgánica y de comercio justo verificada.</li>'
                        .'<li>Trazabilidad completa hasta la parcela de origen en Chanchamayo, Junín.</li></ul>'
                        .'<p>Disponible desde presentaciones pequeñas de 100 gramos para consumo doméstico hasta sacos industriales de 25 kilos para cafeterías y tostadores mayoristas.</p>',
                    'en' => '<p><strong>Extreme-altitude lot (1850 masl)</strong>, 2026 harvest, hand-picked bean by bean. This is the QA test product with every optional field populated, including all 8 combined weight presentations.</p>'
                        .'<ul><li>Cupping notes: dark chocolate, red berries, panela, long finish.</li>'
                        .'<li>Honey process with 21-day African bed drying.</li>'
                        .'<li>Verified organic and fair-trade certification.</li>'
                        .'<li>Full traceability down to the origin plot in Chanchamayo, Junín.</li></ul>'
                        .'<p>Available from small 100-gram bags for home use up to 25kg industrial sacks for cafés and wholesale roasters.</p>',
                ],
                'features' => [
                    'es' => [
                        'Altitud' => '1850 msnm',
                        'Variedad' => 'Typica, Bourbon, Caturra, Geisha',
                        'Proceso' => 'Honey, secado en camas africanas',
                        'Tueste' => 'Medio a medio-oscuro, a pedido',
                        'Puntaje SCA' => '88.5',
                        'Certificación' => 'Orgánico, Comercio Justo',
                        'Cosecha' => '2026 (mayo - agosto)',
                        'Perfil de taza' => 'Chocolate amargo, frutos rojos, panela',
                    ],
                    'en' => [
                        'Altitude' => '1850 masl',
                        'Variety' => 'Typica, Bourbon, Caturra, Geisha',
                        'Process' => 'Honey, African bed drying',
                        'Roast' => 'Medium to medium-dark, made to order',
                        'SCA Score' => '88.5',
                        'Certification' => 'Organic, Fair Trade',
                        'Harvest' => '2026 (May - August)',
                        'Cupping profile' => 'Dark chocolate, red berries, panela',
                    ],
                ],
                'price' => 15.00, // Obligatorio en el form aunque se ignore en pantalla al haber variantes.
                'variants' => $variants,
                'is_active' => true,
                'discount_type' => 'percentage',
                'discount_value' => 99.99, // Límite máximo permitido para el descuento general.
                'discount_scope' => 'all_variants',
                'compare_at_price' => 130.00, // Columna legada (ya no editable desde Filament), rellenada solo para dejar la fila al 100% en BD.
                'image' => $this->downloadRealImage('qa-catalogo-maximo-principal'),
                'images' => $this->downloadGallery('qa-catalogo-maximo-galeria', 6),
            ]
        );

        $product->principalBadges()->sync($principalBadgeIds);
        $product->secundarioBadges()->sync($secundarioBadgeIds);

        return $product;
    }

    /**
     * Caso de stock dedicado, con nombre explícito ("Agotado") para
     * encontrarlo fácil en el listado del panel sin tener que abrir la
     * pestaña de Stock de cada producto -- funcionalmente redundante con
     * varios de arriba (que también dejan alguna variante en 0), pero ese es
     * justo el punto: un QA que busca "el producto agotado" no debería tener
     * que adivinar cuál de los nueve de arriba es.
     */
    private function caseOutOfStockDedicated(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Producto Sin Stock Agotado')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Producto Sin Stock (Agotado)'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Producto deliberadamente sin stock (0 unidades en todos los puntos de venta) -- prueba el badge "Agotado" automático (ver Product::principalBadgesParaListado()) y que no se pueda agregar al carrito.'],
                'features' => null,
                'price' => 10.00,
                'variants' => [
                    ['name' => '250 gr', 'price' => 22.00],
                ],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-sin-stock-agotado'),
                'images' => null,
            ]
        );
    }

    /**
     * Caso de stock dedicado: MISMA variante con cantidades distintas en
     * cada punto de venta activo (no un único número "de stock" -- el
     * inventario real es por producto+variante+punto de venta, ver Stock).
     * Prueba availableQuantity() con $pickupPoint explícito (chequeo "duro"
     * de Checkout, stock de un solo local) contra el chequeo "suave" sin
     * $pickupPoint (suma de todos, usado en /carrito) dando resultados
     * distintos a propósito.
     */
    private function caseMultiPickupPointStock(Category $category): Product
    {
        return Product::updateOrCreate(
            ['slug' => Str::slug('QA - Stock Distinto Por Punto De Venta')],
            [
                'category_id' => $category->id,
                'name' => ['es' => 'QA - Stock Distinto Por Punto De Venta'],
                'brand' => 'Herrera',
                'description' => ['es' => 'Misma presentación con cantidades distintas en cada punto de venta activo (una incluso en 0) -- prueba que el chequeo de stock "por local" (retiro en tienda) y el chequeo agregado (todos los locales, usado en /carrito) den resultados distintos según el caso.'],
                'features' => null,
                'price' => 10.00,
                'variants' => [
                    ['name' => '250 gr', 'price' => 24.00],
                ],
                'is_active' => true,
                'discount_type' => null,
                'discount_value' => null,
                'discount_scope' => null,
                'image' => $this->downloadRealImage('qa-stock-multi-punto'),
                'images' => null,
            ]
        );
    }

    /**
     * Registra una "entrada" de stock (StockService::adjust()) por cada
     * variante indicada, en UN solo punto de venta -- $quantitiesByVariant es
     * ['nombre de variante o "" si no tiene' => cantidad]. Cantidad 0 se
     * salta a propósito: el producto YA nace en 0 en cada punto de venta
     * activo (ver Product::booted() -> StockService::initializeForProduct()),
     * así que "sin stock" no requiere ningún movimiento, solo no tocar nada.
     */
    private function seedStock(Product $product, array $quantitiesByVariant, ?PickupPoint $pickupPoint): void
    {
        if (! $pickupPoint) {
            return; // Sin punto de venta activo -- no hay dónde registrar la entrada (ver warning en run()).
        }

        $stockService = app(StockService::class);

        foreach ($quantitiesByVariant as $variantName => $quantity) {
            if ($quantity <= 0) {
                continue;
            }

            $stockService->adjust(
                product: $product,
                pickupPoint: $pickupPoint,
                variantName: $variantName,
                delta: $quantity,
                type: 'entrada',
                reason: 'Carga inicial de datos de prueba (ProductQaCoverageSeeder).',
            );
        }
    }

    /**
     * Variante de seedStock() para UNA sola variante repartida en VARIOS
     * puntos de venta con cantidades distintas -- usado por
     * caseMultiPickupPointStock(). El primer punto activo se deja en 0 a
     * propósito (sin llamar a adjust()) para tener también un "agotado en
     * este local puntual, pero disponible en otros" dentro del mismo caso.
     */
    private function seedStockAcrossPickupPoints(Product $product, string $variantName, Collection $pickupPoints): void
    {
        if ($pickupPoints->isEmpty()) {
            return;
        }

        $stockService = app(StockService::class);
        $quantities = [0, 15, 40, 5, 100]; // Repetido/truncado cíclicamente si hay más o menos de 5 puntos activos.

        foreach ($pickupPoints->values() as $i => $pickupPoint) {
            $quantity = $quantities[$i % count($quantities)];

            if ($quantity <= 0) {
                continue; // Ese local queda en 0 (default) a propósito.
            }

            $stockService->adjust(
                product: $product,
                pickupPoint: $pickupPoint,
                variantName: $variantName,
                delta: $quantity,
                type: 'entrada',
                reason: 'Carga inicial de datos de prueba (ProductQaCoverageSeeder) -- stock distinto por punto de venta.',
            );
        }
    }

    /**
     * "image" (foto principal) es ->required() en ProductResource -- por eso
     * NINGÚN caso de este seeder queda sin ella, a diferencia de "images"
     * (galería) que sí es opcional. Descarga una foto real de prueba desde
     * Lorem Picsum (el mismo servicio que usa internamente Faker::imageUrl()
     * -- Unsplash Source, la alternativa mencionada en el pedido, quedó
     * deprecada en 2023) usando una seed determinística por producto para
     * que correr el seeder dos veces no vuelva a descargar ni duplique
     * archivos. Si no hay internet, cae a un placeholder SVG generado en el
     * momento -- el seeder nunca debe fallar por falta de red.
     */
    private function downloadRealImage(string $seed): string
    {
        $path = "products/qa/{$seed}.jpg";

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

    /**
     * $count fotos reales para la galería opcional ("images"), cada una con
     * su propia seed determinística (misma lógica/fallback que downloadRealImage()).
     */
    private function downloadGallery(string $seedPrefix, int $count): array
    {
        $paths = [];

        for ($i = 1; $i <= $count; $i++) {
            $paths[] = $this->downloadRealImage("{$seedPrefix}-{$i}");
        }

        return $paths;
    }

    /**
     * Placeholder SVG generado en el momento -- mismo patrón que ProductSeeder,
     * solo para cuando downloadRealImage() no tiene internet disponible.
     */
    private function fallbackPlaceholder(string $seed): string
    {
        $path = "products/qa/{$seed}-placeholder.svg";

        if (! Storage::disk('public')->exists($path)) {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <rect width="800" height="800" fill="#6F4E37"/>
  <text x="400" y="380" font-family="Arial, sans-serif" font-size="42" fill="#F5E9DA" text-anchor="middle" dominant-baseline="middle">QA</text>
  <text x="400" y="430" font-family="Arial, sans-serif" font-size="20" fill="#F5E9DA" fill-opacity="0.85" text-anchor="middle">sin conexión a internet</text>
</svg>
SVG;
            Storage::disk('public')->put($path, $svg);
        }

        return $path;
    }
}
