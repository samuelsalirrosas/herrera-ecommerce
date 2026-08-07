<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserAuthenticator
{
    public static function attempt(string $email, string $password, bool $remember = false): bool
    {
        if (! Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            return false;
        }

        session()->regenerate();

        return true;
    }

    /**
     * $phone/$birthDate son opcionales porque el registro de página completa
     * (RegisterController, ver register.blade.php) todavía no pide esos datos
     * ahí -- ese flujo sigue mandando al usuario al onboarding aparte dentro
     * de AuthModal después de registrarse. El modal de registro (AuthModal::register())
     * en cambio ya pide todo en el mismo formulario, así que pasa ambos y el
     * usuario queda con el onboarding completo desde la creación.
     */
    public static function register(
        string $nombres,
        string $apellidos,
        string $email,
        string $password,
        ?string $phone = null,
        ?string $phoneCountryCode = null,
        ?string $birthDate = null,
        ?string $docType = null,
        ?string $docNumber = null,
    ): User {
        $user = User::create([
            'name' => trim("{$nombres} {$apellidos}"),
            'email' => $email,
            'password' => Hash::make($password),
            'phone' => $phone,
            'phone_country_code' => $phoneCountryCode ?? '+51',
            'birth_date' => $birthDate,
            'doc_type' => $docType,
            'doc_number' => $docNumber,
            'onboarding_completed_at' => ($phone && $birthDate) ? now() : null,
        ]);

        $user->sendEmailVerificationNotification();

        Auth::login($user);

        return $user;
    }
}
