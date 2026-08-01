<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Borra por completo UNA fila de `users` por email, para volver a probar
 * ese correo como si fuera una cuenta nunca antes vista (a diferencia de
 * test-data:reset-onboarding, que limpia campos pero preserva la fila --
 * pensado para cuentas admin que no se pueden borrar). Este comando SÍ
 * borra la fila entera, así que se niega a tocar cualquier cuenta
 * is_admin=true como protección adicional (usa test-data:reset-onboarding
 * para esas).
 */
class DeleteTestAccount extends Command
{
    protected $signature = 'test-data:delete-account
        {email : Email exacto de la cuenta a borrar}
        {--force : No pedir confirmación}';

    protected $description = 'Borra por completo UNA fila de users por email (nunca is_admin=true)';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->info("No existe ninguna fila con email \"{$email}\" -- no hay nada que borrar.");

            return self::SUCCESS;
        }

        if ($user->is_admin) {
            $this->error("\"{$email}\" (id={$user->id}) tiene is_admin=true -- este comando se niega a borrar cuentas admin. Usa test-data:reset-onboarding si quieres limpiarle el perfil sin borrar la fila.");

            return self::FAILURE;
        }

        $this->table(['Campo', 'Valor'], [
            ['id', $user->id],
            ['email', $user->email],
            ['google_id', $user->google_id ?? '(vacío)'],
            ['onboarding_completed_at', $user->onboarding_completed_at?->toDateTimeString() ?? '(vacío)'],
            ['created_at', $user->created_at->toDateTimeString()],
        ]);

        if (! $this->option('force') && ! $this->confirm("¿Borrar esta fila por completo?")) {
            $this->comment('Cancelado, no se borró nada.');

            return self::SUCCESS;
        }

        $user->delete();

        $this->info("Listo. La fila de \"{$email}\" fue borrada. La próxima vez que se loguee con Google, se tratará como cuenta nunca antes vista.");

        return self::SUCCESS;
    }
}
