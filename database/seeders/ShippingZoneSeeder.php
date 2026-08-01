<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    /**
     * Precios en 0.00: placeholder a definir por el negocio desde Filament. El
     * eta_text sí es el real ya usado antes en el checkout (Checkout.php), solo
     * el precio es ficticio.
     */
    public function run(): void
    {
        $limaMetropolitana = ShippingZone::updateOrCreate(
            ['name' => 'Lima Metropolitana'],
            [
                'price' => 0.00,
                'eta_text' => 'Entrega en 48 a 72 horas útiles',
                'active' => true,
                'is_default' => false,
            ]
        );

        $limaMetropolitana->locations()->delete();
        $limaMetropolitana->locations()->createMany([
            ['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null],
            ['departamento' => 'Lima', 'provincia' => 'Callao', 'distrito' => null],
        ]);

        // Zona por defecto (fallback): se usa cuando la dirección no matchea
        // ninguna ubicación de ninguna otra zona -- por eso no tiene locations.
        ShippingZone::updateOrCreate(
            ['name' => 'Provincias'],
            [
                'price' => 0.00,
                'eta_text' => 'Aprox. 5 días hábiles (Olva Courier, Shalom, Marvisur)',
                'active' => true,
                'is_default' => true,
            ]
        );

        // Ejemplo de cómo se agregaría una excepción a nivel distrito más adelante
        // (un distrito puntual con una zona/precio distinto al resto de su provincia).
        // No se agrega todavía ningún distrito real -- eso lo define el negocio.
        //
        // $zonaAlejada = ShippingZone::updateOrCreate(
        //     ['name' => 'Lima - Zona Alejada'],
        //     ['price' => 0.00, 'eta_text' => 'Aprox. 4 a 5 días hábiles', 'active' => true, 'is_default' => false]
        // );
        // $zonaAlejada->locations()->createMany([
        //     ['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => 'San Juan De Lurigancho'],
        // ]);
    }
}
