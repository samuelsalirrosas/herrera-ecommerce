<?php

use App\Models\Badge;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Migración de DATOS (no de esquema) -- mismo criterio que
     * 2026_08_06_000000_fix_badge_group_color_variant_combinations (que ya
     * sacó "Agotado"/"Sin Stock" del catálogo manual porque iban a
     * reemplazarse por un badge automático fuera de este módulo).
     *
     * "Últimas unidades" pasa exactamente por lo mismo: ahora es 100%
     * automático (Product::principalBadgesParaListado(), disparado cuando
     * stockParaListado() < Product::LOW_STOCK_THRESHOLD) con su propio color
     * fijo (#FF7043, ver .badge-ultimas-unidades en style.css) en vez del
     * "special" del catálogo -- ya no debe quedar disponible para que un
     * admin la asigne a mano desde Filament (BadgeResource), porque a
     * diferencia del resto de badges Principal, el sistema puede pisarla en
     * cualquier momento según el stock real, sin que ese admin lo sepa.
     *
     * Búsqueda por el accessor traducible (Badge::$translatable) en vez de un
     * where() SQL crudo sobre la columna JSON -- evita depender de cómo cada
     * motor (SQLite en local, el que sea en prod) serializa/compara JSON;
     * "Últimas unidades" es el nombre en español con el que la sembró
     * BadgeSeeder.php, así se compara sin importar el locale activo al correr
     * la migración. cascadeOnDelete en product_badges.badge_id desvincula
     * solo los productos que la tuvieran asignada a mano.
     */
    public function up(): void
    {
        Badge::where('group', 'principal')
            ->get()
            ->filter(fn (Badge $badge) => $badge->getTranslation('name', 'es', false) === 'Últimas unidades')
            ->each(fn (Badge $badge) => $badge->delete());
    }

    public function down(): void
    {
        // Migración de datos: no-op intencional, mismo criterio que la
        // migración hermana de arriba -- no hay forma fiable de reconstruir
        // qué productos tenían este badge asignado a mano antes del borrado.
    }
};
