<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "coupon_id" queda sin constraint de FK a propósito: en SQLite, agregar una
     * foreign key con ALTER TABLE fuerza a Laravel a reconstruir toda la tabla
     * "orders", con riesgo de perder columnas/datos existentes en ese proceso.
     * Sigue el mismo patrón que "pickup_point_key" (referencia por id/clave sin
     * constraint declarado).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('coupon_id')->nullable()->after('shipping_price');
            $table->string('coupon_code')->nullable()->after('coupon_id');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('coupon_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['coupon_id', 'coupon_code', 'discount_amount']);
        });
    }
};
