<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "name"/"description" pasan de texto plano a JSON de traducciones
     * ({"es": "...", "en": "..."}) para spatie/laravel-translatable (ver
     * Product::$translatable). Se agregan columnas nuevas + se rellenan con
     * el valor en español existente + se borran las viejas, en vez de un
     * ->change() de tipo de columna en el lugar -- más seguro en SQLite (no
     * depende de que una ALTER COLUMN reescriba bien datos existentes) y más
     * fácil de verificar paso a paso que ningún dato en español se pierde.
     * "slug" no se toca -- no es traducible (ver nota en el modelo).
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('name_translations')->nullable()->after('name');
            $table->json('description_translations')->nullable()->after('description');
        });

        DB::table('products')->select('id', 'name', 'description')->orderBy('id')->each(function ($product) {
            DB::table('products')->where('id', $product->id)->update([
                'name_translations' => json_encode(['es' => $product->name], JSON_UNESCAPED_UNICODE),
                'description_translations' => $product->description === null
                    ? null
                    : json_encode(['es' => $product->description], JSON_UNESCAPED_UNICODE),
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('name_translations', 'name');
            $table->renameColumn('description_translations', 'description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_plain')->nullable()->after('name');
            $table->text('description_plain')->nullable()->after('description');
        });

        DB::table('products')->select('id', 'name', 'description')->orderBy('id')->each(function ($product) {
            $name = json_decode($product->name, true);
            $description = $product->description !== null ? json_decode($product->description, true) : null;

            DB::table('products')->where('id', $product->id)->update([
                'name_plain' => $name['es'] ?? $name['en'] ?? '',
                'description_plain' => $description['es'] ?? $description['en'] ?? null,
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('name_plain', 'name');
            $table->renameColumn('description_plain', 'description');
        });
    }
};
