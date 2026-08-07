<?php

namespace Tests\Feature;

use App\Livewire\CartComponent;
use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\PaymentMethod;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Services\Inventory\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Activación de Reserva Temporal (hard lock de 10 min): al entrar al Step 3
 * (Pago, ver Checkout::irAPago()/activarReservaTemporal()) se aparta la
 * cantidad del carrito en stock_reservations para que otro cliente no pueda
 * comprar lo mismo mientras este completa el pago manual. La Etiqueta del
 * Temporizador (checkout.blade.php, junto al ícono del acordeón "Productos")
 * solo corre durante ese stage -- ver StockService::reserveCart()/
 * reservationExpiresAt() para la lógica de fondo.
 */
class CheckoutStockReservationTest extends TestCase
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

    public function test_ir_a_pagar_activa_una_reserva_de_10_minutos(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 3]]]);

        $this->irAPago();

        $reserva = StockReservation::where('product_id', $producto->id)->first();
        $this->assertNotNull($reserva);
        $this->assertSame(3, $reserva->quantity);
        $this->assertTrue($reserva->expires_at->isFuture());
        $this->assertTrue($reserva->expires_at->diffInSeconds(now()->addMinutes(10)) < 5);
    }

    public function test_reserva_nunca_aparta_mas_de_lo_que_hay_disponible(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(2);
        session(['cart' => [$producto->id => ['qty' => 5]]]);

        $this->irAPago();

        $reserva = StockReservation::where('product_id', $producto->id)->first();
        $this->assertSame(2, $reserva->quantity);
    }

    /**
     * A diferencia de antes, el temporizador ya NO está atado a $stage ===
     * 'pago' -- ver checkout.blade.php. Se muestra apenas hay una reserva
     * ACTIVA de esta sesión (stockReservationSecondsRemaining() > 0), sin
     * importar el step. Este test cubre el caso en que todavía no hay
     * ninguna (Checkout montado directo, sin haber pasado por
     * CartComponent::activarReservaInicial()) -- el otro caso, con una
     * reserva ya activa desde Carro, está en
     * test_el_temporizador_se_muestra_en_entrega_si_ya_hay_una_reserva_de_carro().
     */
    public function test_el_temporizador_no_se_muestra_sin_una_reserva_activa(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('stage', 'entrega');
        $test->assertDontSee('Stock reservado por');

        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');

        $test->assertSee('Stock reservado por');
        $test->assertSee('09:'); // recién activada, arranca cerca de 10:00
    }

    /**
     * "Reserva extendida desde el inicio del checkout" (ver
     * CartComponent::activarReservaInicial()): si el cliente ya hizo clic en
     * "Ir a pagar" desde /carrito, el hold ya está activo para cuando llega a
     * Entrega -- el temporizador debe verse ahí también, no recién en Pago.
     */
    public function test_el_temporizador_se_muestra_en_entrega_si_ya_hay_una_reserva_de_carro(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        // Mismo hold que activaría el clic en "Ir a pagar" de /carrito.
        Livewire::test(CartComponent::class)->call('irAlCheckout');

        $test = Livewire::test(Checkout::class);
        $test->assertSet('stage', 'entrega');
        $test->assertSee('Stock reservado por');
        $test->assertSee('09:');
    }

    public function test_volver_a_entrega_libera_la_reserva(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->irAPago();
        $this->assertNotEmpty(StockReservation::where('product_id', $producto->id)->get());

        $test->call('volverAEntrega');

        $this->assertEmpty(StockReservation::where('product_id', $producto->id)->get());
    }

    public function test_finalizar_pedido_libera_la_reserva_tras_descontar_stock_real(): void
    {
        $this->crearUsuarioListoParaPago();
        PaymentMethod::create([
            'code' => 'test-simple',
            'name' => 'Método de prueba',
            'requires_proof' => false,
            'verification_code_length' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $producto = $this->crearProductoConStock(10);
        session(['cart' => [$producto->id => ['qty' => 2]]]);

        $test = $this->irAPago();
        $test->set('metodoPago', 'test-simple');
        $test->call('procesarPedido');

        $this->assertEmpty(StockReservation::where('product_id', $producto->id)->get());
        // sellForOrder() sí descontó el saldo real -- la reserva ya no hace falta.
        $this->assertSame(8, $producto->stocks()->sum('quantity'));
    }

    public function test_la_reserva_de_un_cliente_reduce_lo_disponible_para_otro(): void
    {
        $this->crearUsuarioListoParaPago();
        $producto = $this->crearProductoConStock(5);
        session(['cart' => [$producto->id => ['qty' => 4]]]);

        // Cliente A activa el hold de 4 unidades.
        $this->irAPago();

        // Cliente B (otra sesión) consulta disponibilidad: sin punto de venta
        // puntual (mismo criterio que /carrito -- chequeo suave), debe ver
        // solo 1 unidad libre (5 reales - 4 reservadas por A).
        $disponibleParaOtro = app(StockService::class)->availableQuantity($producto, null);
        $this->assertSame(1, $disponibleParaOtro);
    }
}
