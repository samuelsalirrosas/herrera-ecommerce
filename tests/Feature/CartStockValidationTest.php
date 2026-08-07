<?php

namespace Tests\Feature;

use App\Livewire\CartComponent;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chequeo SUAVE de stock en /carrito -- ver CartComponent::$stockIssues,
 * poblado en cada loadCart() (item por item, sin punto de venta resuelto
 * todavía, suma todos los puntos activos). 'out' (sin stock) se pinta
 * apagado/informativo y se mueve al final de la lista, sin acción que
 * resolver a mano. 'partial' (queda menos de lo pedido) se autoajusta solo
 * -- ver CheckoutStockValidationTest para el chequeo DURO (el que de verdad
 * puede bloquear la creación del pedido, en Step 3).
 */
class CartStockValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConPuntoDeVenta(): User
    {
        // Un solo punto de retiro activo -- el total sumado por
        // availableQuantity() (sin location) es exactamente su cantidad.
        PickupPoint::create([
            'name' => 'Sede Test',
            'address' => 'Av. Test 123',
            'schedule_text' => 'Lun a sáb',
            'departamento' => 'Junin',
            'is_headquarters' => true,
            'is_default' => true,
        ]);

        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);

        return $user;
    }

    protected function crearProductoConStock(int $stock, string $nombre = 'Cafe Test'): Product
    {
        $producto = Product::create([
            'category_id' => null,
            'name' => $nombre,
            'slug' => str($nombre)->slug() . '-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);

        $producto->stocks()->update(['quantity' => $stock]);

        return $producto;
    }

    public function test_producto_sin_stock_muestra_alerta_informativa_y_bloquea_proceder(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(0);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(CartComponent::class);

        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $this->assertSame('out', $issues[array_key_first($issues)]['status']);
        $test->assertSee('Agotado temporalmente');
        // Banner puramente informativo: sin botón "Eliminar" (ver clase
        // .cart-stock-alert-action, ya no se pinta) -- reemplazado por la
        // acción positiva "Notificarme". No se puede usar
        // assertDontSee('Eliminar') a secas: el tacho de la fila (que sigue
        // activo a propósito) trae el title "Eliminar producto".
        $test->assertDontSee('cart-stock-alert-action', false);
        $test->assertSee('Notificarme');
        // Ítem sin stock movido al final, bajo su propio subtítulo.
        $test->assertSee('No disponibles para esta compra');

        // El paso ($step) no debe avanzar mientras haya un problema, ni
        // siquiera si el cliente ya está logueado con onboarding completo.
        $test->call('irAlCheckout');
        $this->assertSame(1, $test->get('step'));
    }

    public function test_producto_con_stock_parcial_autoajusta_la_cantidad_y_muestra_alerta_suave(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(2);
        session(['cart' => [$producto->id => ['qty' => 5]]]);

        $test = Livewire::test(CartComponent::class);

        // Autoajuste inmediato -- sin que el cliente haga clic en nada.
        $cartId = $producto->id;
        $this->assertEquals(2, session('cart')[$cartId]['qty']);

        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $this->assertSame('partial', $issues[array_key_first($issues)]['status']);
        $this->assertSame(2, $issues[array_key_first($issues)]['available']);

        $test->assertSee('Máximo disponible: 2');
        // Ya no hay botón "Ajustar" -- el autoajuste lo dejó resuelto solo.
        $test->assertDontSee('Ajustar a la cantidad disponible');
    }

    public function test_alerta_de_stock_parcial_no_desaparece_en_un_segundo_loadcart(): void
    {
        // Reproduce el round-trip real del navegador: loadCart() dispara
        // 'updateCartQuantity' al autoajustar (para avisarle a CartCounter/
        // CartDrawer) -- pero CartComponent TAMBIÉN escucha ese mismo evento
        // (#[On('updateCartQuantity')] -> loadCart()), así que el navegador se
        // lo reenvía a sí mismo y dispara un loadCart() extra casi inmediato.
        // Sin la corrección, ese segundo loadCart() ya encontraba la sesión
        // con qty === available y dejaba de marcar 'partial' -- la alerta
        // "Máximo disponible" desaparecía sola a los pocos instantes (se
        // sentía como un timer, aunque nunca hubo uno de verdad).
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(2);
        session(['cart' => [$producto->id => ['qty' => 5]]]);

        $test = Livewire::test(CartComponent::class);
        $test->assertSee('Máximo disponible: 2');

        // Simula el segundo loadCart() que dispara el evento autoreenviado.
        $test->call('loadCart');

        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $this->assertSame('partial', $issues[array_key_first($issues)]['status']);
        $test->assertSee('Máximo disponible: 2');
    }

    public function test_boton_incrementar_queda_deshabilitado_al_llegar_al_maximo_disponible(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(2);
        session(['cart' => [$producto->id => ['qty' => 5]]]);

        $test = Livewire::test(CartComponent::class);
        $cartId = $producto->id;

        // Ya autoajustado a 2 (el máximo real) -- intentar sumar más no debe
        // moverlo, ni siquiera si el wire:click llega igual (botón "debería"
        // estar disabled en el navegador).
        $test->call('updateQuantity', $cartId, 'increase');

        $this->assertEquals(2, session('cart')[$cartId]['qty']);
        $test->assertSeeHtml('disabled', false);
    }

    public function test_eliminar_item_sin_stock_libera_el_boton(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(0);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(CartComponent::class);
        $cartKey = array_key_first($test->get('stockIssues'));

        $test->call('removeItem', $cartKey);

        $this->assertEmpty($test->get('stockIssues'));
        $this->assertEmpty(session('cart'));
    }

    public function test_carrito_sin_problemas_no_bloquea_proceder(): void
    {
        $user = $this->crearUsuarioConPuntoDeVenta();
        $user->update(['onboarding_completed_at' => now()]);
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 2]]]);

        $test = Livewire::test(CartComponent::class);

        $this->assertEmpty($test->get('stockIssues'));
        $test->assertDontSee('Agotado temporalmente');
        $test->assertDontSee('Máximo disponible');

        $test->call('irAlCheckout');
        $this->assertSame(2, $test->get('step'));
    }
}
