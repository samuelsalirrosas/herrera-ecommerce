<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Filament (/admin) debe ser completamente independiente del login público
 * del ecommerce. Antes de este fix, ambos compartían el guard "web", así que
 * loguearse con otra cuenta en la web pisaba la sesión que Filament estaba
 * leyendo (ver diagnóstico: causa raíz confirmada en Filament\Http\Middleware
 * \Authenticate, que resuelve el usuario vía el guard del panel). Estos tests
 * cubren que, con el guard "admin" separado, eso ya no puede pasar.
 */
class FilamentAdminGuardIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function customer(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    public function test_logging_in_a_different_account_on_the_web_guard_does_not_affect_the_admin_guard_session(): void
    {
        $admin = $this->admin();
        $otherCustomer = $this->customer();

        // Login real en Filament (guard "admin"), como haría el panel.
        Auth::guard('admin')->login($admin);

        $this->assertTrue(Auth::guard('admin')->check());
        $this->assertTrue(Auth::guard('admin')->user()->is($admin));

        // Login real en la web pública con OTRA cuenta (guard "web"), mismo
        // mecanismo que UserAuthenticator::attempt() usa vía Auth::attempt().
        Auth::guard('web')->login($otherCustomer);

        // La sesión de Filament (guard "admin") no debe verse afectada.
        $this->assertTrue(Auth::guard('admin')->check());
        $this->assertTrue(Auth::guard('admin')->user()->is($admin));
    }

    public function test_logging_out_of_the_web_guard_does_not_affect_the_admin_guard_session(): void
    {
        $admin = $this->admin();
        $otherCustomer = $this->customer();

        Auth::guard('admin')->login($admin);
        Auth::guard('web')->login($otherCustomer);
        Auth::guard('web')->logout();

        $this->assertTrue(Auth::guard('admin')->check());
        $this->assertTrue(Auth::guard('admin')->user()->is($admin));
    }

    public function test_admin_logged_in_via_admin_guard_can_access_filament_panel(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'admin')->get('/admin');

        $response->assertSuccessful();
    }

    public function test_non_admin_authenticated_on_admin_guard_is_rejected_by_filament(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer, 'admin')->get('/admin');

        $response->assertForbidden();
    }

    public function test_being_authenticated_only_on_web_guard_does_not_grant_filament_access(): void
    {
        $admin = $this->admin();

        // Mismo usuario admin, pero autenticado en el guard "web" (como si
        // hubiera iniciado sesión en el ecommerce), no en "admin".
        $response = $this->actingAs($admin, 'web')->get('/admin');

        $response->assertRedirect();
        $response->assertStatus(302);
    }
}
