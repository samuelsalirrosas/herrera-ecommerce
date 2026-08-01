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
 * Los 4 campos del onboarding (Nombres, Apellidos, Celular, Fecha de
 * nacimiento) son obligatorios sin excepción, incluso los que vienen
 * prellenados desde Google -- si el usuario los borra o nunca completa el
 * Celular (el único que Google no provee), completeOnboarding() debe
 * rechazar el submit, no crear ningún User y no cerrar el modal.
 *
 * Las reglas ya existían en AuthModal::rulesFor('onboarding') y
 * completeOnboarding() ya llama a $this->validate() como primera línea
 * (antes de cualquier lógica de creación/login) -- confirmado con
 * reproducción directa antes de escribir este archivo. Estos tests dejan
 * ese comportamiento cubierto permanentemente.
 */
class OnboardingValidationTest extends TestCase
{
    use RefreshDatabase;

    private function pendingGoogleModal(array $socialiteOverrides = [], array $birthdays = []): \Livewire\Features\SupportTesting\Testable
    {
        Socialite::fake('google', SocialiteUser::fake(array_merge([
            'id' => 'g-validation-' . uniqid(),
            'name' => 'Persona Nueva',
            'email' => 'persona.nueva.' . uniqid() . '@example.com',
            'token' => 'fake-access-token',
        ], $socialiteOverrides)));

        Http::fake([
            'people.googleapis.com/*' => Http::response(
                $birthdays ? ['birthdays' => $birthdays] : []
            ),
        ]);

        $this->get('/auth/google/callback')->assertOk();

        $modal = Livewire::test(AuthModal::class);
        $modal->call('handleGoogleSuccess');

        return $modal;
    }

    public function test_google_new_user_submitting_with_all_fields_empty_is_rejected(): void
    {
        $modal = $this->pendingGoogleModal(['name' => '']);

        $modal->set('obNombres', '');
        $modal->set('obApellidos', '');
        $modal->set('obCelular', '');
        $modal->set('obFechaNacimiento', '');
        $modal->call('completeOnboarding');

        $modal->assertHasErrors(['obNombres', 'obApellidos', 'obCelular', 'obFechaNacimiento']);
        $modal->assertNotDispatched('close-auth-modal');
        $modal->assertNotDispatched('auth-updated');

        $this->assertFalse(Auth::check());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_new_user_leaving_only_celular_empty_is_rejected(): void
    {
        // Reproduce el caso real reportado: Google prellena Nombres,
        // Apellidos y Fecha de nacimiento -- el único campo que el usuario
        // debe llenar a mano es Celular. Si le da clic a "Continuar" sin
        // tocarlo, debe rechazarse igual que con todos los campos vacíos.
        $modal = $this->pendingGoogleModal(
            ['name' => 'Carla Ruiz'],
            [['date' => ['year' => 1995, 'month' => 7, 'day' => 14]]]
        );

        $modal->assertSet('obNombres', 'Carla');
        $modal->assertSet('obApellidos', 'Ruiz');
        $modal->assertSet('obFechaNacimiento', '1995-07-14');
        $modal->assertSet('obCelular', '');

        $modal->call('completeOnboarding');

        $modal->assertHasErrors(['obCelular']);
        $modal->assertHasNoErrors(['obNombres', 'obApellidos', 'obFechaNacimiento']);
        $modal->assertNotDispatched('close-auth-modal');

        $this->assertFalse(Auth::check());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_new_user_clearing_a_prefilled_field_is_rejected(): void
    {
        // El usuario borra a mano un campo que SÍ venía prellenado (Nombres).
        $modal = $this->pendingGoogleModal(
            ['name' => 'Diego Paz'],
            [['date' => ['year' => 1990, 'month' => 5, 'day' => 20]]]
        );

        $modal->assertSet('obNombres', 'Diego');

        $modal->set('obNombres', '');
        $modal->set('obCelular', '987654321');
        $modal->call('completeOnboarding');

        $modal->assertHasErrors(['obNombres']);
        $modal->assertNotDispatched('close-auth-modal');

        $this->assertFalse(Auth::check());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_new_user_submitting_with_all_fields_filled_is_accepted(): void
    {
        $modal = $this->pendingGoogleModal(
            ['name' => 'Rosa Vega', 'email' => 'rosa.vega.completo@example.com'],
            [['date' => ['year' => 1988, 'month' => 3, 'day' => 3]]]
        );

        $modal->assertSet('obNombres', 'Rosa');
        $modal->assertSet('obApellidos', 'Vega');
        $modal->assertSet('obFechaNacimiento', '1988-03-03');

        $modal->set('obCelular', '987654321');
        $modal->call('completeOnboarding');

        $modal->assertHasNoErrors();
        $modal->assertDispatched('close-auth-modal');
        $modal->assertDispatched('auth-updated');

        $this->assertTrue(Auth::check());
        $user = User::where('email', 'rosa.vega.completo@example.com')->firstOrFail();
        $this->assertTrue(Auth::user()->is($user));
        $this->assertSame('Rosa', explode(' ', $user->name)[0]);
        $this->assertSame('987654321', $user->phone);
        $this->assertSame('1988-03-03', $user->birth_date->format('Y-m-d'));
        $this->assertNotNull($user->onboarding_completed_at);
    }

    public function test_already_authenticated_user_submitting_empty_onboarding_is_rejected_and_stays_incomplete(): void
    {
        // Camino "ya logueado" (ej. registro por email/contraseña): mismo
        // requisito -- no puede avanzar con campos vacíos.
        $user = User::factory()->create([
            'name' => 'Pedro Diaz',
            'onboarding_completed_at' => null,
        ]);

        $modal = Livewire::actingAs($user)->test(AuthModal::class);
        $modal->set('obNombres', '');
        $modal->set('obApellidos', '');
        $modal->set('obCelular', '');
        $modal->set('obFechaNacimiento', '');
        $modal->call('completeOnboarding');

        $modal->assertHasErrors(['obNombres', 'obApellidos', 'obCelular', 'obFechaNacimiento']);
        $modal->assertNotDispatched('close-auth-modal');

        $user->refresh();
        $this->assertFalse($user->hasCompletedOnboarding());
    }
}
