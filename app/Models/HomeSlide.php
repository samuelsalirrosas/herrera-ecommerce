<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * Slide del carrusel principal (hero) de la Home. Primer módulo de la sección
 * "Contenido" del panel -- si en el futuro se agregan otras secciones
 * visuales de la Home (banners, destacados, etc.), cada una va en su propio
 * modelo/Resource dentro del mismo grupo "Contenido", no acá: este modelo
 * está dedicado solo al slider.
 */
class HomeSlide extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // JSON {"es": "...", "en": "..."} -- mismo patrón que Product::name (100%
    // manual, "es" es el idioma fuente, fallback a "es" si falta "en", ver
    // Translatable::fallback() en AppServiceProvider).
    public $translatable = [
        'title_line1',
        'title_line2',
        'description',
        'button_1_label',
        'button_2_label',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('background')->singleFile();
        $this->addMediaCollection('product_image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(200)
            ->nonQueued();
    }

    public function button1Product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'button_1_product_id');
    }

    public function button1Category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'button_1_category_id');
    }

    public function button2Product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'button_2_product_id');
    }

    public function button2Category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'button_2_category_id');
    }

    /**
     * URL a la que apunta el botón N (1 o 2) según su tipo. "url" usa el valor
     * libre tal cual (permite anclas como "#productos"); "product"/"category"
     * resuelven la ruta real, con "#" como fallback si la relación quedó sin
     * asignar (evita un link roto en el front si falta configurar el destino).
     */
    public function buttonHref(int $number): string
    {
        $type = $this->{"button_{$number}_type"};

        return match ($type) {
            'product' => $this->{"button{$number}Product"}
                ? route('product.show', $this->{"button{$number}Product"})
                : '#',
            'category' => $this->{"button{$number}Category"}
                ? route('tienda', ['categoria' => $this->{"button_{$number}_category_id"}])
                : '#',
            default => $this->{"button_{$number}_url"} ?: '#',
        };
    }

    public function backgroundUrl(): ?string
    {
        return $this->getFirstMediaUrl('background') ?: null;
    }

    public function productImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('product_image') ?: null;
    }

    public function hasButton2(): bool
    {
        // Filtra por cualquier locale con contenido, no solo el actual: si el
        // admin llenó el botón 2 en español pero el sitio se ve en inglés, el
        // botón debe seguir apareciendo (mostrará el fallback a español, ver
        // Translatable::fallback() en AppServiceProvider) en vez de
        // desaparecer solo porque falta la traducción a inglés.
        return collect($this->getTranslations('button_2_label'))->filter(fn ($value) => filled($value))->isNotEmpty();
    }
}
