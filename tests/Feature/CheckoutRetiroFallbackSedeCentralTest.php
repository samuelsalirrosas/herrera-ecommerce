<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use App\Services\Inventory\StockService;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bug real reportado: un cliente compraba "Retiro en tienda" en una sucursal
 * (ej. Lima) sin stock propio, y el checkout lo marcaba como agotado aunque
 * la Sede Principal (Chanchamayo) sí tuviera unidades -- porque
 * StockService::resolveLocation() para "retiro" usaba SOLO el punto elegido,
 * sin ningún fallback (a diferencia de "domicilio", que sí cae a la sede
 * central). El negocio confirmó que el comportamiento esperado es "si la
 * sucursal no alcanza, completar con la sede central" -- ver
 * StockService::resolveFallbackLocation()/sellItemAcrossLocations().
 *
 * Usa PickupPointSeeder (los 5 puntos reales de producción: Lima, Huánuco,
 * Tingo María, Chincha, Chanchamayo como sede) en vez de un PickupPoint
 * suelto -- así la dirección de prueba dispara la MISMA auto-selección de
 * "retiro en la sucursal más cercana" que en producción (ver
 * CheckoutAutoDeliverySelectionTest, caso 1: Lima/Lima/Miraflores ->
 * "Punto de retiro Lima").
 */
class CheckoutRetiroFallbackSedeCentralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);
    }

    /** Dirección que auto-selecciona "retiro" en "Punto de retiro Lima" (0 unidades en los tests de abajo). */
    protected function crearUsuarioConCarritoEnLima(Product $producto, int $qty): User
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);
        session(['cart' => [$producto->id => ['qty' => $qty]]]);

        Address::crearParaUsuario($user->id, [
            'label' => 'Casa',
            'departamento_id' => 'dep-lima',
            'departamento_nombre' => 'Lima',
            'provincia_id' => 'prov-lima',
            'provincia_nombre' => 'Lima',
            'distrito_id' => 'dist-lima',
            'distrito_nombre' => 'Miraflores',
            'calle' => 'Jr. Test',
            'numero' => '100',
            'interior' => null,
            'celular' => '987654321',
            'es_favorita' => true,
        ]);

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

    /** Producto sin variantes (una sola fila de stock por punto de venta) con cantidades puntuales por sede. */
    protected function crearProductoConStockPorSede(array $stockPorNombreDeSede, string $nombre = 'Cafe Test'): Product
    {
        $producto = Product::create([
            'category_id' => null,
            'name' => $nombre,
            'slug' => str($nombre)->slug() . '-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);

        foreach ($stockPorNombreDeSede as $nombreSede => $cantidad) {
            $punto = PickupPoint::where('name', $nombreSede)->firstOrFail();
            $producto->stocks()->where('pickup_point_id', $punto->id)->update(['quantity' => $cantidad]);
        }

        return $producto;
    }

    protected function irAPago(): \Livewire\Features\SupportTesting\Testable
    {
        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');
        $test->assertSet('stage', 'pago');

        return $test;
    }

    public function test_retiro_en_sucursal_sin_stock_pero_con_stock_en_sede_central_no_bloquea_el_pedido(): void
    {
        $producto = $this->crearProductoConStockPorSede([
            'Punto de retiro Lima' => 0,
            'Punto de retiro Chanchamayo (Sede Principal)' => 25,
        ]);
        $this->crearUsuarioConCarritoEnLima($producto, 1);
        $this->crearMetodoPagoSimple();

        $test = Livewire::test(Checkout::class);
        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Lima')->value('id'),
            $test->get('selectedPickupPointKey'),
            'Sanity check: la dirección debe auto-seleccionar la sucursal de Lima, igual que en producción.'
        );

        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');

        $this->assertEmpty($test->get('stockIssues'), 'La sede central tiene stock de sobra -- no debería marcarse como agotado.');

        $test->set('metodoPago', 'test-simple');
        $test->call('procesarPedido');

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame(1, $order->items->first()->quantity);
    }

    public function test_retiro_descuenta_primero_de_la_sucursal_y_el_resto_de_la_sede_central(): void
    {
        $producto = $this->crearProductoConStockPorSede([
            'Punto de retiro Lima' => 1,
            'Punto de retiro Chanchamayo (Sede Principal)' => 25,
        ]);
        $this->crearUsuarioConCarritoEnLima($producto, 3);
        $this->crearMetodoPagoSimple();

        $test = $this->irAPago();
        $test->set('metodoPago', 'test-simple');
        $test->call('procesarPedido');

        $this->assertNotNull(Order::first());

        $lima = PickupPoint::where('name', 'Punto de retiro Lima')->first();
        $chanchamayo = PickupPoint::where('name', 'Punto de retiro Chanchamayo (Sede Principal)')->first();

        $this->assertSame(0, $producto->stocks()->where('pickup_point_id', $lima->id)->value('quantity'), 'La sucursal debe agotarse primero (tenía 1, se pidieron 3).');
        $this->assertSame(23, $producto->stocks()->where('pickup_point_id', $chanchamayo->id)->value('quantity'), 'El resto (2) debe salir de la sede central (25 - 2 = 23).');
    }

    public function test_reserva_de_retiro_se_reparte_entre_sucursal_y_sede_central(): void
    {
        $producto = $this->crearProductoConStockPorSede([
            'Punto de retiro Lima' => 1,
            'Punto de retiro Chanchamayo (Sede Principal)' => 25,
        ]);
        $this->crearUsuarioConCarritoEnLima($producto, 3);

        $this->irAPago();

        $lima = PickupPoint::where('name', 'Punto de retiro Lima')->first();
        $chanchamayo = PickupPoint::where('name', 'Punto de retiro Chanchamayo (Sede Principal)')->first();

        $reservaLima = StockReservation::where('product_id', $producto->id)->where('pickup_point_id', $lima->id)->first();
        $reservaChanchamayo = StockReservation::where('product_id', $producto->id)->where('pickup_point_id', $chanchamayo->id)->first();

        $this->assertNotNull($reservaLima);
        $this->assertSame(1, $reservaLima->quantity);
        $this->assertNotNull($reservaChanchamayo);
        $this->assertSame(2, $reservaChanchamayo->quantity);
    }

    public function test_cancelar_un_pedido_de_retiro_repone_cada_sede_exactamente_donde_se_desconto(): void
    {
        $producto = $this->crearProductoConStockPorSede([
            'Punto de retiro Lima' => 1,
            'Punto de retiro Chanchamayo (Sede Principal)' => 25,
        ]);
        $this->crearUsuarioConCarritoEnLima($producto, 3);
        $this->crearMetodoPagoSimple();

        $test = $this->irAPago();
        $test->set('metodoPago', 'test-simple');
        $test->call('procesarPedido');

        $order = Order::first();
        $this->assertNotNull($order);

        $lima = PickupPoint::where('name', 'Punto de retiro Lima')->first();
        $chanchamayo = PickupPoint::where('name', 'Punto de retiro Chanchamayo (Sede Principal)')->first();

        // Vendido: Lima 1 -> 0, Chanchamayo 25 -> 23.
        $this->assertSame(0, $producto->stocks()->where('pickup_point_id', $lima->id)->value('quantity'));
        $this->assertSame(23, $producto->stocks()->where('pickup_point_id', $chanchamayo->id)->value('quantity'));

        $order->update(['status' => 'cancelled']);

        $this->assertSame(1, $producto->stocks()->where('pickup_point_id', $lima->id)->value('quantity'), 'Cancelar debe reponer la unidad que salió de Lima, no de la sede central.');
        $this->assertSame(25, $producto->stocks()->where('pickup_point_id', $chanchamayo->id)->value('quantity'), 'Cancelar debe reponer exactamente las 2 unidades que salieron de la sede central.');
    }

    public function test_retiro_sigue_bloqueado_si_ni_la_sucursal_ni_la_sede_central_alcanzan(): void
    {
        $producto = $this->crearProductoConStockPorSede([
            'Punto de retiro Lima' => 0,
            'Punto de retiro Chanchamayo (Sede Principal)' => 2,
        ], 'Cafe Insuficiente');
        $this->crearUsuarioConCarritoEnLima($producto, 5);
        $this->crearMetodoPagoSimple();

        $test = $this->irAPago();

        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $issue = $issues[array_key_first($issues)];
        $this->assertSame('partial', $issue['status']);
        $this->assertSame(2, $issue['available'], 'Debe contar el total combinado (0 + 2), no solo la sucursal.');

        $test->set('metodoPago', 'test-simple');
        $test->call('procesarPedido');

        $this->assertNull(Order::first(), 'No debe crear el pedido: ni sumando ambas sedes alcanza para 5 unidades.');
    }

    public function test_resolve_fallback_location_es_null_para_domicilio_y_para_la_propia_sede_central(): void
    {
        $stockService = app(StockService::class);
        $lima = PickupPoint::where('name', 'Punto de retiro Lima')->first();
        $chanchamayo = PickupPoint::where('name', 'Punto de retiro Chanchamayo (Sede Principal)')->first();

        $this->assertSame(
            $chanchamayo->id,
            $stockService->resolveFallbackLocation('retiro', $lima)?->id,
            'Retiro en una sucursal que no es la sede debe ofrecer la sede central como fallback.'
        );

        $this->assertNull(
            $stockService->resolveFallbackLocation('domicilio', $lima),
            'Domicilio ya resuelve directo a la sede central en resolveLocation() -- no necesita una segunda capa.'
        );

        $this->assertNull(
            $stockService->resolveFallbackLocation('retiro', $chanchamayo),
            'Si la sucursal elegida YA ES la sede central, no hay nada que sumarle a sí misma.'
        );
    }
}
