<?php

namespace Database\Seeders;

use App\Models\ShippingFreeRule;
use Illuminate\Database\Seeder;

class ShippingFreeRuleSeeder extends Seeder
{
    /**
     * Regla ya activa en producción antes de existir este catálogo (ver
     * migración create_shipping_free_rules_table, que la inserta directo por si
     * el entorno no vuelve a correr db:seed) -- este seeder es para entornos de
     * desarrollo/test que sí corren migrate:fresh --seed.
     */
    public function run(): void
    {
        ShippingFreeRule::updateOrCreate(
            ['type' => 'any_product_badge'],
            [
                'name' => 'Envío gratis por producto con badge',
                'value' => null,
                'active' => true,
            ]
        );
    }
}
