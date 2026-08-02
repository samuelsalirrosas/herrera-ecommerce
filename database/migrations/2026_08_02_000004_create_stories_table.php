<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bubbles tipo Instagram de la sección "Stories" del Home -- ver
     * App\Models\Story. "title" es JSON traducible (mismo patrón que
     * HomeSlide::title_line1). La foto de portada (burbuja) se gestiona vía
     * Spatie Media Library (colección "cover"); el contenido de cada slide
     * vive en story_items (ver esa migración).
     */
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
