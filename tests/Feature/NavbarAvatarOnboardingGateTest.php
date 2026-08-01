<?php

namespace Tests\Feature;

use App\Livewire\AuthModal;
use App\Livewire\NavAuthStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NavbarAvatarOnboardingGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_hides_avatar_until_onboarding_completes_and_updates_without_a_refresh(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => null,
        ]);

        $nav = Livewire::actingAs($user)->test(NavAuthStatus::class);
        $nav->assertSee('Iniciar sesión');
        $nav->assertDontSee('Mi perfil');

        // Completa el onboarding a través del mismo componente/evento que usa la app real
        // (AuthModal::completeOnboarding -> finish() -> dispatch('auth-updated')).
        $modal = Livewire::actingAs($user)->test(AuthModal::class);
        $modal->set('obNombres', 'Ana')
            ->set('obApellidos', 'Torres')
            ->set('obCelular', '987654321')
            ->set('obFechaNacimiento', '1998-05-10')
            ->call('completeOnboarding');
        $modal->assertDispatched('auth-updated');

        // El navbar reacciona al evento SIN que nosotros llamemos a nada más -- así se
        // comporta en el navegador real, donde ambos componentes viven en la misma página.
        $nav->dispatch('auth-updated');
        $nav->assertDontSee('Iniciar sesión');
        $nav->assertSee('Mi perfil');

        $this->assertTrue($user->fresh()->hasCompletedOnboarding());
    }

    public function test_navbar_shows_avatar_immediately_for_a_user_who_already_onboarded(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => now(),
        ]);

        $nav = Livewire::actingAs($user)->test(NavAuthStatus::class);
        $nav->assertSee('Mi perfil');
        $nav->assertDontSee('Iniciar sesión');
    }

    public function test_navbar_shows_login_link_for_guests(): void
    {
        $nav = Livewire::test(NavAuthStatus::class);
        $nav->assertSee('Iniciar sesión');
        $nav->assertDontSee('Mi perfil');
    }
}
