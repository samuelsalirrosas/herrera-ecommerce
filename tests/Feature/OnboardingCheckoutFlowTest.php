<?php

namespace Tests\Feature;

use App\Livewire\AuthModal;
use App\Livewire\CartComponent;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingCheckoutFlowTest extends TestCase
{
    // DatabaseTransactions no migra la BD -- falla con "no such table" en sqlite
    // :memory: si corre solo o antes que cualquier test con RefreshDatabase.
    // Infraestructura preexistente, no relacionada al cambio de i18n.
    use RefreshDatabase;

    public function test_full_flow_onboarding_then_checkout(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => null,
        ]);

        $product = Product::create([
            'category_id' => null,
            'name' => 'Producto Test',
            'slug' => 'producto-test',
            'brand' => 'Marca',
            'price' => 20,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        session(['cart' => [
            $product->id => ['qty' => 1],
        ]]);

        // Antes de completar el onboarding, el botón debe pedir el paso pendiente.
        $cart = Livewire::test(CartComponent::class);
        $cart->assertSee('Proceder al Pago');

        // Step 1: clic en "Proceder al pago" sin onboarding completo -> abre el modal.
        $cart->call('irAlCheckout');
        $cart->assertDispatched('open-onboarding-modal');
        $cart->assertSet('step', 1);

        // Step 2: se llena el onboarding desde el modal (AuthModal, instancia aparte,
        // igual que en la app real).
        $modal = Livewire::test(AuthModal::class);
        $modal->set('obNombres', 'Juan');
        $modal->set('obApellidos', 'Perez');
        $modal->set('obCelular', '987654321');
        $modal->set('obFechaNacimiento', '1990-01-01');
        $modal->call('completeOnboarding');
        $modal->assertDispatched('close-auth-modal');
        $modal->assertDispatched('auth-updated');

        $user->refresh();
        $this->assertTrue($user->hasCompletedOnboarding());

        // Step 3: el navegador entrega el evento de ventana 'auth-updated' a la MISMA
        // instancia de CartComponent que sigue viva en el DOM (checkoutPending quedó
        // en true desde irAlCheckout en el paso 1, persistido vía hidratación de Livewire).
        $cart->call('onAuthUpdated');
        $cart->assertSet('step', 2);
    }

    public function test_checkout_button_says_continuar_when_onboarding_already_completed(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => now(),
        ]);

        $product = Product::create([
            'category_id' => null,
            'name' => 'Producto Test 2',
            'slug' => 'producto-test-2',
            'brand' => 'Marca',
            'price' => 15,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        session(['cart' => [
            $product->id => ['qty' => 1],
        ]]);

        $cart = Livewire::test(CartComponent::class);
        $cart->assertSee('Continuar');
        $cart->assertDontSee('Proceder al Pago');

        $cart->call('irAlCheckout');
        $cart->assertNotDispatched('open-onboarding-modal');
        $cart->assertSet('step', 2);
    }

    public function test_checkout_button_says_continuar_for_guests(): void
    {
        $product = Product::create([
            'category_id' => null,
            'name' => 'Producto Test 3',
            'slug' => 'producto-test-3',
            'brand' => 'Marca',
            'price' => 12,
            'is_active' => true,
        ]);

        session(['cart' => [
            $product->id => ['qty' => 1],
        ]]);

        $cart = Livewire::test(CartComponent::class);
        $cart->assertSee('Continuar');
        $cart->assertDontSee('Proceder al Pago');
    }
}
