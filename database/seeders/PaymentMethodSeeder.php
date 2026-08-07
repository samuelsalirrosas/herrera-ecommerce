<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Carga los 4 métodos de pago que hasta ahora vivían hardcodeados en
     * Checkout.php / checkout.blade.php -- mismos textos, mismo titular, mismas
     * cuentas que ya se mostraban en el checkout. Idempotente (updateOrCreate por
     * "code") para poder correr `php artisan db:seed` de nuevo sin duplicar filas
     * ni pisar ediciones hechas luego desde Filament en una corrida posterior
     * (solo crea si no existe la primera vez; si ya existe, no la vuelve a tocar).
     *
     * Yape sale con show_phone=false a propósito (seguridad del dueño del
     * negocio): el celular no se muestra en el checkout público, solo el QR + el
     * nombre del titular -- editable desde Filament (Gestión > Métodos de pago)
     * si en algún momento se necesita reactivar.
     */
    public function run(): void
    {
        $this->copiarAssetSiExiste('images/yape-logo.png', 'payment-methods/logos/yape.png');
        $this->copiarAssetSiExiste('images/plin-logo.png', 'payment-methods/logos/plin.png');
        $this->copiarAssetSiExiste('images/bcp-logo.png', 'payment-methods/logos/bcp.png');
        $this->copiarAssetSiExiste('images/bbva-logo.png', 'payment-methods/logos/bbva.png');
        $this->copiarAssetSiExiste('images/qr-yape.png', 'payment-methods/qr/yape.png');
        $this->copiarAssetSiExiste('images/qr-plin.png', 'payment-methods/qr/plin.png');

        $metodos = [
            [
                'code' => 'yape',
                'name' => 'Yape',
                'logo' => 'payment-methods/logos/yape.png',
                'has_qr' => true,
                'qr_image' => 'payment-methods/qr/yape.png',
                'titular' => 'Noe Aldo Herrera',
                'phone' => '987654321',
                // Seguridad del dueño: el celular NO se muestra en el checkout público,
                // solo el QR + el titular (ver checkout.blade.php).
                'show_phone' => false,
                'requires_proof' => true,
                'verification_code_length' => 3,
                'verification_code_label' => 'Código de Seguridad',
                'verification_instructions' => 'Para validar tu transferencia y poder enviar tu pedido envíanos el código de seguridad.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'plin',
                'name' => 'Plin',
                'logo' => 'payment-methods/logos/plin.png',
                'has_qr' => true,
                'qr_image' => 'payment-methods/qr/plin.png',
                'titular' => 'Noe Aldo Herrera',
                'phone' => '987654321',
                'show_phone' => true,
                'requires_proof' => true,
                'verification_code_length' => null,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'bcp',
                'name' => 'BCP',
                'logo' => 'payment-methods/logos/bcp.png',
                'has_qr' => false,
                'titular' => 'Herrera Coffee & Cacao SAC',
                'bank_name' => 'BCP',
                'account_number' => '0011-0123-4567891234',
                'cci' => '011-123-000456789123-45',
                'requires_proof' => false,
                'verification_code_length' => 8,
                'verification_code_label' => 'N° de operación',
                'verification_instructions' => 'Para validar tu transferencia y poder enviar tu pedido envíanos tu número de operación bancaria.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'bbva',
                'name' => 'BBVA',
                'logo' => 'payment-methods/logos/bbva.png',
                'has_qr' => false,
                'titular' => 'Herrera Coffee & Cacao SAC',
                'bank_name' => 'BBVA',
                'account_number' => '0011-0123-1234891234',
                'cci' => '011-123-000456789123-45',
                'requires_proof' => false,
                'verification_code_length' => 8,
                'verification_code_label' => 'N° de operación',
                'verification_instructions' => 'Para validar tu transferencia y poder enviar tu pedido envíanos tu número de operación bancaria.',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($metodos as $metodo) {
            if (PaymentMethod::where('code', $metodo['code'])->exists()) {
                continue;
            }

            PaymentMethod::create($metodo);
        }
    }

    private function copiarAssetSiExiste(string $origenPublic, string $destinoDiscoPublic): void
    {
        if (Storage::disk('public')->exists($destinoDiscoPublic)) {
            return;
        }

        $origen = public_path($origenPublic);

        if (! File::exists($origen)) {
            return;
        }

        Storage::disk('public')->put($destinoDiscoPublic, File::get($origen));
    }
}
