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
        Schema::table('addresses', function (Blueprint $table) {
            // Referencia de ubicación (ej. "frente al parque", "casa celeste") --
            // distinto de "interior" (Dpto/Casa/Oficina, que es parte de la
            // dirección en sí). Opcional, igual que "interior".
            $table->string('referencia')->nullable()->after('interior');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn('referencia');
        });
    }
};
