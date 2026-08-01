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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_type')->default('domicilio')->after('shipping_reference');
            $table->string('pickup_point_key')->nullable()->after('delivery_type');
            $table->date('delivery_date')->nullable()->after('pickup_point_key');
            $table->string('shipping_department')->nullable()->after('delivery_date');
            $table->string('shipping_province')->nullable()->after('shipping_department');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_type',
                'pickup_point_key',
                'delivery_date',
                'shipping_department',
                'shipping_province',
            ]);
        });
    }
};
