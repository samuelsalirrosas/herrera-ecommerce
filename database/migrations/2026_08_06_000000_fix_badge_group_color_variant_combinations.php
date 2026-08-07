<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migración de DATOS (no de esquema): el catálogo de badges pasa de 6
     * combinaciones grupo+color posibles a 3 válidas -- ver Badge::booted()
     * para la validación que impide crear las otras 3 de acá en adelante.
     *
     * - Secundario + (Default|Special) -> Secundario + Info. Detectados 13
     *   badges así en desarrollo (p.ej. "Envío gratis", "Retiro en tienda",
     *   "Garantía de 1 año" ya estaba en Info y no se toca). El grupo
     *   Secundario pasa a un solo color.
     * - Principal + Info: no había forma automática de decidir si reasignar a
     *   Default o Special (ambigüedad de negocio), así que no se reasigna acá.
     *   En desarrollo solo existían 2 casos, ambos ligados a estado de stock
     *   ("Agotado", "Sin Stock") -- confirmado con el dueño del producto que
     *   se eliminan del catálogo manual de badges porque van a reemplazarse
     *   por un badge automático de "sin stock" fuera de este módulo (no por
     *   una reasignación de color). Por eso este fix borra genéricamente
     *   cualquier Principal+Info que encuentre, no solo esos 2 ids -- si en
     *   otro entorno existiera un Principal+Info con un propósito distinto,
     *   revisar el listado que imprime este comando antes de correr en prod.
     */
    public function up(): void
    {
        DB::table('badges')
            ->where('group', 'secundario')
            ->where('color_variant', '!=', 'info')
            ->update(['color_variant' => 'info']);

        $deleted = DB::table('badges')
            ->where('group', 'principal')
            ->where('color_variant', 'info')
            ->get(['id', 'name']);

        if ($deleted->isNotEmpty()) {
            fwrite(STDOUT, "[fix_badge_group_color_variant_combinations] Eliminando badges Principal+Info: "
                .$deleted->map(fn ($b) => "#{$b->id} {$b->name}")->implode(', ')
                .PHP_EOL);
        }

        // cascadeOnDelete en product_badges.badge_id desvincula solo los
        // productos que tuvieran alguno de estos badges asignado.
        DB::table('badges')
            ->where('group', 'principal')
            ->where('color_variant', 'info')
            ->delete();
    }

    public function down(): void
    {
        // Migración de datos: no hay vuelta atrás fiable (no sabemos qué
        // Secundarios tenían Default/Special originalmente, y los Principal+Info
        // eliminados no se pueden reconstruir). No-op intencional.
    }
};
