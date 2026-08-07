<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Livewire\Checkout;
use App\Livewire\MisPedidos;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre el fix de "cupón + DNI + N° de pedido en WhatsApp/Filament, y que el
 * total descontado se muestre igual en TODOS los lugares donde aparece
 * (winstate, Filament, /mis-pedidos)". No se toca acá la lógica de
 * elegibilidad/validación del cupón (Coupon::razonInvalidez/esValidoPara),
 * solo cómo se calcula/persiste/muestra su descuento.
 */
class CouponOrderTotalsTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConDireccionYDoc(?string $docType = 'DNI', ?string $docNumber = '12345678'): User
    {
        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);
        // Cajamarca no tiene punto de retiro real mapeado -> recomienda
        // Despacho Programado (mismo fixture que el resto de tests de Checkout).
        ShippingZone::where('name', 'Provincias')->update(['price' => 15.00]);

        $user = User::factory()->create([
            'onboarding_completed_at' => now(),
            'doc_type' => $docType,
            'doc_number' => $docNumber,
        ]);
        $this->actingAs($user);

        Address::crearParaUsuario($user->id, [
            'label' => 'Casa',
            'departamento_id' => 'x-dep',
            'departamento_nombre' => 'Cajamarca',
            'provincia_id' => 'x-prov',
            'provincia_nombre' => 'Cajamarca',
            'distrito_id' => 'x-dist',
            'distrito_nombre' => 'Cajamarca',
            'calle' => 'Jr. Test',
            'numero' => '1',
            'interior' => null,
            'celular' => '987654321',
            'es_favorita' => true,
        ]);

        return $user;
    }

    protected function crearMetodoPagoSimple(): PaymentMethod
    {
        // requires_proof=false y verification_code_length=null -- para poder
        // llamar procesarPedido() sin tener que simular un upload de captura
        // ni un código de verificación (no es lo que este test cubre).
        return PaymentMethod::create([
            'code' => 'test-simple',
            'name' => 'Método de prueba',
            'requires_proof' => false,
            'verification_code_length' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    protected function crearProducto(float $price = 100): Product
    {
        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => $price,
            'is_active' => true,
        ]);

        // El checkout ahora descuenta stock real al crear el pedido (ver
        // StockService::sellForOrder) -- Product::saved() ya deja filas de stock en
        // 0 para cada punto de retiro sembrado por PickupPointSeeder (ver
        // crearUsuarioConDireccionYDoc(), corre ANTES que este helper en todos los
        // tests). Este archivo no cubre control de inventario, así que le damos
        // stock de sobra directo (sin pasar por StockService, no hace falta un
        // movimiento en el ledger para un fixture de test).
        $producto->stocks()->update(['quantity' => 100]);

        return $producto;
    }

    protected function crearCupon(string $type = 'fixed', float $value = 10): Coupon
    {
        return Coupon::create([
            'code' => 'DESCUENTO10',
            'type' => $type,
            'value' => $value,
            'active' => true,
        ]);
    }

    /** Deja el checkout en un estado donde procesarPedido() puede correr sin más setup. */
    protected function prepararCheckoutListoParaProcesar()
    {
        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');

        return $test;
    }

    // ------------------------------------------------------------------
    // Baseline: SIN cupón, nada debe descontarse ni mostrarse de más.
    // ------------------------------------------------------------------

    public function test_pedido_sin_cupon_no_descuenta_nada_y_no_muestra_linea_de_cupon(): void
    {
        $this->crearUsuarioConDireccionYDoc();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararCheckoutListoParaProcesar();
        $subtotal = $test->get('subtotal');
        $costoEnvio = $test->get('costoEnvio');

        $test->call('procesarPedido');

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(0, (float) $order->discount_amount);
        $this->assertNull($order->coupon_code);
        $this->assertEquals(round($subtotal + $costoEnvio, 2), round((float) $order->total_price, 2));

        $test->assertDontSee('Cupón');
        $test->assertSee('S/ ' . number_format($subtotal, 2)); // fila Subtotal del winstate

        $mensaje = urldecode($test->get('whatsappUrl'));
        $this->assertStringNotContainsString('Cupón', $mensaje);
    }

    // ------------------------------------------------------------------
    // Con cupón: total descontado, persistido, y visible en los 3 lugares.
    // ------------------------------------------------------------------

    public function test_pedido_con_cupon_persiste_descuento_y_total_correcto_en_la_orden(): void
    {
        $this->crearUsuarioConDireccionYDoc();
        $this->crearMetodoPagoSimple();
        $this->crearCupon('fixed', 10);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararCheckoutListoParaProcesar();
        $test->set('couponCode', 'DESCUENTO10');
        $test->call('aplicarCupon');
        $test->assertHasNoErrors('couponCode');

        $subtotal = $test->get('subtotal');
        $costoEnvio = $test->get('costoEnvio');
        $descuento = $test->get('couponDiscount');
        $this->assertEquals(10.0, $descuento);

        $test->call('procesarPedido');

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals('DESCUENTO10', $order->coupon_code);
        $this->assertEquals(10.0, (float) $order->discount_amount);

        $totalEsperado = round($subtotal + $costoEnvio - $descuento, 2);
        $this->assertEquals($totalEsperado, round((float) $order->total_price, 2));
    }

    public function test_winstate_muestra_subtotal_real_y_no_el_total_ya_descontado(): void
    {
        $this->crearUsuarioConDireccionYDoc();
        $this->crearMetodoPagoSimple();
        $this->crearCupon('fixed', 10);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararCheckoutListoParaProcesar();
        $test->set('couponCode', 'DESCUENTO10');
        $test->call('aplicarCupon');

        $subtotal = $test->get('subtotal'); // 100
        $total = $test->get('total'); // 100 + envío - 10

        $test->call('procesarPedido');

        // Bug real que esto cubre: el winstate mostraba $savedTotal (con envío Y
        // cupón ya aplicados) también en la fila "Subtotal" -- con el fix,
        // "Subtotal" debe mostrar el subtotal REAL de productos (100), distinto
        // del Total final ya descontado.
        $this->assertNotEquals(round($subtotal, 2), round($total, 2));
        $test->assertSee('S/ ' . number_format($subtotal, 2));
        // assertSeeHtml (no assertSee) a propósito -- las comillas de
        // Cupón "{{ $savedCouponCode }}" son texto LITERAL del blade, fuera del
        // {{ }} interpolado, así que Blade nunca las escapa a &quot; en el HTML
        // real. assertSee compara contra e($value) (escapado) y por eso no
        // matchea acá.
        $test->assertSeeHtml('Cupón "DESCUENTO10"');
        $test->assertSee('-S/ ' . number_format(10, 2));
    }

    public function test_mensaje_whatsapp_incluye_numero_de_pedido_dni_y_descuento_de_cupon(): void
    {
        $this->crearUsuarioConDireccionYDoc('DNI', '87654321');
        $this->crearMetodoPagoSimple();
        $this->crearCupon('fixed', 10);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararCheckoutListoParaProcesar();
        $test->set('couponCode', 'DESCUENTO10');
        $test->call('aplicarCupon');
        $test->call('procesarPedido');

        $order = Order::first();
        $mensaje = urldecode($test->get('whatsappUrl'));

        $this->assertStringContainsString($order->number, $mensaje);
        $this->assertStringContainsString('DNI: 87654321', $mensaje);
        $this->assertStringContainsString('Cupón (DESCUENTO10): -S/ 10.00', $mensaje);
        $this->assertStringContainsString('Total a Pagar: S/ ' . number_format($order->total_price, 2), $mensaje);
    }

    public function test_mensaje_whatsapp_omite_linea_de_documento_si_el_usuario_no_tiene_dni(): void
    {
        // Usuarios que completaron onboarding vía Google no piden DNI -- no debe
        // mostrarse una línea "DNI: " vacía.
        $this->crearUsuarioConDireccionYDoc(null, null);
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProducto(50);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararCheckoutListoParaProcesar();
        $test->call('procesarPedido');

        $mensaje = urldecode($test->get('whatsappUrl'));
        $this->assertStringNotContainsString('DNI:', $mensaje);
        $this->assertStringNotContainsString('RUC:', $mensaje);
        $this->assertStringNotContainsString('Pasaporte:', $mensaje);
    }

    public function test_filament_order_resource_muestra_subtotal_cupon_y_descuento_ya_restado_del_total(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->crearUsuarioConDireccionYDoc();
        $this->crearMetodoPagoSimple();
        $this->crearCupon('fixed', 10);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararCheckoutListoParaProcesar();
        $test->set('couponCode', 'DESCUENTO10');
        $test->call('aplicarCupon');
        $test->call('procesarPedido');

        $order = Order::first();

        $this->actingAs($admin, 'admin');

        $view = Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()]);
        $view->assertSuccessful();
        $view->assertSee('DESCUENTO10');

        // Filament formatea ->money('PEN') vía Number::currency(), que depende
        // del locale ACTIVO en el momento del render -- "100,00 PEN" (coma) en
        // una visita real a /es/admin/..., pero el locale del proceso de test
        // no siempre coincide (según qué corrió antes en la misma suite). Se
        // tolera coma O punto decimal en vez de fijar un formato exacto, para
        // no atar este test a un detalle de locale que no es lo que se quiere
        // probar acá (lo que importa es que el subtotal/descuento/total
        // aparezcan, no el separador decimal exacto).
        $html = $view->html();
        $this->assertMatchesRegularExpression('/100[.,]00/', $html); // subtotal (producto único de S/100)
        $this->assertMatchesRegularExpression('/10[.,]00/', $html); // discount_amount
        $totalConComa = number_format((float) $order->total_price, 2, ',', '.');
        $totalConPunto = number_format((float) $order->total_price, 2, '.', ',');
        $this->assertTrue(
            str_contains($html, $totalConComa) || str_contains($html, $totalConPunto),
            "El total ({$order->total_price}) no aparece en el infolist en ningún formato esperado."
        );
    }

    public function test_mis_pedidos_separa_el_descuento_del_cupon_de_la_promocion_de_envio_gratis(): void
    {
        $user = $this->crearUsuarioConDireccionYDoc();
        $this->crearMetodoPagoSimple();
        $cupon = $this->crearCupon('fixed', 10);

        // Pedido creado directo en BD (no vía Checkout) con AMBOS descuentos
        // activos a la vez -- el caso exacto que rompía antes: toda la
        // diferencia (envío + promo + cupón) se atribuía solo a "Promoción de
        // envío GRATUITO", escondiendo el cupón.
        $order = Order::create([
            'user_id' => $user->id,
            'number' => 'OR-999999',
            'total_price' => 90, // 100 subtotal + 15 envío - 15 promo envío - 10 cupón
            'shipping_price' => 15,
            'coupon_id' => $cupon->id,
            'coupon_code' => $cupon->code,
            'discount_amount' => 10,
            'payment_method' => 'test-simple',
            'status' => 'pending',
            'shipping_address' => 'Jr. Test 1',
            'shipping_district' => 'Cajamarca',
            'delivery_type' => 'domicilio',
        ]);

        $producto = $this->crearProducto(100);
        $order->items()->create([
            'product_id' => $producto->id,
            'variant_name' => null,
            'quantity' => 1,
            'unit_price' => 100,
        ]);

        $test = Livewire::test(MisPedidos::class);
        $test->set('selectedOrderId', $order->id);

        // Promoción de envío gratis (15) y cupón (10) deben mostrarse como 2
        // líneas SEPARADAS, cada una con su propio monto -- no una sola línea
        // de "Promoción de envío GRATUITO" por 25 (15+10) escondiendo el cupón.
        $test->assertSee('Promoción de envío GRATUITO');
        $test->assertSee('-S/ 15.00');
        $test->assertSeeHtml('Cupón "DESCUENTO10"');
        $test->assertSee('-S/ 10.00');
        $test->assertSee('S/ 90.00'); // Total pagado
    }
}
