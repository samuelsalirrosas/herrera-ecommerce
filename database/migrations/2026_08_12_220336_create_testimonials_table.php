<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Recomendaciones de expertos de la sección "Lo que dicen los expertos"
     * del Home -- ver App\Models\Testimonial. "quote" y "role" son JSON
     * traducible (mismo patrón que HomeSlide::title_line1); "name" no se
     * traduce (es el nombre de una persona). La foto se gestiona vía Spatie
     * Media Library (colección "photo").
     */
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->json('quote');
            $table->string('name');
            $table->json('role');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
