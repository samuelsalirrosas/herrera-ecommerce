<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasFactory;
    use HasTranslations;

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
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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

}