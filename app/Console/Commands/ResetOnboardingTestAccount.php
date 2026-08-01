<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Paso 3 del diagnóstico "modal de onboarding vacío" -- resetea el perfil de
 * ecommerce (Google/onboarding) de UNA cuenta puntual, por email, sin tocar
 * is_admin/password/email/id. Pensado para reusar la misma cuenta real de
 * pruebas (ej. la que también es admin de Filament) sin perder el acceso
 * a /admin.
 *
 * OJO -- limitación real, no un bug: GoogleAuthController::callback() hace
 * match por google_id Y por email (fallback). Mientras esta fila siga
 * existiendo con el mismo email, un login de Google con esa cuenta SIEMPRE
 * la va a encontrar y va a tomar la rama "usuario existente" -- este reset
 * NO hace que la cuenta pase por la rama nueva de "pendiente en sesión"
 * (persistencia diferida). Sirve para volver a probar limpio la rama
 * "usuario existente con onboarding incompleto" (la que esta cuenta
 * específica viene ejecutando). Para probar de verdad la rama "cuenta
 * nunca vista antes", hace falta un Google account con un email que no
 * tenga ninguna fila en `users` -- ver test-data:wipe-customers.
 */
class ResetOnboardingTestAccount extends Command
{
    protected $signature = 'test-data:reset-onboarding
        {email : Email exacto de la cuenta a resetear}
        {--force : No pedir confirmación}';

    protected $description = 'Limpia el perfil de ecommerce (google_id, name, phone, birth_date, avatar, onboarding_completed_at) de UNA cuenta por email, sin tocar is_admin/password/email';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("No existe ningún usuario con email \"{$email}\".");

            return self::FAILURE;
        }

        $this->table(['Campo', 'Valor actual'], [
            ['id', $user->id],
            ['email', $user->email],
            ['is_admin', $user->is_admin ? 'true (se preserva)' : 'false'],
            ['name', $user->name],
            ['google_id', $user->google_id ?? '(vacío)'],
            ['phone', $user->phone ?? '(vacío)'],
            ['birth_date', $user->birth_date?->toDateString() ?? '(vacío)'],
            ['onboarding_completed_at', $user->onboarding_completed_at?->toDateTimeString() ?? '(vacío)'],
        ]);

        if ($user->is_admin) {
            $this->warn('Esta cuenta tiene is_admin=true -- is_admin, password y email NO se van a tocar. Solo se limpia el perfil de ecommerce.');
        }

        if (! $this->option('force') && ! $this->confirm('¿Limpiar el perfil de ecommerce de esta cuenta?')) {
            $this->comment('Cancelado, no se modificó nada.');

            return self::SUCCESS;
        }

        $user->forceFill([
            'google_id' => null,
            'name' => '',
            'avatar' => null,
            'phone' => null,
            'birth_date' => null,
            'onboarding_completed_at' => null,
        ])->save();

        $this->info("Listo. La cuenta \"{$email}\" (id={$user->id}) quedó con onboarding pendiente de nuevo. is_admin/password/email sin cambios.");

        return self::SUCCESS;
    }
}
