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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('departamento_id');
            $table->string('departamento_nombre');
            $table->string('provincia_id');
            $table->string('provincia_nombre');
            $table->string('distrito_id');
            $table->string('distrito_nombre');
            $table->string('calle');
            $table->string('numero');
            $table->string('interior')->nullable();
            $table->string('celular');
            $table->boolean('es_favorita')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
