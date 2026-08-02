<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * Bubble/portada de una "Story" tipo Instagram en la sección "Herrera en
 * Acción" del Home -- ver App\Models\StoryItem para las diapositivas de
 * contenido que se muestran en el visor al hacer click en la burbuja.
 */
class Story extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // JSON {"es": "...", "en": "..."} -- mismo patrón que HomeSlide::title_line1.
    public $translatable = ['title'];

    public function items(): HasMany
    {
        return $this->hasMany(StoryItem::class)->orderBy('sort_order');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(200)
            ->height(200)
            ->nonQueued();
    }

    public function coverUrl(): ?string
    {
        return $this->getFirstMediaUrl('cover') ?: null;
    }
}
