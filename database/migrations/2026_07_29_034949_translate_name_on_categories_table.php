<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "name" pasa de texto plano a JSON de traducciones ({"es": "...", "en":
     * "..."}) para spatie/laravel-translatable (ver Category::$translatable).
     * Mismo patrón seguro (columna nueva + backfill + drop + rename) que
     * 2026_07_29_024710_translate_name_and_description_on_products_table:
     * no depende de un ->change() de tipo de columna reescribiendo datos
     * existentes en SQLite.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->json('name_translations')->nullable()->after('name');
        });

        DB::table('categories')->select('id', 'name')->orderBy('id')->each(function ($category) {
            DB::table('categories')->where('id', $category->id)->update([
                'name_translations' => json_encode(['es' => $category->name], JSON_UNESCAPED_UNICODE),
            ]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->renameColumn('name_translations', 'name');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_plain')->nullable()->after('name');
        });

        DB::table('categories')->select('id', 'name')->orderBy('id')->each(function ($category) {
            $decoded = json_decode($category->name, true);

            DB::table('categories')->where('id', $category->id)->update([
                'name_plain' => $decoded['es'] ?? $decoded['en'] ?? '',
            ]);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->renameColumn('name_plain', 'name');
        });
    }
};
