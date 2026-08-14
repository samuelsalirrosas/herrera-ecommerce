<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    /**
     * Asignación de color_variant por criterio visual, respetando las 3
     * combinaciones grupo+color válidas (ver Badge::booted()): Principal solo
     * admite default/special, Secundario solo admite info.
     * - special: llama la atención (urgencia, exclusividad, promociones fuertes)
     * - info: tono neutro/serio (stock, garantías, protección) -- reservado a
     *   Secundario; en Principal ya no existe (ver "Agotado"/"Sin Stock" abajo)
     * - default: el resto (logros, descriptivos, perks estándar)
     */
    public function run(): void
    {
        $principales = [
            ['name' => 'Solo por hoy', 'color_variant' => 'special'],
            // "Agotado" / "Sin Stock" se retiraron del catálogo manual de
            // badges: usaban color Info, que dejó de ser válido en el grupo
            // Principal, y de todos modos van a reemplazarse por un badge
            // automático de "sin stock" fuera de este módulo (ver migración
            // 2026_08_06_000000_fix_badge_group_color_variant_combinations).
            // "Últimas unidades" corrió la misma suerte después: pasó a ser
            // 100% automático por stock bajo (ver Product::principalBadgesParaListado()
            // y la migración 2026_08_08_001710_remove_ultimas_unidades_badge_from_manual_catalog)
            // -- un admin ya no debe poder asignarla a mano, el sistema la
            // puede pisar en cualquier momento según el stock real.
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

        // Todo el grupo Secundario usa un único color (Info) -- ya no hay
        // per-item color_variant que elegir acá, se fuerza abajo en el loop.
        $secundarios = [
            'Envío gratis',
            'Llega hoy',
            'Retiro en tienda',
            'Envío a todo el Perú',
            'Pago contra entrega',
            'Aceptamos Yape / Plin',
            'Garantía de 1 año',
            'Compra protegida',
            'Devolución gratis',
            '100% Natural',
            'Eco-amigable',
            'Artesanal',
            'Hecho a mano',
            'Vegano',
        ];

        foreach ($principales as $i => $item) {
            $this->updateOrCreateByTranslatedName('principal', $item['name'], ['color_variant' => $item['color_variant'], 'sort_order' => $i]);
        }

        foreach ($secundarios as $i => $name) {
            $this->updateOrCreateByTranslatedName('secundario', $name, ['color_variant' => 'info', 'sort_order' => $i]);
        }
    }

    /**
     * "name" es JSON traducible ({"es": "..."}) -- Badge::updateOrCreate(['name'
     * => $name, ...], ...) compara la condición de match contra el texto crudo
     * del JSON y nunca matchea nada, así que cada corrida de este seeder creaba
     * un set DUPLICADO completo de badges en vez de actualizar el existente
     * (bug real, encontrado al notar que los productos del catálogo quedaban
     * con 3x/6x los badges esperados). Se busca en PHP filtrando por el
     * accessor traducible (mismo criterio que ya usa la migración
     * 2026_08_08_001710_remove_ultimas_unidades_badge_from_manual_catalog),
     * y se actualiza esa fila si existe en vez de comparar el JSON crudo.
     */
    private function updateOrCreateByTranslatedName(string $group, string $name, array $values): void
    {
        $badge = Badge::where('group', $group)
            ->get()
            ->first(fn (Badge $b) => $b->getTranslation('name', 'es') === $name);

        if ($badge) {
            $badge->update($values);

            return;
        }

        Badge::create(['name' => $name, 'group' => $group, ...$values]);
    }
}
