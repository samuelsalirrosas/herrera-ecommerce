<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Chequeo DURO de stock (Step 3, "Finalizar pedido") -- ver
 * Checkout::revalidarStock()/$stockIssues. Complementa el chequeo suave de
 * /carrito (ver CartStockValidationTest): el stock pudo cambiar entre que
 * el cliente cargó la página y que confirmó, así que se revalida acá mismo
 * (ahora también al entrar a Pago, ver irAPago()) -- no se reutiliza el
 * resultado del chequeo suave.
 *
 * Bug original que motivó esto: "Finalizar pedido" se quedaba en 'Generando
 * pedido' (o volvía al botón normal) sin avanzar al winstate, sin error en
 * consola, y sin pedido creado -- porque InsufficientStockException se
 * atrapaba con addError('cartItems', ...) pero checkout.blade.php no tenía
 * ningún @error('cartItems') en ningún lado. Ahora el chequeo corre ANTES
 * (no depende de esa excepción para bloquear) y siempre es visible: la
 * Alerta Estática (un solo mensaje según el escenario, ver
 * Checkout::stockIssuesSummaryMessage()) + un solo botón "Aceptar nuevo
 * total" (aceptarNuevoTotal()) que resuelve todo junto -- ya no hay
 * Eliminar/Ajustar por fila.
 */
class CheckoutStockValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConDireccion(): User
    {
        $this->seed(ShippingZoneSeeder::class);

        // Un solo punto de retiro activo (sede/HQ+default) para que el chequeo
        // duro (con punto ya resuelto) sea exactamente igual al soft check en
        // estos tests -- no depende de cuántos puntos trae PickupPointSeeder.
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

        ShippingZone::where('name', 'Provincias')->update(['price' => 15.00]);

        return $user;
    }

    protected function crearMetodoPagoSimple(): PaymentMethod
    {
        return PaymentMethod::create([
            'code' => 'test-simple',
            'name' => 'Método de prueba',
            'requires_proof' => false,
            'verification_code_length' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);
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

        // Un solo punto activo (ver crearUsuarioConDireccion) -> esto deja
        // exactamente $stock unidades disponibles en total.
        $producto->stocks()->update(['quantity' => $stock]);

        return $producto;
    }

    /** Deja el checkout en Step 3 (Pago), listo para llamar procesarPedido(). */
    protected function prepararListoParaProcesar()
    {
        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->set('stage', 'pago');
        // Checkout::mount() ya NO preselecciona ningún método de pago (pedido
        // explícito -- antes tomaba el primero de metodosPago() automáticamente).
        // Este helper es sobre validación de STOCK, no sobre la selección de
        // método en sí, así que simula acá el tap que el cliente SÍ haría en la
        // UI real antes de "Finalizar pedido" -- sin esto, procesarPedido()
        // bloquea con "Selecciona un método de pago" y ningún test de este
        // archivo llega a probar lo que en realidad quiere probar.
        $test->set('metodoPago', PaymentMethod::first()?->code);

        return $test;
    }

    public function test_sin_stock_bloquea_el_submit_y_muestra_la_alerta_estatica(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(0, 'Cafe Agotado');

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('procesarPedido');

        $this->assertNull(Order::first());
        $this->assertFalse($test->get('isSuccess'));
        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $this->assertSame('out', $issues[array_key_first($issues)]['status']);
        // La Alerta Estática ya no se renderiza inline -- ahora es el toast
        // global persistente que dispara Checkout::revalidarStock() (ver
        // App\Livewire\Concerns\Toasts).
        $test->assertDispatched(
            'toast',
            variant: 'warning',
            title: 'Cambios en tu pedido',
            description: 'El producto Cafe Agotado se agotó temporalmente.',
            actionLabel: 'Actualizar',
            actionEvent: 'confirmar-nuevo-total-stock',
            duration: 0,
            dismissible: false,
            dedupeKey: 'stock-issue',
            // placement: 'inline' -- este toast queda anclado sobre "Finalizar
            // pedido" (ver checkout.blade.php), no flotando arriba del
            // viewport como el resto de los toasts (ver Toasts::toast()).
            placement: 'inline',
        );
    }

    /**
     * Con 2+ presentaciones del MISMO producto en el carrito, el mensaje debe
     * distinguir cuál de las dos se agotó -- sin la presentación entre
     * paréntesis, "El producto Cafe se agotó temporalmente" sería ambiguo si
     * el cliente también tiene la OTRA presentación (con stock) en el mismo
     * carrito. Mismo criterio que ya usa el mensaje de WhatsApp de
     * procesarPedido() (ver $varianteText en Checkout.php).
     */
    public function test_mensaje_incluye_la_presentacion_cuando_el_producto_tiene_variantes(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();

        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe Presentaciones',
            'slug' => 'cafe-presentaciones-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'variants' => [
                ['name' => '250g', 'price' => 30],
                ['name' => '500g', 'price' => 55],
            ],
            'is_active' => true,
        ]);
        $producto->stocks()->where('variant_name', '250g')->update(['quantity' => 0]);
        $producto->stocks()->where('variant_name', '500g')->update(['quantity' => 10]);

        session(['cart' => [
            "{$producto->id}-250g" => ['qty' => 1],
            "{$producto->id}-500g" => ['qty' => 1],
        ]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('procesarPedido');

        $this->assertNull(Order::first());
        $test->assertDispatched(
            'toast',
            description: 'El producto Cafe Presentaciones (250g) se agotó temporalmente.',
        );
    }

    /**
     * Bug real reportado: la Alerta Estática se quedaba "pegada" (o peor,
     * terminaba sacando el producto del carrito igual) si el stock volvía
     * MIENTRAS el toast seguía en pantalla -- no hay polling en vivo, así
     * que $stockIssues podía quedar desactualizado hasta la próxima acción
     * del cliente. "Actualizar" (aceptarNuevoTotal(), ahora precedido por
     * prepararAceptarNuevoTotal() -- ver checkout.blade.php) debe re-chequear
     * el stock EN VIVO antes de decidir qué hacer, no confiar en el
     * diagnóstico viejo con el que se disparó el toast por primera vez.
     */
    public function test_aceptar_nuevo_total_no_quita_el_producto_si_el_stock_volvio_antes_de_hacer_clic(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(0, 'Cafe Vuelve A Tener Stock');

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('procesarPedido');

        // Alerta Estática correctamente disparada -- stock en 0 en ese momento.
        $this->assertNotEmpty($test->get('stockIssues'));

        // "Alguien restockeó" mientras el cliente seguía mirando el toast.
        $producto->stocks()->update(['quantity' => 10]);

        // prepararAceptarNuevoTotal() (llamado desde checkout.blade.php ANTES
        // de animar cualquier fade-out) debe ver el stock YA repuesto y no
        // marcar nada para animar.
        $preparado = $test->instance()->prepararAceptarNuevoTotal();
        $this->assertSame([], $preparado['outOfStockKeys']);
        $this->assertSame([], $preparado['adjustments']);
        $this->assertEmpty($test->get('stockIssues'), 'prepararAceptarNuevoTotal() ya debió resolver el problema solo.');

        // aceptarNuevoTotal() (llamado 750ms después desde el cliente) NO debe
        // sacar el producto del carrito -- ya tiene stock de sobra.
        $test->call('aceptarNuevoTotal');

        $this->assertCount(1, $test->get('cartItems'), 'El producto NO debe salir del carrito: ya tiene stock disponible.');
        $this->assertEmpty($test->get('stockIssues'));

        // El pedido ahora sí se puede completar con normalidad.
        $test->call('procesarPedido');
        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame(1, $order->items->first()->quantity);
    }

    public function test_stock_parcial_bloquea_hasta_aceptar_nuevo_total_y_luego_permite_crear_pedido(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(2, 'Cafe Parcial');

        session(['cart' => [$producto->id => ['qty' => 5]]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('procesarPedido');

        $this->assertNull(Order::first(), 'No debe crear el pedido mientras el stock no alcance para la cantidad pedida.');
        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $cartKey = array_key_first($issues);
        $this->assertSame('partial', $issues[$cartKey]['status']);
        $this->assertSame(2, $issues[$cartKey]['available']);
        $test->assertDispatched(
            'toast',
            variant: 'warning',
            title: 'Cambios en tu pedido',
            description: 'Solo hay 2 unidades disponibles de Cafe Parcial.',
            actionLabel: 'Actualizar',
            actionEvent: 'confirmar-nuevo-total-stock',
            duration: 0,
            dismissible: false,
            dedupeKey: 'stock-issue',
            placement: 'inline',
        );

        // El cliente hace clic en "Actualizar" (botón del toast).
        $test->call('aceptarNuevoTotal');

        $this->assertEmpty($test->get('stockIssues'), 'El problema debe resolverse solo tras aceptar, sin volver a intentar el submit.');
        $this->assertEquals(2, session('cart')[$cartKey]['qty']);
        // revalidarStock() (llamada dentro de aceptarNuevoTotal()) cierra el
        // toast persistente apenas $stockIssues vuelve a estar vacío.
        $test->assertDispatched('dismiss-toast', dedupeKey: 'stock-issue');

        // Ahora sí puede finalizar el pedido.
        $test->call('procesarPedido');

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame(2, $order->items->first()->quantity);
    }

    public function test_aceptar_nuevo_total_quita_el_producto_agotado_y_permite_continuar_con_el_resto(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $sinStock = $this->crearProductoConStock(0, 'Cafe Sin Stock');
        $conStock = $this->crearProductoConStock(10, 'Cafe Con Stock');

        session(['cart' => [
            $sinStock->id => ['qty' => 1],
            $conStock->id => ['qty' => 1],
        ]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('procesarPedido');

        $this->assertNull(Order::first());
        $issues = $test->get('stockIssues');
        $this->assertCount(1, $issues, 'Solo el producto sin stock debe quedar marcado.');

        $test->call('aceptarNuevoTotal');

        $this->assertEmpty($test->get('stockIssues'));
        $this->assertCount(1, $test->get('cartItems'), 'El producto sin stock debe haber salido del carrito.');

        $test->call('procesarPedido');

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertCount(1, $order->items);
        $this->assertSame($conStock->id, $order->items->first()->product_id);
    }

    public function test_aceptar_nuevo_total_no_hace_nada_si_no_hay_ningun_problema(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(10);

        session(['cart' => [$producto->id => ['qty' => 2]]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('aceptarNuevoTotal');

        $this->assertEmpty($test->get('stockIssues'));
        $this->assertCount(1, $test->get('cartItems'));
    }

    /**
     * Con $stockIssues sin resolver, la columna de métodos de pago (no solo
     * la de QR/verificación/subida, que ya estaba cubierta) también queda
     * bloqueada -- no tiene sentido dejar elegir/cambiar de método mientras
     * "Finalizar pedido" sigue deshabilitado igual. Doble capa: la clase
     * .checkout-payment-col-locked (pointer-events:none + apagado visual) en
     * el contenedor, y @disabled(...) en cada radio para foco por
     * teclado/lectores de pantalla.
     */
    public function test_metodos_de_pago_quedan_bloqueados_cuando_hay_problemas_de_stock(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(0, 'Cafe Agotado');
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago'); // revalidarStock() puebla $stockIssues con el 'out'

        $this->assertNotEmpty($test->get('stockIssues'));
        $test->assertSeeHtml('col-md-4 checkout-payment-col-locked');
        $test->assertSeeHtml('payment-input m-0" disabled');
    }

    public function test_metodos_de_pago_no_quedan_bloqueados_sin_problemas_de_stock(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 2]]]);

        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');

        $this->assertEmpty($test->get('stockIssues'));
        $test->assertDontSeeHtml('checkout-payment-col-locked');
        $test->assertDontSeeHtml('payment-input m-0" disabled');
    }

    public function test_pedido_se_crea_normalmente_cuando_todo_tiene_stock_suficiente(): void
    {
        $this->crearUsuarioConDireccion();
        $this->crearMetodoPagoSimple();
        $producto = $this->crearProductoConStock(10);

        session(['cart' => [$producto->id => ['qty' => 3]]]);

        $test = $this->prepararListoParaProcesar();
        $test->call('procesarPedido');

        $this->assertEmpty($test->get('stockIssues'));
        $this->assertTrue($test->get('isSuccess'));

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame(3, $order->items->first()->quantity);
    }
}
