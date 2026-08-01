<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Precio Base" ya no se pide en el formulario de Filament (ver
     * ProductResource) -- el precio ahora vive en las presentaciones
     * (variants). Sin default, el create() de Filament fallaría por la
     * constraint NOT NULL de la columna.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(null)->change();
        });
    }
};
