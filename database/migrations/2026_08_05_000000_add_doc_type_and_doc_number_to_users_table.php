<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documento de identidad pedido en el formulario de registro (ver
     * App\Livewire\AuthModal::register()) -- DNI/RUC/Pasaporte, valor libre
     * en doc_number (el largo válido según el tipo lo valida el backend, no
     * una columna separada por tipo). Nullable: usuarios registrados antes
     * de este cambio, o creados por otros flujos (Google, onboarding solo),
     * quedan sin este dato en vez de romper.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('doc_type')->nullable()->after('wants_promotions');
            $table->string('doc_number')->nullable()->after('doc_type');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['doc_type', 'doc_number']);
        });
    }
};
