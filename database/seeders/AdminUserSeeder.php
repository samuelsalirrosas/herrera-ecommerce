<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Restablece acceso al panel de Filament recién desplegado en producción --
 * la limpieza de BD previa a este deploy vació por completo la tabla
 * "users", así que sin esto no habría ninguna cuenta para entrar.
 *
 * canAccessPanel() (ver User.php) exige is_admin=true -- no alcanza con
 * solo estar autenticado -- así que ese flag va explícito acá.
 *
 * "password" se pasa en texto plano a propósito: User::casts() ya tiene
 * 'password' => 'hashed', así que Eloquent lo hashea solo al guardar --
 * pasarlo ya hasheado acá lo hashearía dos veces y la contraseña real
 * dejaría de funcionar.
 *
 * Idempotente (chequea por email antes de crear): correr `php artisan
 * db:seed` una segunda vez en el futuro no duplica la cuenta ni pisa una
 * contraseña que ya se haya cambiado desde entonces.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'oneyessac@gmail.com')->exists()) {
            return;
        }

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'oneyessac@gmail.com',
            'password' => 'Felicita2026',
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
            'is_admin' => true,
        ]);
    }
}
