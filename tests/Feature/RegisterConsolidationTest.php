<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegisterConsolidationTest extends TestCase
{
    // DatabaseTransactions no migra la BD -- falla con "no such table" en sqlite
    // :memory: si corre solo o antes que cualquier test con RefreshDatabase.
    // Infraestructura preexistente, no relacionada al cambio de i18n.
    use RefreshDatabase;

    public function test_register_redirects_into_the_auth_modal_onboarding_view_not_a_standalone_page(): void
    {
        $response = $this->post('/es/registro', [
            'nombres' => 'Ana',
            'apellidos' => 'Torres',
            'email' => 'ana.torres@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('tienda', ['locale' => 'es']).'?auth=onboarding');
        $this->assertTrue(Auth::check());
        $this->assertFalse(Auth::user()->hasCompletedOnboarding());
    }

    public function test_standalone_onboarding_page_no_longer_exists(): void
    {
        $this->assertFalse(Route::has('onboarding.show'));
    }
}
