<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Spatie\Translatable\HasTranslations;

class Badge extends Model
{
    use HasFactory;
    use HasTranslations;

    protected $guarded = [];

    // "name" vive como columna JSON {"es": "...", "en": "..."} -- 100%
    // manual (ver BadgeResource), sin traducción automática. "es" es el
    // idioma fuente, "en" opcional con fallback a "es" (ver
    // Translatable::fallback() en AppServiceProvider). El unique(['name',
    // 'group']) original de la tabla se eliminó en la migración que hizo
    // "name" traducible -- ver esa migración para el porqué.
    public $translatable = ['name'];

    /**
     * Respaldo a nivel de modelo: el catálogo de badges solo admite 3
     * combinaciones grupo+color (ver formulario en BadgeResource, que ya
     * restringe las opciones del select según el grupo). Este hook cubre los
     * flujos que no pasan por ese formulario -- seeders, tinker, imports
     * futuros, o un cambio directo en BD -- mismo patrón que
     * Product::booted().
     */
    protected static function booted(): void
    {
        static::saving(function (self $badge) {
            if ($badge->group === 'principal' && $badge->color_variant === 'info') {
                throw new \InvalidArgumentException('Un badge Principal no puede usar el color Info (solo Default o Special).');
            }

            if ($badge->group === 'secundario' && $badge->color_variant !== 'info') {
                throw new \InvalidArgumentException('Un badge Secundario solo puede usar el color Info.');
            }
        });
    }

    /**
     * Clase CSS del badge. "Principal" usa la versión normal (badge-{variant}),
     * "Secundario" usa la versión pastel (badge-{variant}-soft) -- ver style.css.
     */
    public function cssClass(): string
    {
        $suffix = $this->group === 'secundario' ? '-soft' : '';

        return "badge-{$this->color_variant}{$suffix}";
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_badges');
    }

    /**
     * Orden de VISUALIZACIÓN cuando hay 2 badges seleccionados: Default siempre
     * primero, sin importar el orden en que se seleccionaron en Filament (que
     * sigue usando sort_order del catálogo, sin tocar). No confundir con el
     * orderBy('badges.sort_order') de Product::principalBadges()/secundarioBadges()
     * -- ese es el orden de las OPCIONES en el form, este es el orden de los
     * badges YA elegidos al pintarlos en /tienda, carruseles y detalle.
     */
    public static function sortForDisplay(Collection $badges): Collection
    {
        $priority = ['default' => 0, 'special' => 1, 'info' => 1];

        return $badges->sortBy(fn (self $badge) => $priority[$badge->color_variant] ?? 2)->values();
    }
}
