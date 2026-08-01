<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Paso 4 del diagnóstico "modal de onboarding vacío" -- deja la tabla
 * `users` limpia de clientes de prueba para una validación end-to-end desde
 * cero, SIN tocar ninguna fila con is_admin=true (evita perder acceso a
 * Filament, ver canAccessPanel() en App\Models\User).
 *
 * Por defecto: borra por completo las filas is_admin=false (son clientes
 * de prueba, sin uso fuera del ecommerce -- borrarlas es seguro) y NO
 * toca las filas is_admin=true en absoluto.
 *
 * --reset-admin-onboarding (opcional, apagado por defecto): además limpia
 * el perfil de ecommerce (google_id/name/phone/birth_date/avatar/
 * onboarding_completed_at) de las filas is_admin=true, sin tocar is_admin/
 * password/email -- mismo campo que test-data:reset-onboarding. Esto NO
 * hace que esa cuenta se trate como "nunca vista antes" por Google (sigue
 * matcheando por email) -- solo la vuelve a dejar en "onboarding
 * pendiente". Se pide explícitamente porque es una decisión sobre TU
 * cuenta admin, no algo que este comando deba asumir solo.
 */
class WipeTestCustomers extends Command
{
    protected $signature = 'test-data:wipe-customers
        {--reset-admin-onboarding : Además limpia el perfil de ecommerce de las cuentas is_admin=true (sin tocar is_admin/password/email)}
        {--force : No pedir confirmación}';

    protected $description = 'Borra todos los usuarios is_admin=false (clientes de prueba). Nunca borra ni desactiva cuentas is_admin=true.';

    public function handle(): int
    {
        $customers = User::where('is_admin', false)->get();
        $admins = User::where('is_admin', true)->get();

        $this->info("Clientes de prueba a borrar (is_admin=false): {$customers->count()}");
        if ($customers->isNotEmpty()) {
            $this->table(
                ['id', 'email', 'google_id', 'onboarding_completed_at'],
                $customers->map(fn (User $u) => [
                    $u->id, $u->email, $u->google_id ?? '(vacío)', $u->onboarding_completed_at?->toDateTimeString() ?? '(vacío)',
                ])->all()
            );
        }

        $this->info("Cuentas admin (is_admin=true) que se preservan siempre: {$admins->count()}");
        if ($admins->isNotEmpty()) {
            $this->table(['id', 'email'], $admins->map(fn (User $u) => [$u->id, $u->email])->all());
        }

        if ($this->option('reset-admin-onboarding') && $admins->isNotEmpty()) {
            $this->warn('--reset-admin-onboarding activo: también se va a limpiar el perfil de ecommerce (google_id/name/phone/birth_date/avatar/onboarding_completed_at) de esas cuentas admin, SIN tocar is_admin/password/email.');
        }

        if ($customers->isEmpty() && ! $this->option('reset-admin-onboarding')) {
            $this->comment('No hay clientes de prueba que borrar y --reset-admin-onboarding no está activo. Nada que hacer.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('¿Continuar?')) {
            $this->comment('Cancelado, no se modificó nada.');

            return self::SUCCESS;
        }

        $deleted = User::where('is_admin', false)->delete();

        $resetCount = 0;
        if ($this->option('reset-admin-onboarding')) {
            foreach ($admins as $admin) {
                $admin->forceFill([
                    'google_id' => null,
                    'name' => '',
                    'avatar' => null,
                    'phone' => null,
                    'birth_date' => null,
                    'onboarding_completed_at' => null,
                ])->save();
                $resetCount++;
            }
        }

        $this->info("Listo. Clientes de prueba borrados: {$deleted}. Cuentas admin con perfil de ecommerce reseteado: {$resetCount}. Cuentas admin sin tocar: " . ($admins->count() - $resetCount) . '.');

        return self::SUCCESS;
    }
}
