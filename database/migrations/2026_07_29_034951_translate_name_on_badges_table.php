<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "name" pasa de texto plano a JSON de traducciones ({"es": "...", "en":
     * "..."}) para spatie/laravel-translatable (ver Badge::$translatable).
     * Mismo patrón seguro (columna nueva + backfill + drop + rename) que las
     * demás migraciones de traducción de este proyecto.
     *
     * El unique(['name', 'group']) original se elimina acá: una vez "name" es
     * JSON, esa constraint dejaría de tener sentido (compararía el blob JSON
     * completo, no el texto en español) -- Laravel/Filament no validan
     * duplicados por idioma automáticamente contra columnas traducibles.
     * Riesgo aceptado: catálogo chico, curado a mano por el propio admin.
     */
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->dropUnique('badges_name_group_unique');
            $table->json('name_translations')->nullable()->after('name');
        });

        DB::table('badges')->select('id', 'name')->orderBy('id')->each(function ($badge) {
            DB::table('badges')->where('id', $badge->id)->update([
                'name_translations' => json_encode(['es' => $badge->name], JSON_UNESCAPED_UNICODE),
            ]);
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->renameColumn('name_translations', 'name');
        });
    }

    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->string('name_plain')->nullable()->after('name');
        });

        DB::table('badges')->select('id', 'name')->orderBy('id')->each(function ($badge) {
            $decoded = json_decode($badge->name, true);

            DB::table('badges')->where('id', $badge->id)->update([
                'name_plain' => $decoded['es'] ?? $decoded['en'] ?? '',
            ]);
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->renameColumn('name_plain', 'name');
            $table->unique(['name', 'group']);
        });
    }
};
