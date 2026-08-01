<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /admin/reclamos usaba el middleware genérico "auth" (guard "web") y no
 * validaba is_admin -- cualquier cliente logueado en el ecommerce podía
 * verla. Ahora exige el guard "admin" (mismo que Filament) y valida
 * is_admin explícitamente en el controller.
 */
class ReclamoAdminAccessTest extends TestCase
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

    public function test_admin_authenticated_on_admin_guard_can_view_reclamos(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'admin')->get('/admin/reclamos');

        $response->assertSuccessful();
    }

    public function test_customer_authenticated_only_on_web_guard_is_rejected(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer, 'web')->get('/admin/reclamos');

        $response->assertRedirect();
    }

    public function test_non_admin_user_authenticated_on_admin_guard_is_forbidden(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer, 'admin')->get('/admin/reclamos');

        $response->assertForbidden();
    }

    public function test_guest_is_rejected(): void
    {
        $response = $this->get('/admin/reclamos');

        $response->assertRedirect();
    }
}
