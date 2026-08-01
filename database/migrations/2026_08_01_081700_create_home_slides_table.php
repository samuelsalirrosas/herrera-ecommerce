<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Slides del carrusel principal (hero) de la Home -- ver App\Models\HomeSlide.
     * "title_line1"/"title_line2"/"description"/"button_X_label" son JSON
     * traducible (HasTranslations, mismo patrón que Product::name), igual que
     * el resto del contenido editable desde Filament. Las imágenes (fondo y
     * producto superpuesto) NO viven acá: se gestionan vía Spatie Media
     * Library (colecciones "background" y "product_image").
     *
     * El botón 1 es obligatorio (todo slide tiene al menos un CTA); el botón 2
     * es opcional (button_2_label null = no se muestra, ver Checkout... no,
     * ver resources/views/partials/home-slider.blade.php). "button_X_type"
     * define a qué apunta el botón: producto específico, categoría específica,
     * o una URL libre (ej. ancla "#productos").
     */
    public function up(): void
    {
        Schema::create('home_slides', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->json('title_line1');
            $table->json('title_line2');
            $table->json('description');

            $table->json('button_1_label');
            $table->string('button_1_type')->default('url');
            $table->foreignId('button_1_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('button_1_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('button_1_url')->nullable();

            $table->json('button_2_label')->nullable();
            $table->string('button_2_type')->nullable();
            $table->foreignId('button_2_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('button_2_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('button_2_url')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_slides');
    }
};
