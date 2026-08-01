<?php

namespace Tests\Feature;

use App\Livewire\AuthModal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cobertura de los dos casos negativos del formulario de registro que
 * AuthModal::rulesFor('register') ya validaba (regEmail con la regla "email",
 * regPasswordConfirmation con "same:regPassword") pero que no tenían test
 * propio -- el happy path ya está cubierto en
 * GoogleOnboardingPrefillTest::test_email_password_registration_collects_birth_date_and_skips_onboarding_modal().
 */
class AuthModalRegisterValidationTest extends TestCase
{
    use RefreshDatabase;

    private function fillValidRegisterForm(\Livewire\Features\SupportTesting\Testable $modal): void
    {
        $modal->set('regNombres', 'Pedro');
        $modal->set('regApellidos', 'Diaz');
        $modal->set('regEmail', 'pedro.diaz@example.com');
        $modal->set('regPassword', 'password123');
        $modal->set('regPasswordConfirmation', 'password123');
        $modal->set('regPhoneCountryCode', '+51');
        $modal->set('regCelular', '987654321');
        $modal->set('regFechaNacimiento', '1998-04-12');
    }

    public function test_invalid_email_format_blocks_register_and_shows_error(): void
    {
        $modal = Livewire::test(AuthModal::class);
        $this->fillValidRegisterForm($modal);
        $modal->set('regEmail', 'esto-no-es-un-correo');

        $modal->call('register');

        $modal->assertHasErrors(['regEmail' => 'email']);
        $modal->assertNotDispatched('close-auth-modal');
    }

    public function test_mismatched_password_confirmation_blocks_register_with_exact_message(): void
    {
        $modal = Livewire::test(AuthModal::class);
        $this->fillValidRegisterForm($modal);
        $modal->set('regPasswordConfirmation', 'unaContraseñaDistinta');

        $modal->call('register');

        $modal->assertHasErrors(['regPasswordConfirmation' => 'same']);
        $modal->assertNotDispatched('close-auth-modal');

        $html = $modal->html();
        $this->assertStringContainsString('Las contraseñas no coinciden.', $html);
    }
}
