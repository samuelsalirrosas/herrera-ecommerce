<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Diapositivas (foto o video) dentro de una Story -- ver
     * App\Models\StoryItem. El archivo real vive en Spatie Media Library
     * (colección "media"); no hay columna "type" porque el tipo se infiere
     * del mime_type del media adjunto (ver StoryItem::isVideo()).
     * "duration" solo aplica a fotos -- los videos avanzan al terminar su
     * propia reproducción.
     */
    public function up(): void
    {
        Schema::create('story_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('duration')->default(5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_items');
    }
};
