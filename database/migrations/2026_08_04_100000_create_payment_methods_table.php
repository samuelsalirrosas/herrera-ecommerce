<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Métodos de pago del checkout (Yape, Plin, BCP, BBVA... y cualquier otro que
     * se agregue desde Filament) -- antes vivían hardcodeados en Checkout.php y en
     * checkout.blade.php. "code" es la clave estable que se guarda en
     * orders.payment_method y que usa el radio del Step 3 del checkout; una vez
     * usado en un pedido real no debería reciclarse para otro método.
     *
     * Dos "familias" de método, distinguidas por has_qr:
     * - QR (Yape/Plin): logo + qr_image + titular + phone (opcionalmente oculto
     *   del front con show_phone, ver ProductResource... no, ver PaymentMethodResource).
     * - Transferencia bancaria (BCP/BBVA): logo + bank_name/account_number/cci, sin QR.
     *
     * La verificación post-pago (Step 3) también es configurable por método:
     * requires_proof (captura de pantalla obligatoria) y verification_code_length
     * (dígitos del código a pedir; null/0 = no se pide código, ej. Plin).
     */
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('logo')->nullable();

            $table->boolean('has_qr')->default(false);
            $table->string('qr_image')->nullable();
            $table->string('titular')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('show_phone')->default(true);

            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('cci')->nullable();

            $table->boolean('requires_proof')->default(true);
            $table->unsignedTinyInteger('verification_code_length')->nullable();
            $table->string('verification_code_label')->nullable();
            $table->text('verification_instructions')->nullable();
            $table->string('share_text')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
