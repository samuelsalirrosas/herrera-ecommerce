<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

/**
 * Bug encontrado en logs reales: el session_id que ve GoogleAuthController
 * ::callback() (dentro del popup) no coincidía con el que ve AuthModal
 * ::afterAuthenticated() (en la ventana padre) -- causa raíz confirmada por
 * reproducción directa: GOOGLE_REDIRECT_URI en .env es un valor ESTÁTICO
 * (http://localhost:8000/...) totalmente independiente del host que el
 * navegador use de verdad. Como el popup se abre con una URL relativa
 * (arranca en el mismo origen que la ventana padre), pero Google lo rebota
 * de vuelta a ese host fijo, si el usuario está probando en un origen
 * distinto (ej. 127.0.0.1:8000, el default real de "php artisan serve") el
 * popup termina en un origen distinto al de la ventana padre y deja de
 * compartir su cookie de sesión -- de ahí el mismatch.
 *
 * Fix: redirectUrl() explícito basado en route('auth.google.callback'), que
 * se resuelve contra el host REAL de cada request en vez del valor fijo de
 * .env. Estos tests protegen ese comportamiento.
 */
class GoogleOAuthRedirectUriTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirect_uri_sent_to_google_reflects_the_actual_request_host_not_a_hardcoded_value(): void
    {
        $response = $this->get('http://tienda-a.test/auth/google/redirect');

        $location = $response->headers->get('Location');
        $this->assertStringContainsString(
            'redirect_uri=' . urlencode('http://tienda-a.test/auth/google/callback'),
            $location
        );
    }

    public function test_redirect_uri_changes_when_the_request_host_changes(): void
    {
        $responseA = $this->get('http://tienda-a.test/auth/google/redirect');
        $responseB = $this->get('http://tienda-b.test/auth/google/redirect');

        $locationA = $responseA->headers->get('Location');
        $locationB = $responseB->headers->get('Location');

        // Si el redirect_uri fuera el valor estático de .env, ambas
        // respuestas mandarían exactamente el mismo redirect_uri sin
        // importar el host real -- justo el bug que reproducimos antes del
        // fix (confirmado con curl contra dos puertos distintos).
        $this->assertStringContainsString('tienda-a.test', $locationA);
        $this->assertStringContainsString('tienda-b.test', $locationB);
        $this->assertNotSame($locationA, $locationB);
    }

    public function test_session_persists_across_redirect_and_callback_when_the_host_stays_consistent(): void
    {
        // Usuario YA existente a propósito: desde la Opción A (ver
        // GoogleOAuthPendingSignupTest), una cuenta de Google nunca antes
        // vista ya no se loguea de inmediato en el callback -- queda
        // "pendiente" en sesión hasta completar el onboarding. Para esta
        // prueba (que es específicamente sobre continuidad de sesión entre
        // el popup y la ventana padre, el problema del Paso 1) usamos un
        // usuario ya existente, que sí sigue logueando de inmediato.
        $user = User::factory()->create([
            'google_id' => 'g-session-continuity',
            'email' => 'sesion.continua@example.com',
            'onboarding_completed_at' => now()->subDay(),
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-session-continuity',
            'name' => 'Sesion Continua',
            'email' => 'sesion.continua@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake([
            'people.googleapis.com/*' => Http::response([]),
        ]);

        // Mismo cliente de test (misma cookie jar) para las dos requests,
        // simulando popup y ventana padre en el MISMO origen -- el estado que
        // debe quedar garantizado ahora que redirect_uri ya no fuerza un
        // rebote a un host distinto.
        $this->get('/auth/google/redirect')->assertRedirect();
        $this->assertFalse(Auth::check());

        $this->get('/auth/google/callback')->assertOk();

        $this->assertTrue(Auth::check());
        $this->assertTrue(Auth::user()->is($user));
    }

    public function test_existing_onboarded_user_google_login_is_unaffected_by_the_redirect_url_fix(): void
    {
        $user = User::factory()->create([
            'google_id' => 'g-existing-unaffected',
            'email' => 'ya.onboarded.fix@example.com',
            'onboarding_completed_at' => now()->subDay(),
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-existing-unaffected',
            'name' => 'Usuario Existente',
            'email' => 'ya.onboarded.fix@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake(['people.googleapis.com/*' => Http::response([])]);

        $this->get('/auth/google/callback')->assertOk();

        $this->assertTrue(Auth::check());
        $this->assertTrue(Auth::user()->is($user));
    }
}
