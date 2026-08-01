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

class GoogleOnboardingPopupTimingTest extends TestCase
{
    use RefreshDatabase;

    // A diferencia de GoogleOnboardingPrefillTest (que hace actingAs($user) explícito antes de
    // probar el modal), esto reproduce el timing real del popup: el AuthModal se monta como
    // INVITADO -- igual que en la página real, ANTES de que el usuario toque el botón de Google --
    // y solo DESPUÉS llega, en una request HTTP totalmente separada, el callback de Google (tal
    // como lo haría el popup). Existe para descartar que el prefill dependa de que el componente
    // ya conociera al usuario de antemano, o de algún orden de ejecución que actingAs() esconde.
    public function test_prefill_on_already_mounted_modal_after_separate_popup_callback_request(): void
    {
        $modal = Livewire::test(AuthModal::class);
        $this->assertFalse(Auth::check());

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'g-real-flow',
            'name' => 'Nueva Persona',
            'email' => 'nueva.persona@example.com',
            'token' => 'fake-access-token',
        ]));

        Http::fake([
            'people.googleapis.com/*' => Http::response([
                'birthdays' => [
                    ['date' => ['year' => 1999, 'month' => 12, 'day' => 25]],
                ],
            ]),
        ]);

        $this->get('/auth/google/callback')->assertOk();

        // Cuenta nunca vista antes: no se crea el User todavía -- queda
        // pendiente en sesión hasta que se complete el onboarding (ver
        // GoogleAuthController::callback() y AuthModal::completeOnboarding()).
        $this->assertDatabaseMissing('users', ['email' => 'nueva.persona@example.com']);
        $this->assertFalse(Auth::check());
        $this->assertSame('Nueva Persona', session('pending_google_signup.name'));
        $this->assertSame('1999-12-25', session('pending_google_signup.birth_date'));

        $modal->call('handleGoogleSuccess');

        $modal->assertSet('obNombres', 'Nueva');
        $modal->assertSet('obApellidos', 'Persona');
        $modal->assertSet('obFechaNacimiento', '1999-12-25');

        $modal->set('obCelular', '987654321');
        $modal->call('completeOnboarding');

        $this->assertTrue(Auth::check());
        $user = User::where('email', 'nueva.persona@example.com')->firstOrFail();
        $this->assertSame('Nueva Persona', $user->name);
        $this->assertSame('1999-12-25', $user->birth_date->format('Y-m-d'));
        $this->assertNotNull($user->onboarding_completed_at);
    }
}
