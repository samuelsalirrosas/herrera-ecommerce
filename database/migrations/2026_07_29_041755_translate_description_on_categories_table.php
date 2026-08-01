<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "description" pasa de texto plano a JSON de traducciones ({"es": "...",
     * "en": "..."}) para spatie/laravel-translatable (ver
     * Category::$translatable). Mismo patrón seguro (columna nueva +
     * backfill + drop + rename) que las demás migraciones de traducción de
     * este proyecto. Nula se queda nula (no hay nada que envolver).
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->json('description_translations')->nullable()->after('description');
        });

        DB::table('categories')->select('id', 'description')->orderBy('id')->each(function ($category) {
            DB::table('categories')->where('id', $category->id)->update([
                'description_translations' => $category->description === null
                    ? null
                    : json_encode(['es' => $category->description], JSON_UNESCAPED_UNICODE),
            ]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->renameColumn('description_translations', 'description');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->text('description_plain')->nullable()->after('description');
        });

        DB::table('categories')->select('id', 'description')->orderBy('id')->each(function ($category) {
            if ($category->description === null) {
                return;
            }

            $decoded = json_decode($category->description, true);

            DB::table('categories')->where('id', $category->id)->update([
                'description_plain' => $decoded['es'] ?? $decoded['en'] ?? null,
            ]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->renameColumn('description_plain', 'description');
        });
    }
};
