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
        Schema::create('reclamos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_reclamo')->unique(); // Ej: REC-2026-0001
            $table->string('nombres');
            $table->string('dni');
            $table->string('email');
            $table->string('celular');
            $table->enum('tipo', ['reclamo', 'queja']);
            $table->string('numero_pedido')->nullable();
            $table->date('fecha_pedido')->nullable(); // NUEVO: Fecha del pedido
            $table->decimal('monto_reclamo', 10, 2)->nullable(); // NUEVO: Monto del reclamo
            $table->text('detalle');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reclamos');
    }
};
