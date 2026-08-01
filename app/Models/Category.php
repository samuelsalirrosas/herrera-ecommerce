<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Category extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured_home' => 'boolean',
    ];

    // "name"/"description" viven como columna JSON {"es": "...", "en": "..."}
    // -- 100% manual (ver CategoryResource), sin traducción automática. "es"
    // es el idioma fuente, "en" opcional con fallback a "es" (ver
    // Translatable::fallback() en AppServiceProvider). "slug" no es
    // traducible: la URL de /tienda?categoria= usa el id, no el slug de
    // categoría, pero igual se mantiene en español por consistencia.
    public $translatable = ['name', 'description'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(400)
            ->nonQueued();
    }

    public function imageUrl(): ?string
    {
        return $this->getFirstMediaUrl('image') ?: null;
    }
}
