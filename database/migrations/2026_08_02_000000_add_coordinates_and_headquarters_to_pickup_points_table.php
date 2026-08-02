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
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable()->after('distrito');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
            // Distinto de is_default (que se usa para sugerencia automática en
            // checkout): marca cuál punto es la sede central para destacarlo en
            // el mapa de /contactanos. Igual de excluyente que is_default.
            $table->boolean('is_headquarters')->default(false)->after('is_default');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropColumn(['lat', 'lng', 'is_headquarters']);
        });
    }
};
