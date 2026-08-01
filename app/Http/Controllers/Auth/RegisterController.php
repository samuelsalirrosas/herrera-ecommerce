<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\UserAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function show()
    {
        if (Auth::check()) {
            return redirect()->route('tienda');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nombres' => 'required|string|min:2|max:100',
            'apellidos' => 'required|string|min:2|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'nombres.required' => 'El nombre es obligatorio.',
            'apellidos.required' => 'El apellido es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'Ingresa un correo válido.',
            'email.unique' => 'Ya existe una cuenta registrada con este correo.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        UserAuthenticator::register($data['nombres'], $data['apellidos'], $data['email'], $data['password']);

        // Igual que el resto de la app (ver EnsureOnboardingComplete y AuthModal::mount()):
        // el onboarding se completa dentro del AuthModal, nunca en una página aparte.
        return redirect(route('tienda').'?auth=onboarding')
            ->with('status', 'Te registraste correctamente. Revisa tu correo para verificar tu cuenta.');
    }
}
