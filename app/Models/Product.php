<?php

namespace App\Models;

use App\Services\Inventory\StockService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasFactory;
    use HasTranslations;
    use Searchable;

    protected $guarded = [];
    protected $casts = [
        'images' => 'array',
        'is_active' => 'boolean',
        'variants' => 'array',
    ];

    // "name"/"description"/"features" viven como columna JSON {"es": "...", "en": "...'}
    // (HasTranslations agrega el cast 'array' solo, no lo dupliques en $casts).
    // "es" es el idioma fuente: todo producto se crea en español primero, "en"
    // es opcional -- el fallback a "es" cuando falta "en" se configura una sola
    // vez en AppServiceProvider::boot() (Translatable::fallback('es')), no acá.
    // La traducción es 100% manual (el admin escribe ambos idiomas directo en
    // el formulario, ver ProductResource) -- no hay traducción automática ni
    // integración con ninguna API externa a propósito.
    // "slug" NO es traducible a propósito: la URL del producto usa un único
    // slug en español bajo /es y /en (ver routes/web.php), igual que el resto
    // del sitio.
    public $translatable = ['name', 'description', 'features'];

    /**
     * Segunda capa de validación de precio > 0 y de porcentaje de descuento
     * dentro de [0, 100), para flujos que no pasan por el formulario de
     * Filament (seeders, tinker, comandos artisan, futuros imports). El
     * formulario ya valida esto en la UI -- este hook es el respaldo a
     * nivel de modelo.
     */
    protected static function booted(): void
    {
        static::saving(function (self $product) {
            if (!$product->hasVariants() && (float) $product->price <= 0) {
                throw new \InvalidArgumentException('El precio base debe ser mayor a S/ 0 cuando el producto no tiene variantes.');
            }

            foreach ($product->variants ?? [] as $variant) {
                if (array_key_exists('price', $variant) && (float) $variant['price'] <= 0) {
                    throw new \InvalidArgumentException('El precio de cada variante debe ser mayor a S/ 0.');
                }

                if (
                    ($variant['discount_type'] ?? null) === 'percentage'
                    && array_key_exists('discount_value', $variant)
                    && $variant['discount_value'] !== null
                ) {
                    if ((float) $variant['discount_value'] < 0) {
                        throw new \InvalidArgumentException('El porcentaje de descuento no puede ser negativo.');
                    }

                    if ((float) $variant['discount_value'] >= 100) {
                        throw new \InvalidArgumentException('El porcentaje de descuento debe ser menor a 100%.');
                    }
                }
            }

            if ($product->discount_type === 'percentage' && $product->discount_value !== null) {
                if ((float) $product->discount_value < 0) {
                    throw new \InvalidArgumentException('El porcentaje de descuento no puede ser negativo.');
                }

                if ((float) $product->discount_value >= 100) {
                    throw new \InvalidArgumentException('El porcentaje de descuento debe ser menor a 100%.');
                }
            }
        });

        // Crea (sin pisar) las filas de stock en 0 para cada variante × punto de
        // venta activo -- así un producto nuevo, o uno al que se le agrega una
        // presentación nueva, queda listo para recibir su primera "Entrada" de
        // stock sin que el admin tenga que crearla a mano. Ver StockService,
        // firstOrCreate() adentro no pisa saldos existentes.
        static::saved(function (self $product) {
            app(StockService::class)->initializeForProduct($product);
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Nombre del índice en el motor de búsqueda (Scout) -- ver
     * config/scout.php ("meilisearch.index-settings.products") para las
     * searchable/filterable/sortable attributes, y SearchController para el
     * consumo desde el buscador del navbar.
     */
    public function searchableAs(): string
    {
        return 'products';
    }

    /**
     * Solo se indexan productos activos -- evita que aparezcan en el
     * buscador productos despublicados desde Filament. shouldBeSearchable()
     * corre en cada save/delete (ver Searchable::searchIndexShouldBeUpdated
     * en el paquete), así que un producto que pasa a is_active=false se
     * remueve del índice automáticamente, sin necesidad de un job aparte.
     */
    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Documento indexado en Meilisearch. Trae todo lo que necesita la tarjeta
     * de resultado del buscador (imagen, precio, categoría) para no tener que
     * volver a golpear la base de datos por cada resultado -- el trade-off es
     * que un cambio de precio/imagen no se refleja en el buscador hasta el
     * próximo save() del producto (Scout reindexa automáticamente en cada
     * save, así que en la práctica es inmediato).
     *
     * "name"/"description" indexan el español (idioma fuente, siempre
     * completo); "name_en"/"description_en" el inglés cuando existe, para que
     * buscar en cualquiers de los dos idiomas encuentre el producto sin
     * depender del locale activo en el momento de indexar (ver
     * config/scout.php, ambos campos están en "searchableAttributes").
     */
    public function toSearchableArray(): array
    {
        $image = $this->image
            ?: (is_array($this->images) ? ($this->images[0] ?? null) : null);

        return [
            'id' => $this->id,
            'name' => $this->getTranslation('name', 'es'),
            'name_en' => $this->getTranslation('name', 'en'),
            'description' => $this->getTranslation('description', 'es'),
            'description_en' => $this->getTranslation('description', 'en'),
            'slug' => $this->slug,
            'price' => $this->catalogPriceInfo()['price'],
            'price_from' => $this->catalogPriceInfo()['from'],
            // Suma de stock en todos los puntos de venta (ver Stock/StockService).
            // Todavía no está en filterableAttributes/sortableAttributes de
            // config/scout.php -- exponerlo como filtro/orden del buscador público
            // es un scope aparte, no pedido junto con el módulo de inventario.
            'stock' => $this->totalStock(),
            'category' => $this->category?->getTranslation('name', 'es'),
            'category_id' => $this->category_id,
            'image_url' => $image ? asset('storage/' . $image) : asset('images/producto-cafe.png'),
            'is_active' => (bool) $this->is_active,
        ];
    }

    /**
     * Badges "Principales" (sobre la imagen) del catálogo Badge, máx. 2 -- ver
     * Badge::cssClass(). Relación propia (no reutilizar badges()) para que el
     * CheckboxList de Filament pueda sync() este grupo sin tocar el otro.
     * wherePivot/withPivotValue (no un where() sobre badges.group): sync() solo
     * respeta constraints sobre la propia pivote -- verificado empíricamente que
     * un where() sobre la tabla relacionada hace que sync() borre TODO, incluido
     * el otro grupo.
     */
    public function principalBadges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'product_badges')
            ->wherePivot('group', 'principal')
            ->withPivotValue('group', 'principal')
            ->orderBy('badges.sort_order');
    }

    /**
     * Badges "Secundarios" (debajo del precio), máx. 2. Ver principalBadges().
     */
    public function secundarioBadges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'product_badges')
            ->wherePivot('group', 'secundario')
            ->withPivotValue('group', 'secundario')
            ->orderBy('badges.sort_order');
    }

    public function hasVariants(): bool
    {
        return !empty($this->variants) && count($this->variants) > 0;
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Nombres de variante usados como clave de stock (ver Stock::variant_name).
     * [''] si el producto no tiene variantes -- una sola fila de stock "a nivel
     * producto" -- o el "name" de cada variante del JSON si sí tiene. Única
     * fuente de esta lista: StockService y las UIs de inventario la reutilizan
     * en vez de recorrer $this->variants cada uno por su cuenta.
     */
    public function variantNames(): array
    {
        if (!$this->hasVariants()) {
            return [''];
        }

        return array_map(fn (array $variant) => $variant['name'], $this->variants);
    }

    /**
     * Suma de stock en TODOS los puntos de venta y variantes -- usado para el
     * badge "Stock" del listado de productos en Filament y para el índice de
     * búsqueda (ver toSearchableArray()).
     */
    public function totalStock(): int
    {
        return (int) $this->stocks()->sum('quantity');
    }

    /**
     * Badge "Envío gratis" (secundario) presente en este producto -- activa la
     * promoción de envío gratuito del pedido completo (ver Checkout::promocionEnvioGratis()).
     * Se compara contra la traducción "es" porque el nombre del badge es
     * traducible y no tiene slug propio (ver Badge::$translatable).
     */
    public function tieneEnvioGratis(): bool
    {
        return $this->secundarioBadges->contains(
            fn (Badge $badge) => $badge->getTranslation('name', 'es') === 'Envío gratis'
        );
    }

    /**
     * Aplica un descuento fijo o porcentual a un precio, sin bajar de 0.
     */
    protected function calculateDiscountedPrice(float $price, ?string $type, $value): float
    {
        if (!$type || $value === null || $value === '') {
            return round($price, 2);
        }

        $value = (float) $value;
        $discounted = $type === 'percentage'
            ? $price - ($price * $value / 100)
            : $price - $value;

        return round(max($discounted, 0), 2);
    }

    /**
     * Precio efectivo del Precio Base -- solo tiene sentido cuando el producto NO
     * tiene variantes (con variantes, el precio vive en cada una, ver variantPriceInfo()).
     * Misma prioridad que variantPriceInfo(): el descuento general (discount_type/
     * discount_value) tiene efecto acá siempre que esté configurado.
     */
    public function basePriceInfo(): array
    {
        $original = (float) $this->price;

        if (!$this->hasVariants() && $this->discount_type && $this->discount_value !== null && $this->discount_value !== '') {
            $effective = $this->calculateDiscountedPrice($original, $this->discount_type, $this->discount_value);

            return [
                'original' => $original,
                'effective' => $effective,
                'has_discount' => $effective < $original,
            ];
        }

        // Fallback al campo legado "compare_at_price" (precio tachado manual sin cálculo).
        if (!empty($this->compare_at_price) && (float) $this->compare_at_price > $original) {
            return [
                'original' => (float) $this->compare_at_price,
                'effective' => $original,
                'has_discount' => true,
            ];
        }

        return ['original' => $original, 'effective' => $original, 'has_discount' => false];
    }

    /**
     * Precio efectivo de una presentación puntual. Prioridad:
     * 1) Descuento general del producto (discount_type/discount_value), si está activo --
     *    se aplica a TODAS las presentaciones por igual e ignora el descuento individual.
     * 2) Descuento propio de la variante (name/price/discount_type/discount_value), solo
     *    si no hay descuento general activo.
     * 3) Precio normal de la variante.
     */
    public function variantPriceInfo(array $variant): array
    {
        $original = (float) ($variant['price'] ?? 0);

        if ($this->discount_type && $this->discount_value !== null && $this->discount_value !== '') {
            $type = $this->discount_type;
            $value = $this->discount_value;
        } else {
            $type = $variant['discount_type'] ?? null;
            $value = $variant['discount_value'] ?? null;
        }

        $effective = $this->calculateDiscountedPrice($original, $type, $value);

        return [
            'original' => $original,
            'effective' => $effective,
            'has_discount' => $effective < $original,
        ];
    }

    /**
     * Precio a mostrar en tarjetas/carruseles/detalle antes de elegir presentación.
     * Si las presentaciones terminan en precios finales distintos, indica que debe
     * mostrarse "Desde {price}" en vez de un precio único.
     */
    public function catalogPriceInfo(): array
    {
        if (!$this->hasVariants()) {
            $info = $this->basePriceInfo();

            return [
                'from' => false,
                'price' => $info['effective'],
                'original' => $info['has_discount'] ? $info['original'] : null,
            ];
        }

        $variantInfos = array_map(fn (array $variant) => $this->variantPriceInfo($variant), $this->variants);
        $effectivePrices = array_map(fn (array $info) => $info['effective'], $variantInfos);

        $min = min($effectivePrices);
        $max = max($effectivePrices);

        if (round($min, 2) !== round($max, 2)) {
            return ['from' => true, 'price' => $min, 'original' => null];
        }

        $first = $variantInfos[0];

        return [
            'from' => false,
            'price' => $first['effective'],
            'original' => $first['has_discount'] ? $first['original'] : null,
        ];
    }

    /**
     * % de descuento redondeado dado un precio original y uno con descuento.
     * Misma fórmula en toda la app: tarjeta, carruseles y detalle de producto.
     */
    public static function discountPercent(float $original, float $effective): int
    {
        if ($original <= 0) {
            return 0;
        }

        return (int) round((($original - $effective) / $original) * 100);
    }

    /**
     * Todo lo que necesita el modal de vista rápida (variant-picker.blade.php)
     * para renderizarse 100% en el cliente (Alpine), sin volver a golpear al
     * servidor -- ver product-add-circle.blade.php, que ya tiene este modelo
     * cargado (con badges) al armar la card del grid, y despacha esto como
     * payload de un evento de window puro (NO Livewire.dispatch, eso seguiría
     * significando un viaje al servidor). Todo el cálculo de negocio
     * (variantPriceInfo, catalogPriceInfo, discountPercent, orden/clase CSS de
     * badges) se resuelve ACÁ, una sola vez, en PHP -- el JS del modal solo
     * muestra estos campos ya resueltos, no reimplementa esta lógica.
     */
    public function quickViewPayload(): array
    {
        $images = [];
        if (!empty($this->image)) {
            $images[] = asset('storage/' . $this->image);
        }
        if (!empty($this->images) && is_array($this->images)) {
            foreach ($this->images as $galleryImg) {
                $images[] = asset('storage/' . $galleryImg);
            }
        }
        if (empty($images)) {
            $images[] = asset('images/producto-cafe.png');
        }

        $mapBadge = fn (Badge $badge) => ['name' => $badge->name, 'cssClass' => $badge->cssClass()];

        // session('cart') es la MISMA fuente de verdad que ya usa todo el
        // carrito (ver CLAUDE.md) -- se lee directo acá, no se duplica en
        // ningún estado paralelo, para que cada tarjeta de presentación del
        // modal pueda mostrar cuánto de ESA variante puntual ya tiene el
        // cliente agregado (mismo formato de clave "{id}-{variante sin
        // espacios}" que arma VariantPicker::cartId()).
        $cart = session('cart', []);

        $variants = array_map(function (array $variant) use ($cart) {
            $info = $this->variantPriceInfo($variant);
            $cartId = $this->id . '-' . str_replace(' ', '', $variant['name']);

            return [
                'name' => $variant['name'],
                'effective' => $info['effective'],
                'original' => $info['original'],
                'hasDiscount' => $info['has_discount'],
                'discountPercent' => $info['has_discount']
                    ? static::discountPercent($info['original'], $info['effective'])
                    : 0,
                'qtyInCart' => (int) ($cart[$cartId]['qty'] ?? 0),
            ];
        }, $this->variants ?? []);

        $catalog = $this->catalogPriceInfo();

        return [
            'id' => $this->id,
            'brand' => $this->brand,
            'name' => $this->name,
            // Mismo recorte que product-buybox-core.blade.php (Str::limit 160,
            // sin HTML) -- se resuelve acá para no reimplementar strip_tags/
            // limit en JS.
            'descriptionShort' => $this->description
                ? \Illuminate\Support\Str::limit(strip_tags($this->description), 160)
                : null,
            'images' => $images,
            'principalBadges' => $this->principalBadges->map($mapBadge)->values()->all(),
            'secundarioBadges' => static::sortBadgesForDisplay($this->secundarioBadges)->take(2)->map($mapBadge)->values()->all(),
            'hasVariants' => $this->hasVariants(),
            'variants' => $variants,
            'catalogFrom' => $catalog['from'],
            'catalogPrice' => $catalog['price'],
        ];
    }

    /**
     * Alias fino sobre Badge::sortForDisplay() -- evita importar la clase
     * Badge en el archivo que llama quickViewPayload() solo para esto.
     */
    protected static function sortBadgesForDisplay($badges)
    {
        return Badge::sortForDisplay($badges);
    }
}