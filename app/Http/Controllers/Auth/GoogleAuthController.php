<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        // user.birthday.read: para prellenar la fecha de nacimiento del onboarding
        // (ver fetchBirthDate()). Es un scope "sensible" -- muchos usuarios no lo
        // tienen público, en ese caso Google simplemente no devuelve el campo.
        //
        // redirectUrl() explícito (en vez de dejar que Socialite use el
        // GOOGLE_REDIRECT_URI estático de .env): el popup se abre con una URL
        // relativa (window.open('/auth/google/redirect', ...)), así que arranca
        // en el MISMO origen que la ventana padre. Si de ahí en adelante Google
        // nos rebota a un host fijo distinto al que el usuario realmente está
        // usando (ej. probando en 127.0.0.1:8000 mientras .env dice
        // localhost:8000 -- exactamente el caso de "php artisan serve" con sus
        // valores por defecto), el popup termina en un origen distinto al de la
        // ventana padre y deja de compartir la cookie de sesión con ella: de ahí
        // el mismatch de session_id visto en los logs. Usar route() ata el
        // redirect_uri al host real de ESTA request, así que el popup nunca se
        // sale del origen en el que arrancó.
        return Socialite::driver('google')
            ->redirectUrl(route('auth.google.callback'))
            ->scopes(['https://www.googleapis.com/auth/user.birthday.read'])
            ->redirect();
    }

    /**
     * Este callback solo se abre dentro del popup de Google (ver AuthModal).
     * Nunca redirige: le avisa a la ventana que lo abrió (window.opener) y se cierra solo.
     */
    public function callback()
    {
        try {
            // Mismo redirectUrl() que en redirect() -- Google exige que el
            // redirect_uri del intercambio de token coincida EXACTO con el que
            // se usó para pedir el código, o rechaza todo el intercambio.
            $googleUser = Socialite::driver('google')
                ->redirectUrl(route('auth.google.callback'))
                ->user();
        } catch (\Throwable $e) {
            return view('auth.google-popup-close', ['success' => false]);
        }

        // TEMPORAL: para confirmar exactamente qué payload manda Google antes de ajustar el mapeo de nombre.
        // session_id incluido para diagnosticar el bug "onboarding llega vacío con cuenta nueva":
        // debe coincidir con el session_id que loguea AuthModal::afterAuthenticated() en la
        // request que dispara el popup al cerrarse -- si no coincide, la ventana padre nunca
        // pudo haber visto este login (cookie de sesión distinta entre popup y ventana padre).
        Log::info('Google OAuth payload', [
            'session_id' => session()->getId(),
            'name' => $googleUser->getName(),
            'nickname' => $googleUser->getNickname(),
            'email' => $googleUser->getEmail(),
            'avatar' => $googleUser->getAvatar(),
            'raw' => $googleUser->user,
        ]);

        // Google entrega el nombre completo en un solo campo (no separa nombre/apellido
        // para Socialite). Nunca lo truncamos: si no hay nada útil, cae a "Usuario".
        $googleName = $googleUser->getName() ?: $googleUser->getNickname() ?: 'Usuario';

        $user = User::where('google_id', $googleUser->getId())->first();

        if (! $user) {
            $user = User::where('email', $googleUser->getEmail())->first();
        }

        if ($user) {
            // Fila ya existente (sin importar si ya completó el onboarding o no) --
            // comportamiento sin cambios: se actualiza y se loguea de inmediato,
            // igual que antes de este fix.
            $user->google_id ??= $googleUser->getId();

            // Si el avatar guardado no es ya una copia local, se (re)descarga.
            // Cubre tanto al usuario nuevo (avatar null) como a filas viejas que
            // quedaron con la URL de googleusercontent.com tal cual (ver
            // downloadAvatar() para por qué eso rompe intermitentemente).
            if (! $user->avatar || ! str_starts_with($user->avatar, '/storage/')) {
                $user->avatar = $this->downloadAvatar($googleUser->getAvatar()) ?? $user->avatar;
            }

            $user->email_verified_at ??= now();

            // Solo refrescamos nombre/fecha de nacimiento si todavía no completó el
            // onboarding: así no pisamos datos que el usuario ya haya editado a mano.
            if (! $user->hasCompletedOnboarding()) {
                $user->name = $googleName;
                $user->birth_date ??= $this->fetchBirthDate($googleUser->token);
            }

            $user->save();
            Auth::login($user, remember: true);
        } else {
            // Cuenta de Google nunca vista antes: NO se crea el User ni se loguea
            // todavía. Los datos quedan en sesión, "pendientes de onboarding" --
            // AuthModal::completeOnboarding() recién crea el registro (y loguea)
            // cuando el usuario guarda el formulario. Si abandona el modal sin
            // completarlo, estos datos de sesión simplemente expiran con la
            // sesión: no queda ningún User huérfano en BD ni sesión autenticada.
            session()->put('pending_google_signup', [
                'google_id' => $googleUser->getId(),
                'name' => $googleName,
                'email' => $googleUser->getEmail(),
                'avatar' => $this->downloadAvatar($googleUser->getAvatar()),
                'birth_date' => $this->fetchBirthDate($googleUser->token),
            ]);
        }

        return view('auth.google-popup-close', ['success' => true]);
    }

    /**
     * Descarga el avatar de Google y lo guarda en storage/public, devolviendo
     * la URL local. Las URLs de lh3.googleusercontent.com (formato
     * "/a/ACg8ocK...") son transitorias y atadas a la sesión de Google que las
     * generó: Google las rate-limita (429) o las invalida con el tiempo, así
     * que hotlinkearlas directo en el <img> del navbar (nav-auth-status.blade.php)
     * hacía que el avatar se rompiera de forma intermitente. Descargar una sola
     * vez acá y servir desde nuestro propio storage evita depender de esos
     * límites. Si la descarga falla, se retorna null y la vista cae al fallback
     * de iniciales (ya contemplado en la vista) -- no rompe el login.
     */
    private function downloadAvatar(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        try {
            $response = Http::timeout(5)->get($url);
        } catch (\Throwable $e) {
            Log::warning('No se pudo descargar el avatar de Google', [
                'url' => $url,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Google devolvió un error al descargar el avatar', [
                'url' => $url,
                'status' => $response->status(),
            ]);

            return null;
        }

        $extension = match ($response->header('Content-Type')) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $path = 'avatars/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, $response->body());

        return Storage::url($path);
    }

    /**
     * Fecha de nacimiento vía Google People API (no viene en el userinfo estándar
     * de OAuth). Requiere el scope user.birthday.read (ver redirect()) y que el
     * usuario la tenga pública -- si no, o si la llamada falla, no rompe el login:
     * simplemente no hay con qué prellenar el campo y el usuario lo completa a mano.
     */
    private function fetchBirthDate(?string $accessToken): ?string
    {
        if (! $accessToken) {
            // TEMPORAL: diagnóstico "fetchBirthDate() nunca trae la fecha".
            Log::info('fetchBirthDate: sin access token, no se llama a la People API', [
                'access_token_present' => false,
            ]);

            return null;
        }

        try {
            $response = Http::withToken($accessToken)
                ->get('https://people.googleapis.com/v1/people/me', [
                    'personFields' => 'birthdays',
                ]);
        } catch (\Throwable $e) {
            // TEMPORAL: ver comentario arriba.
            Log::info('fetchBirthDate: excepción al llamar a la People API', [
                'exception' => $e->getMessage(),
            ]);

            return null;
        }

        // TEMPORAL: status HTTP + body crudo tal cual los devuelve Google, antes de
        // cualquier parseo/filtrado -- para distinguir "200 sin birthdays públicos"
        // de "401/403 por scope no autorizado" de cualquier otra cosa.
        Log::info('fetchBirthDate: respuesta de la People API', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if (! $response->successful()) {
            return null;
        }

        foreach ($response->json('birthdays', []) as $birthday) {
            $date = $birthday['date'] ?? [];

            // Algunas entradas de Google solo traen día/mes (cumpleaños recurrente,
            // sin año) -- no sirven como fecha de nacimiento real, se descartan.
            if (empty($date['year']) || empty($date['month']) || empty($date['day'])) {
                continue;
            }

            return sprintf('%04d-%02d-%02d', $date['year'], $date['month'], $date['day']);
        }

        return null;
    }
}
