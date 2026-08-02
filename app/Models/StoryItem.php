<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Una diapositiva (foto o video) dentro de una Story -- ver App\Models\Story.
 * El tipo no se guarda como columna: se infiere del mime_type del media
 * adjunto (ver isVideo()), así el admin solo sube el archivo sin tener que
 * elegir un tipo aparte que podría desincronizarse del archivo real.
 */
class StoryItem extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = [];

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('media')->singleFile();
    }

    public function mediaUrl(): ?string
    {
        return $this->getFirstMediaUrl('media') ?: null;
    }

    public function isVideo(): bool
    {
        $media = $this->getFirstMedia('media');

        return $media ? str_starts_with((string) $media->mime_type, 'video/') : false;
    }
}
