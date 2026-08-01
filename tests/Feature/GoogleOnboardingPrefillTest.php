<?php

namespace Tests\Feature;

use App\Livewire\AuthModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Requisito de negocio: una cuenta de Google NUNCA vista antes no debe
 * persistirse (ni loguearse) hasta que el usuario complete y guarde el
 * onboarding -- ver GoogleAuthController::callback() (deja los datos
 * "pendientes" en sesión) y AuthModal::completeOnboarding() (recién ahí crea
 * el User real). Antes de este cambio, el callback creaba el User de
 * inmediato; estos tests reflejan el comportamiento nuevo.
 *
 * Nota: usa RefreshDatabase (antes usaba DatabaseTransactions, que no migra
 * la BD y hacía fallar estos tests con "no such table" si corrían solos o
 * primero en la suite -- infraestructura preexistente, no relacionada a
 * este cambio, pero corregida acá para que el archivo sea ejecutable).
 */
class GoogleOnboardingPrefillTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_google_user_with_public_birthday_gets_it_prefilled(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-123',
            'name' => 'Carla Ruiz',
            'email' => 'carla.ruiz@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake([
            'people.googleapis.com/*' => Http::response([
                'birthdays' => [
                    ['date' => ['year' => 1995, 'month' => 7, 'day' => 14]],
                ],
            ]),
        ]);

        $response = $this->get('/auth/google/callback');
        $response->assertOk();

        // Todavía no se creó ningún User ni se logueó a nadie: los datos de
        // Google quedan "pendientes" en sesión hasta que se guarde el onboarding.
        $this->assertFalse(Auth::check());
        $this->assertDatabaseMissing('users', ['email' => 'carla.ruiz@example.com']);
        $this->assertSame('1995-07-14', session('pending_google_signup.birth_date'));

        // El AuthModal la debe leer de la sesión pendiente y prellenarla (editable).
        $modal = Livewire::test(AuthModal::class);
        $modal->call('handleGoogleSuccess');
        $modal->assertSet('obNombres', 'Carla');
        $modal->assertSet('obApellidos', 'Ruiz');
        $modal->assertSet('obFechaNacimiento', '1995-07-14');

        // Recién al completar el onboarding se crea el User real y se loguea.
        $modal->set('obCelular', '987654321');
        $modal->call('completeOnboarding');

        $this->assertTrue(Auth::check());
        $user = User::where('email', 'carla.ruiz@example.com')->firstOrFail();
        $this->assertTrue(Auth::user()->is($user));
        $this->assertSame('1995-07-14', $user->birth_date->format('Y-m-d'));
        $this->assertNotNull($user->onboarding_completed_at);
    }

    public function test_new_google_user_without_public_birthday_leaves_field_empty_without_error(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-456',
            'name' => 'Luis Mora',
            'email' => 'luis.mora@example.com',
            'token' => 'fake-access-token',
        ]));

        // Google no expone el campo en absoluto (privado / no configurado).
        Http::fake([
            'people.googleapis.com/*' => Http::response([]),
        ]);

        $response = $this->get('/auth/google/callback');
        $response->assertOk();

        $this->assertNull(session('pending_google_signup.birth_date'));
        $this->assertDatabaseMissing('users', ['email' => 'luis.mora@example.com']);

        $modal = Livewire::test(AuthModal::class);
        $modal->call('handleGoogleSuccess');
        $modal->assertSet('obFechaNacimiento', '');
    }

    public function test_google_birthday_without_year_is_ignored(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-789',
            'name' => 'Diego Paz',
            'email' => 'diego.paz@example.com',
            'token' => 'fake-access-token',
        ]));

        // Cumpleaños recurrente sin año (formato válido de Google, pero inservible
        // como fecha de nacimiento real).
        Http::fake([
            'people.googleapis.com/*' => Http::response([
                'birthdays' => [
                    ['date' => ['month' => 7, 'day' => 14]],
                ],
            ]),
        ]);

        $response = $this->get('/auth/google/callback');
        $response->assertOk();

        $this->assertNull(session('pending_google_signup.birth_date'));
        $this->assertDatabaseMissing('users', ['email' => 'diego.paz@example.com']);
    }

    public function test_people_api_failure_does_not_break_the_flow(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-999',
            'name' => 'Rosa Vega',
            'email' => 'rosa.vega@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake([
            'people.googleapis.com/*' => Http::response('error', 500),
        ]);

        $response = $this->get('/auth/google/callback');
        $response->assertOk();

        // La falla de la People API no debe romper nada: el callback sigue
        // dejando los datos pendientes en sesión (sin fecha de nacimiento).
        $this->assertFalse(Auth::check());
        $this->assertSame('rosa.vega@example.com', session('pending_google_signup.email'));
        $this->assertNull(session('pending_google_signup.birth_date'));
    }

    public function test_returning_user_who_already_onboarded_is_not_reprompted_and_keeps_their_data(): void
    {
        // Reproduce el caso real encontrado en storage/logs/laravel.log (cuenta
        // "virtualsombra.00@gmail.com", google_id 104888728380987722438): un usuario
        // que YA completó el onboarding hace días vuelve a loguearse con Google.
        // No debe reabrirse el onboarding ni pisarse nombre/fecha con lo que venga
        // de Google -- eso protegería datos que el usuario ya haya editado a mano.
        // Usuario YA EXISTENTE: sigue logueándose de inmediato, sin pasar por el
        // camino "pendiente en sesión" (ese solo aplica a cuentas nunca vistas).
        $user = User::factory()->create([
            'name' => 'Nombre Editado A Mano',
            'email' => 'ya.onboarded@example.com',
            'google_id' => 'g-existing',
            'birth_date' => '2000-01-01',
            'onboarding_completed_at' => now()->subDays(4),
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-existing',
            'name' => 'Nombre Que Manda Google Ahora',
            'email' => 'ya.onboarded@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake([
            'people.googleapis.com/*' => Http::response([
                'birthdays' => [
                    ['date' => ['year' => 1988, 'month' => 3, 'day' => 3]],
                ],
            ]),
        ]);

        $response = $this->get('/auth/google/callback');
        $response->assertOk();

        // Sigue logueando de inmediato -- comportamiento sin cambios.
        $this->assertTrue(Auth::check());
        $this->assertNull(session('pending_google_signup'));

        $user->refresh();
        $this->assertSame('Nombre Editado A Mano', $user->name);
        $this->assertSame('2000-01-01', $user->birth_date->format('Y-m-d'));

        $modal = Livewire::actingAs($user)->test(AuthModal::class);
        $modal->call('handleGoogleSuccess');
        $modal->assertNotDispatched('switch-onboarding-view');
        $modal->assertDispatched('close-auth-modal');
    }

    public function test_abandoning_the_onboarding_modal_leaves_no_user_created(): void
    {
        // Requisito de negocio: si el usuario cierra/abandona el modal de
        // onboarding sin guardarlo, no debe quedar ningún rastro -- ni User
        // en BD, ni sesión autenticada. Simulamos el abandono simplemente NO
        // llamando a completeOnboarding() después del callback.
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-abandona',
            'name' => 'Se Arrepiente',
            'email' => 'se.arrepiente@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake(['people.googleapis.com/*' => Http::response([])]);

        $this->get('/auth/google/callback')->assertOk();

        $modal = Livewire::test(AuthModal::class);
        $modal->call('handleGoogleSuccess');
        $modal->assertSet('obNombres', 'Se');

        // El usuario cierra el modal acá -- nunca llama a completeOnboarding().
        $this->assertFalse(Auth::check());
        $this->assertDatabaseMissing('users', ['email' => 'se.arrepiente@example.com']);
        $this->assertDatabaseMissing('users', ['google_id' => 'g-abandona']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_password_registration_collects_birth_date_and_skips_onboarding_modal(): void
    {
        // Registro por email/contraseña vía el propio AuthModal: desde que el
        // celular y la fecha de nacimiento se piden en el mismo formulario de
        // "Crea tu cuenta" (ver AuthModal::register() y
        // UserAuthenticator::register()), el usuario queda con el onboarding
        // completo de una sola vez -- afterAuthenticated() ve
        // hasCompletedOnboarding() en true y cierra el modal directo, sin pasar
        // por switch-onboarding-view. Este camino nunca pasa por
        // prefillOnboarding(), así que $this->obFechaNacimiento (la propiedad del
        // formulario de ONBOARDING, no la de registro) queda vacía -- no es un
        // prefill fallido, es que ese formulario nunca se usó en este flujo.
        $modal = Livewire::test(AuthModal::class);
        $modal->set('regNombres', 'Pedro');
        $modal->set('regApellidos', 'Diaz');
        $modal->set('regEmail', 'pedro.diaz@example.com');
        $modal->set('regPassword', 'password123');
        $modal->set('regPasswordConfirmation', 'password123');
        $modal->set('regPhoneCountryCode', '+51');
        $modal->set('regCelular', '987654321');
        $modal->set('regFechaNacimiento', '1998-04-12');
        $modal->call('register');

        $modal->assertSet('obFechaNacimiento', '');
        $modal->assertNotDispatched('switch-onboarding-view');
        $modal->assertDispatched('close-auth-modal');
        $modal->assertDispatched('auth-updated');

        $user = User::where('email', 'pedro.diaz@example.com')->firstOrFail();
        $this->assertSame('1998-04-12', $user->birth_date->format('Y-m-d'));
        $this->assertSame('987654321', $user->phone);
        $this->assertSame('+51', $user->phone_country_code);
        $this->assertNotNull($user->onboarding_completed_at);
    }
}
