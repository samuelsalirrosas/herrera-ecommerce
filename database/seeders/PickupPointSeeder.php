<?php

namespace Database\Seeders;

use App\Models\PickupPoint;
use Illuminate\Database\Seeder;

class PickupPointSeeder extends Seeder
{
    /**
     * Migra los 5 puntos que antes vivían hardcodeados en App\Support\PuntosRetiro
     * (ya eliminada) -- mismo nombre/dirección/horario que ya existían ahí (las
     * direcciones siguen siendo ficticias, pendientes de reemplazo por el negocio).
     * departamento/provincia reproducen exactamente la tabla de sugerencia que
     * tenía PuntosRetiro::sugerir(); is_default reemplaza el "default => 'chanchamayo'"
     * de aquel match().
     */
    public function run(): void
    {
        $puntos = [
            [
                'name' => 'Punto de retiro Lima',
                'address' => 'Av. Ejemplo 123, Miraflores, Lima (dirección pendiente de confirmar)',
                'schedule_text' => 'Lun. a sáb. de 9:00 a.m. a 7:00 p.m.',
                'dias_disponibilidad' => 2,
                'departamento' => 'Lima',
                'provincia' => null,
                'distrito' => null,
                'is_default' => false,
            ],
            [
                'name' => 'Punto de retiro Huánuco',
                'address' => 'Jr. Ejemplo 456, Huánuco (dirección pendiente de confirmar)',
                'schedule_text' => 'Lun. a sáb. de 9:00 a.m. a 6:00 p.m.',
                'dias_disponibilidad' => 3,
                'departamento' => 'Huanuco',
                'provincia' => null,
                'distrito' => null,
                'is_default' => false,
            ],
            [
                'name' => 'Punto de retiro Tingo María',
                'address' => 'Jr. Ejemplo 789, Leoncio Prado, Tingo María (dirección pendiente de confirmar)',
                'schedule_text' => 'Lun. a sáb. de 9:00 a.m. a 6:00 p.m.',
                'dias_disponibilidad' => 3,
                'departamento' => 'Huanuco',
                'provincia' => 'Leoncio Prado',
                'distrito' => null,
                'is_default' => false,
            ],
            [
                'name' => 'Punto de retiro Chincha',
                'address' => 'Av. Ejemplo 321, Chincha Alta (dirección pendiente de confirmar)',
                'schedule_text' => 'Lun. a sáb. de 9:00 a.m. a 6:00 p.m.',
                'dias_disponibilidad' => 3,
                'departamento' => 'Ica',
                'provincia' => 'Chincha',
                'distrito' => null,
                'is_default' => false,
            ],
            [
                'name' => 'Punto de retiro Chanchamayo (Sede Principal)',
                'address' => 'Av. Ejemplo 654, La Merced, Chanchamayo (dirección pendiente de confirmar)',
                'schedule_text' => 'Lun. a sáb. de 8:00 a.m. a 6:00 p.m.',
                'dias_disponibilidad' => 1,
                'departamento' => 'Junin',
                'provincia' => 'Chanchamayo',
                'distrito' => null,
                'is_default' => true,
            ],
        ];

        foreach ($puntos as $punto) {
            PickupPoint::updateOrCreate(['name' => $punto['name']], $punto);
        }
    }
}
