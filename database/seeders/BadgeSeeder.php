<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    /**
     * Asignación de color_variant por criterio visual:
     * - special: llama la atención (urgencia, exclusividad, promociones fuertes)
     * - info: tono neutro/serio (stock, garantías, protección)
     * - default: el resto (logros, descriptivos, perks estándar)
     */
    public function run(): void
    {
        $principales = [
            ['name' => 'Últimas unidades', 'color_variant' => 'special'],
            ['name' => 'Solo por hoy', 'color_variant' => 'special'],
            ['name' => 'Agotado', 'color_variant' => 'info'],
            ['name' => 'Sin Stock', 'color_variant' => 'info'],
            ['name' => 'Nuevo', 'color_variant' => 'default'],
            ['name' => 'Lanzamiento', 'color_variant' => 'default'],
            ['name' => 'Edición Limitada', 'color_variant' => 'special'],
            ['name' => 'Cyber', 'color_variant' => 'special'],
            ['name' => 'Liquidación', 'color_variant' => 'special'],
            ['name' => 'Oferta Relámpago', 'color_variant' => 'special'],
            ['name' => 'Más vendido', 'color_variant' => 'default'],
            ['name' => 'Top Ventas', 'color_variant' => 'default'],
            ['name' => 'Favorito', 'color_variant' => 'default'],
            ['name' => 'Recomendado', 'color_variant' => 'default'],
        ];

        $secundarios = [
            ['name' => 'Envío gratis', 'color_variant' => 'default'],
            ['name' => 'Llega hoy', 'color_variant' => 'special'],
            ['name' => 'Retiro en tienda', 'color_variant' => 'default'],
            ['name' => 'Envío a todo el Perú', 'color_variant' => 'default'],
            ['name' => 'Pago contra entrega', 'color_variant' => 'default'],
            ['name' => 'Aceptamos Yape / Plin', 'color_variant' => 'default'],
            ['name' => 'Garantía de 1 año', 'color_variant' => 'info'],
            ['name' => 'Compra protegida', 'color_variant' => 'info'],
            ['name' => 'Devolución gratis', 'color_variant' => 'default'],
            ['name' => '100% Natural', 'color_variant' => 'default'],
            ['name' => 'Eco-amigable', 'color_variant' => 'default'],
            ['name' => 'Artesanal', 'color_variant' => 'default'],
            ['name' => 'Hecho a mano', 'color_variant' => 'default'],
            ['name' => 'Vegano', 'color_variant' => 'default'],
        ];

        foreach ([['principal', $principales], ['secundario', $secundarios]] as [$group, $items]) {
            foreach ($items as $i => $item) {
                Badge::updateOrCreate(
                    ['name' => $item['name'], 'group' => $group],
                    ['color_variant' => $item['color_variant'], 'sort_order' => $i]
                );
            }
        }
    }
}
