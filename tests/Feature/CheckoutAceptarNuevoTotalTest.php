<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Alertas Estáticas del Step 3 (ver Checkout::stockIssuesSummaryMessage()) y
 * el botón "Aceptar nuevo total" (aceptarNuevoTotal()) que las resuelve todas
 * de una vez -- reemplazan al resumen itemizado (una fila + Eliminar/Ajustar
 * por producto) que cubría CheckoutStockValidationTest antes de este cambio.
 * Cubre los 5 escenarios de texto y el efecto de aceptarNuevoTotal() sobre el
 * carrito y el hold de inventario (ver CheckoutStockReservationTest).
 */
class CheckoutAceptarNuevoTotalTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioListoParaPago(): User
    {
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

        Address::crearParaUsuario($user->id, [
            'label' => 'Casa',
            'departamento_id' => 'x-dep',
            'departamento_nombre' => 'Lima',
            'provincia_id' => 'x-prov',
            'provincia_nombre' => 'Lima',
            'distrito_id' => 'x-dist',
            'distrito_nombre' => 'Lima',
            'calle' => 'Jr. Test',
            'numero' => '1',
            'interior' => null,
            'celular' => '987654321',
            'es_favorita' => true,
        ]);

        return $user;
    }

    protected function crearProductoConStock(int $stock, string $nombre): Product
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

    protected function irAPago(array $cart)
    {
        session(['cart' => $cart]);

        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');

        return $test;
    }

    public function test_mensaje_para_un_solo_producto_agotado(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(0, 'Cafe Solo');

        $test = $this->irAPago([$producto->id => ['qty' => 1]]);

        $this->assertSame(
            '⚠️ El producto Cafe Solo se agotó temporalmente. Haz clic en "Aceptar nuevo total" para actualizar tu pedido.',
            $test->instance()->stockIssuesSummaryMessage()
        );
    }

    public function test_mensaje_para_un_solo_producto_con_stock_parcial(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(2, 'Cafe Parcial');

        $test = $this->irAPago([$producto->id => ['qty' => 5]]);

        $this->assertSame(
            '⚠️ Solo hay 2 unidades disponibles de Cafe Parcial. Haz clic en "Aceptar nuevo total" para aplicar el ajuste.',
            $test->instance()->stockIssuesSummaryMessage()
        );
    }

    public function test_mensaje_para_varios_productos_agotados(): void
    {
        $this->crearUsuarioListoParaPago();
        $p1 = $this->crearProductoConStock(0, 'Cafe A');
        $p2 = $this->crearProductoConStock(0, 'Cafe B');

        $test = $this->irAPago([
            $p1->id => ['qty' => 1],
            $p2->id => ['qty' => 1],
        ]);

        $this->assertSame(
            '⚠️ Algunos productos de tu carrito se agotaron temporalmente. Haz clic en "Aceptar nuevo total" para actualizar tu pedido.',
            $test->instance()->stockIssuesSummaryMessage()
        );
    }

    public function test_mensaje_para_varios_productos_con_stock_parcial(): void
    {
        $this->crearUsuarioListoParaPago();
        $p1 = $this->crearProductoConStock(1, 'Cafe A');
        $p2 = $this->crearProductoConStock(1, 'Cafe B');

        $test = $this->irAPago([
            $p1->id => ['qty' => 3],
            $p2->id => ['qty' => 3],
        ]);

        $this->assertSame(
            '⚠️ Ajustamos las cantidades de algunos productos debido a disponibilidad limitada. Haz clic en "Aceptar nuevo total" para continuar.',
            $test->instance()->stockIssuesSummaryMessage()
        );
    }

    public function test_mensaje_para_escenario_mixto(): void
    {
        $this->crearUsuarioListoParaPago();
        $agotado = $this->crearProductoConStock(0, 'Cafe Agotado');
        $parcial = $this->crearProductoConStock(1, 'Cafe Parcial');

        $test = $this->irAPago([
            $agotado->id => ['qty' => 1],
            $parcial->id => ['qty' => 3],
        ]);

        $this->assertSame(
            '⚠️ El inventario de algunos productos cambió mientras realizabas tu compra. Haz clic en "Aceptar nuevo total" para actualizar tu pedido.',
            $test->instance()->stockIssuesSummaryMessage()
        );
    }

    public function test_null_cuando_no_hay_ningun_problema(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(10, 'Cafe Ok');

        $test = $this->irAPago([$producto->id => ['qty' => 1]]);

        $this->assertNull($test->instance()->stockIssuesSummaryMessage());
    }

    public function test_datos_para_animacion_distinguen_agotados_de_parciales(): void
    {
        $this->crearUsuarioListoParaPago();
        $agotado = $this->crearProductoConStock(0, 'Cafe Agotado');
        $parcial = $this->crearProductoConStock(2, 'Cafe Parcial');

        $test = $this->irAPago([
            $agotado->id => ['qty' => 1],
            $parcial->id => ['qty' => 5],
        ]);

        $outKeys = $test->instance()->stockIssuesOutOfStockKeys();
        $this->assertEquals([(string) $agotado->id], array_map('strval', $outKeys));

        $adjustments = $test->instance()->stockIssuesAdjustmentsParaJs();
        $this->assertArrayHasKey((string) $parcial->id, $adjustments);
        $this->assertSame(2, $adjustments[(string) $parcial->id]['qty']);
        $this->assertSame(60.0, $adjustments[(string) $parcial->id]['subtotal']); // 30 * 2
        $this->assertArrayNotHasKey((string) $agotado->id, $adjustments);
    }

    public function test_aceptar_nuevo_total_resincroniza_la_reserva_al_carrito_ajustado(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(2, 'Cafe Parcial');

        $test = $this->irAPago([$producto->id => ['qty' => 5]]);

        // Al entrar a Pago, activarReservaTemporal() ya reservó el máximo real (2).
        $reserva = StockReservation::where('product_id', $producto->id)->first();
        $this->assertSame(2, $reserva->quantity);

        $test->call('aceptarNuevoTotal');

        // Sigue habiendo una sola reserva de 2 -- ni se duplicó ni quedó de más.
        $reservas = StockReservation::where('product_id', $producto->id)->get();
        $this->assertCount(1, $reservas);
        $this->assertSame(2, $reservas->first()->quantity);
    }

    /**
     * Bug real reportado manualmente: cuando el producto sin stock es el
     * ÚNICO del carrito, aceptarNuevoTotal() quitaba el item y el carrito
     * quedaba vacío -- antes del fix, eso disparaba un redirect a /carrito
     * (mismo guard que ya tiene removeCartItem(), pensado para una acción
     * puntual del cliente sobre un item, no para esta). El redirect se
     * llevaba puesta la pantalla ANTES de que el Total a Pagar recalculado
     * llegara a verse -- todo el punto del efecto de Desvanecimiento +
     * Recálculo Post-Animación es que pase DENTRO del mismo Step 3. Verificado
     * también a mano con Playwright contra la app real (ver capturas de
     * pantalla del diagnóstico): el fade-out sí corría, pero la página entera
     * se redirigía a un carrito vacío antes de que el cliente llegara a ver
     * el Total ya en S/ 0.00.
     */
    public function test_aceptar_nuevo_total_no_redirige_aunque_el_carrito_quede_vacio(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(0, 'Cafe Unico Agotado');

        $test = $this->irAPago([$producto->id => ['qty' => 1]]);

        $response = $test->call('aceptarNuevoTotal');

        $response->assertNoRedirect();
        $test->assertSet('stage', 'pago');
        $this->assertEmpty($test->get('cartItems'));
        $this->assertEmpty($test->get('stockIssues'));
        // El resumen recalculado debe reflejar el carrito vacío, no quedarse
        // pegado en el total de antes.
        $this->assertEquals(0.0, $test->get('subtotal'));
        $this->assertEquals(0.0, $test->get('total'));
        $test->assertSee('Productos (0)');
        // No se puede usar assertDontSee('Aceptar nuevo total') a secas: esa
        // frase también vive en comentarios JS descriptivos del <script> del
        // archivo (siempre presentes, sin relación al estado real de
        // $stockIssues) -- se verifica la ausencia del bloque real
        // (.cart-stock-alert-summary, que solo se pinta con @if(! empty($stockIssues))).
        $test->assertDontSee('cart-stock-alert-summary', false);
    }

    /**
     * Verificación pedida explícitamente: si el ÚNICO producto con descuento
     * del carrito es justo el que se agotó, tras "Aceptar nuevo total" la
     * línea "Descuento" debe desaparecer del resumen (ya no aplica a nada) y
     * Subtotal/Total deben reflejar SOLO el producto que queda, con su precio
     * de LISTA (sin descuento) -- no el precio con descuento del que se quitó.
     * Confirmado también a mano con Playwright contra la app real.
     */
    public function test_aceptar_nuevo_total_recalcula_el_descuento_cuando_el_producto_agotado_era_el_unico_con_descuento(): void
    {
        $this->crearUsuarioListoParaPago();

        $conDescuento = Product::create([
            'category_id' => null,
            'name' => 'Cafe Con Descuento',
            'slug' => 'cafe-con-descuento-' . uniqid(),
            'brand' => 'Marca',
            'price' => 100,
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'is_active' => true,
        ]);
        $conDescuento->stocks()->update(['quantity' => 0]);

        $sinDescuento = Product::create([
            'category_id' => null,
            'name' => 'Cafe Sin Descuento',
            'slug' => 'cafe-sin-descuento-' . uniqid(),
            'brand' => 'Marca',
            'price' => 50,
            'is_active' => true,
        ]);
        $sinDescuento->stocks()->update(['quantity' => 10]);

        $test = $this->irAPago([
            $conDescuento->id => ['qty' => 1],
            $sinDescuento->id => ['qty' => 1],
        ]);

        // Antes de aceptar: 80 (con descuento) + 50 = 130, con -S/20 de descuento.
        $this->assertEquals(130.0, $test->get('subtotal'));
        $test->assertSee('Cafe Con Descuento se agotó temporalmente');

        $test->call('aceptarNuevoTotal');

        $this->assertEmpty($test->get('stockIssues'));
        $this->assertCount(1, $test->get('cartItems'));
        // Subtotal/Total ahora son SOLO el producto sin descuento -- 50, no 80 ni 130.
        $this->assertEquals(50.0, $test->get('subtotal'));
        $this->assertEquals(50.0, $test->get('total'));
        // No se puede usar assertDontSee('Descuento') a secas: "Cupón de
        // descuento" (el input, siempre presente) también contiene esa
        // palabra. La línea real de descuento por producto es "-S/ 20.00"
        // (el monto puntual de este test) -- esa sí debe haber desaparecido.
        $test->assertDontSee('-S/ 20.00');
        $test->assertSee('Productos (1)');
    }
}
