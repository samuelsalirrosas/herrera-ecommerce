<?php

namespace Tests\Feature;

use App\Livewire\CartComponent;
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
 * "Reserva extendida desde el inicio del checkout": el hard lock de 10 min
 * (ver StockService::reserveCart()) ya no arranca recién en Checkout::irAPago()
 * (Step 3 / Pago) -- arranca al hacer clic en "Ir a pagar"/"Continuar" desde
 * /carrito (Step 1, ver CartComponent::activarReservaInicial()), contra el
 * punto de venta por defecto (todavía no hay dirección/opción de entrega
 * elegida). Checkout::irAPago() la RENUEVA más adelante contra el punto de
 * venta real, mismo reservationToken() (session()->getId()) en ambos lados
 * -- ver CheckoutStockReservationTest para la activación/renovación/liberación
 * ya cubiertas del lado de Checkout, este archivo cubre el lado de /carrito y
 * el handoff entre ambos componentes.
 */
class CartCheckoutReservationHandoffTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConPuntoDeVenta(): User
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

    public function test_ir_a_pagar_desde_carrito_activa_la_reserva_antes_de_llegar_a_pago(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(5);
        session(['cart' => [$producto->id => ['qty' => 3]]]);

        $test = Livewire::test(CartComponent::class);
        $test->call('irAlCheckout');

        $this->assertSame(2, $test->get('step'));

        $reserva = StockReservation::where('product_id', $producto->id)->first();
        $this->assertNotNull($reserva);
        $this->assertSame(3, $reserva->quantity);
        $this->assertTrue($reserva->expires_at->isFuture());
        // Tolerancia más ancha que el "< 5" de CheckoutStockReservationTest a
        // propósito: acá el margen debe cubrir tanto el tiempo entre crear la
        // reserva y esta aserción como el propio setup del test (seed +
        // Livewire::test() + mount de CartComponent), más lento bajo la suite
        // completa que corriendo este archivo solo.
        $this->assertTrue($reserva->expires_at->diffInSeconds(now()->addMinutes(10)) < 15);
    }

    public function test_carrito_no_muestra_el_temporizador_antes_del_primer_ir_a_pagar(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(5);
        session(['cart' => [$producto->id => ['qty' => 2]]]);

        $test = Livewire::test(CartComponent::class);

        // Primera visita a /carrito -- todavía no existe ningún hold de esta
        // sesión, no hay nada que contar (ver CartComponent::stockReservationSecondsRemaining()).
        $test->assertDontSee('Stock reservado por');
    }

    public function test_carrito_muestra_el_temporizador_al_volver_tras_ir_a_pagar(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(5);
        session(['cart' => [$producto->id => ['qty' => 2]]]);

        $test = Livewire::test(CartComponent::class);
        $test->call('irAlCheckout'); // crea el hold, avanza a Step 2

        // "Colócalo en la misma ubicación en los 3 steps": retrocede a
        // /carrito (Step 1) y el temporizador debe seguir visible ahí, junto
        // a "Resumen de compra" -- mismo hold que ya se activó, no uno nuevo.
        $test->call('goToStep', 1);

        $test->assertSee('Stock reservado por');
        $test->assertSee('09:'); // recién activada, arranca cerca de 10:00
    }

    public function test_volver_al_carrito_con_reserva_propia_no_muestra_alerta_falsa(): void
    {
        // Todo el stock reservado por esta MISMA sesión -- sin excluir su
        // propio token (ver el fix en CartComponent::loadCart()),
        // availableQuantity() se restaría a sí misma y /carrito mostraría
        // "Agotado" sobre algo que el cliente mismo ya tiene apartado.
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(3);
        session(['cart' => [$producto->id => ['qty' => 3]]]);

        $test = Livewire::test(CartComponent::class);
        $test->call('irAlCheckout'); // crea la reserva de las 3 unidades, avanza a Step 2

        $this->assertNotEmpty(StockReservation::where('product_id', $producto->id)->get());

        // Retrocede al Carrito (clic en el nodo "Carrito" del timeline) y
        // fuerza un recálculo del chequeo suave -- mismo camino que toma el
        // navegador real al volver a /carrito con el hold ya activo.
        $test->call('goToStep', 1);
        $test->call('loadCart');

        // "Sin alertas FALSAS de sin stock": el ítem nunca debe caer a 'out'
        // (ni al banner "Agotado temporalmente", ni al bloqueo de "Continuar")
        // por culpa de su PROPIO hold. Sigue apareciendo como 'partial'
        // ("Máximo disponible: 3") porque available === requested cae en la
        // rama a propósito "pegajosa" de loadCart() (ver el comentario ahí
        // mismo) -- eso es informativo nada más, no un problema real: el
        // cliente reservó exactamente las 3 unidades que pidió, y las 3
        // siguen siendo suyas.
        $this->assertSame(1, $test->get('step'));
        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $issue = $issues[array_key_first($issues)];
        $this->assertSame('partial', $issue['status']);
        $this->assertSame(3, $issue['available']);
        $this->assertSame(3, $issue['requested']);
        $test->assertDontSee('Agotado temporalmente');
        $test->assertDontSee('No disponibles para esta compra');

        // Y el hold propio tampoco bloquea "Continuar" -- solo 'out' lo hace
        // (ver el @disabled($firstOutOfStockCartId !== null) del botón).
        $this->assertNull($test->get('firstOutOfStockCartId'));
    }

    public function test_irapago_renueva_la_reserva_inicial_en_vez_de_duplicarla(): void
    {
        $user = $this->crearUsuarioConPuntoDeVenta();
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
        $producto = $this->crearProductoConStock(5);
        session(['cart' => [$producto->id => ['qty' => 3]]]);

        Livewire::test(CartComponent::class)->call('irAlCheckout');
        $this->assertCount(1, StockReservation::where('product_id', $producto->id)->get());

        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');

        // Sigue habiendo UNA sola fila para esta sesión, no dos -- reserveCart()
        // reemplaza la reserva anterior del mismo token en vez de acumular
        // (ver StockService::reserveCart()).
        $reservas = StockReservation::where('product_id', $producto->id)->get();
        $this->assertCount(1, $reservas);
        $this->assertSame(3, $reservas->first()->quantity);
    }

    public function test_reserva_expirada_no_bloquea_el_carrito_y_se_revalida_al_reintentar_pago(): void
    {
        $this->crearUsuarioConPuntoDeVenta();
        $producto = $this->crearProductoConStock(3);
        session(['cart' => [$producto->id => ['qty' => 3]]]);

        $test = Livewire::test(CartComponent::class);
        $test->call('irAlCheckout');

        // Simula el TTL de 10 min ya vencido -- StockReservation::scopeActive()
        // (expires_at > now()) deja de contarla contra nadie, sin necesidad de
        // un job/cron que la borre para que el efecto sea "liberada".
        StockReservation::where('product_id', $producto->id)->update(['expires_at' => now()->subMinute()]);

        $test->call('goToStep', 1);
        $test->call('loadCart');
        // Vencida o no, la fila expirada ya no cuenta como reservada por
        // nadie (scopeActive()) -- el producto sigue comprable, nunca 'out'
        // (misma rama informativa "pegajosa" que el otro test: available===
        // requested === 3 sigue marcando 'partial', no es un problema real).
        $this->assertNull($test->get('firstOutOfStockCartId'));

        // Mientras tanto, otro cliente se lleva las 3 unidades reales.
        $producto->stocks()->update(['quantity' => 0]);

        // El cliente original reintenta avanzar: el chequeo suave de /carrito
        // ya detecta el faltante real (Recuperación) en vez de asumir que su
        // hold vencido lo sigue cubriendo.
        $test->call('loadCart');
        $issues = $test->get('stockIssues');
        $this->assertNotEmpty($issues);
        $this->assertSame('out', $issues[array_key_first($issues)]['status']);
    }
}
