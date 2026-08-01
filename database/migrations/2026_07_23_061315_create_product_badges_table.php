<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_badges', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            // Denormalizado desde badges.group: Laravel's sync() solo respeta
            // constraints sobre la propia tabla pivote (wherePivot), no un where()
            // sobre la tabla relacionada -- sin esta columna, sincronizar Principales
            // borraría también las filas de Secundarios (y viceversa), verificado
            // empíricamente antes de agregar esto.
            $table->enum('group', ['principal', 'secundario']);
            $table->primary(['product_id', 'badge_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_badges');
    }
};
