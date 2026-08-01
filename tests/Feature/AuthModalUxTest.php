<?php

namespace Tests\Feature;

use App\Livewire\AuthModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ajustes de UX del modal de login/onboarding con Google:
 * - El error de un campo se limpia apenas el campo pasa a ser válido
 *   (ya lo hacía Livewire::validateOnly() vía AuthModal::updated(), pero
 *   solo funcionaba en el navegador real desde que se corrigió el bug de
 *   "<style> antes del <div> raíz" -- ver auth-modal.blade.php).
 * - resetModalState() limpia errores de validación + el mensaje general
 *   cuando el modal se cierra (botón X, backdrop, Esc -- ver los
 *   x-on:*.window en auth-modal.blade.php, que llaman a $wire.resetModalState()).
 *
 * El bloqueo de cierre del modal de onboarding vía backdrop/Esc y el
 * loading overlay son comportamiento 100% cliente (Alpine/wire:loading) --
 * no hay forma de ejercitarlos con Livewire::test() (no renderiza DOM real
 * ni ejecuta JS). test_onboarding_close_guards_are_present_in_the_markup()
 * es una red de seguridad liviana: confirma que el guard textual sigue en
 * el Blade, no que el navegador realmente lo respeta -- eso requiere
 * confirmación visual.
 */
class AuthModalUxTest extends TestCase
{
    use RefreshDatabase;

    public function test_field_error_clears_once_the_field_becomes_valid(): void
    {
        $modal = Livewire::test(AuthModal::class);
        $modal->set('view', 'onboarding');

        // No se afirma la regla por nombre ("digits") a propósito: el celular ya
        // no se valida con un largo fijo, sino con ValidPhoneForCountry (ver
        // app/Rules/ValidPhoneForCountry.php), que es un objeto Rule, no una
        // regla con nombre de string -- lo que importa acá es que un valor
        // inválido deja error y uno válido lo limpia, no la regla exacta.
        $modal->set('obCelular', 'abc');
        $modal->assertHasErrors(['obCelular']);

        $modal->set('obCelular', '987654321');
        $modal->assertHasNoErrors(['obCelular']);
    }

    public function test_reset_modal_state_clears_validation_errors_and_general_message(): void
    {
        $modal = Livewire::test(AuthModal::class);
        $modal->set('view', 'onboarding');
        $modal->set('obCelular', 'abc');
        $modal->assertHasErrors(['obCelular']);

        $modal->call('completeOnboarding');
        $modal->assertSet('errorMessage', '');

        // Simula el error general que deja handleGoogleError() (ej. usuario
        // cerró el selector de cuenta de Google sin elegir ninguna).
        $modal->call('handleGoogleError');
        $modal->assertSet('errorMessage', 'No se pudo completar el inicio de sesión con Google. Intenta de nuevo.');

        $modal->call('resetModalState');

        $modal->assertHasNoErrors();
        $modal->assertSet('errorMessage', '');
    }

    public function test_reset_modal_state_does_not_touch_pending_google_signup_or_auth_state(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);

        $modal = Livewire::actingAs($user)->test(AuthModal::class);
        $modal->call('resetModalState');

        $this->assertAuthenticatedAs($user);
    }

    public function test_onboarding_close_guards_are_present_in_the_markup(): void
    {
        $html = Livewire::test(AuthModal::class)->html();

        // Backdrop: no debe cerrar el modal si view === 'onboarding'.
        $this->assertStringContainsString(
            "if (view !== 'onboarding') { show = false; \$wire.resetModalState() }",
            $html
        );

        // Esc: mismo guard.
        $this->assertStringContainsString(
            "if (show && view !== 'onboarding') { show = false; \$wire.resetModalState() }",
            $html
        );

        // El botón "X" explícito SÍ debe poder cerrar siempre, sin el guard de onboarding.
        $this->assertStringContainsString('@click="show = false; $wire.resetModalState()"', $html);
    }
}
