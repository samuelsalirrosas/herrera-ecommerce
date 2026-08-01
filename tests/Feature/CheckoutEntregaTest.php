<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\User;
use App\Support\Ubigeo;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutEntregaTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConCarrito(): User
    {
        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);

        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $product = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test',
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);
        $this->actingAs($user);
        session(['cart' => [$product->id => ['qty' => 2]]]);

        return $user;
    }

    public function test_flujo_completo_nueva_direccion_en_lima(): void
    {
        $this->crearUsuarioConCarrito();

        $test = Livewire::test(Checkout::class);
        $test->assertSet('addressConfirmed', false);

        $depLima = collect(Ubigeo::departamentos())->firstWhere('nombre', 'Lima');
        $test->set('formDepartamentoId', $depLima['id']);
        $this->assertNotEmpty($test->get('provinciasDisponibles'));

        $provLima = collect($test->get('provinciasDisponibles'))->firstWhere('nombre', 'Lima');
        $test->set('formProvinciaId', $provLima['id']);
        $this->assertNotEmpty($test->get('distritosDisponibles'));

        $distrito = collect($test->get('distritosDisponibles'))->first();
        $test->set('formDistritoId', $distrito['id']);
        $test->set('formCalle', 'Av. Siempre Viva');
        $test->set('formNumero', '742');
        $test->set('formCelular', '987654321');
        $test->set('formLabel', 'Casa');
        $test->set('formFavorita', true);

        $test->call('guardarNuevaDireccion');
        $test->assertHasNoErrors();
        $test->assertSet('addressConfirmed', true);
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Lima')->value('id'),
            $test->get('selectedPickupPointKey')
        );
        // Lima matchea un punto de retiro real -> se prioriza "retiro" por defecto
        // aunque también haya zona de envío disponible para Despacho Programado.
        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame('Lima Metropolitana', $test->instance()->shippingZone->name);
        $test->assertSet('costoEnvio', 0); // "retiro" siempre cuesta 0

        $this->assertDatabaseCount('addresses', 1);
        $address = Address::first();
        $this->assertTrue((bool) $address->es_favorita);
        $this->assertEquals('Lima', $address->departamento_nombre);

        // Cambiar manualmente a "domicilio" cobra el precio de la zona de envío
        $test->set('deliveryOption', 'domicilio');
        $test->assertSet('costoEnvio', 0.0); // precio placeholder del seeder

        // Y el cliente puede volver a elegir "retiro" manualmente (costo 0 / Gratis)
        $test->set('deliveryOption', 'retiro');
        $test->assertSet('costoEnvio', 0);

        // costoEnvioDomicilio() debe seguir reportando el precio de la zona aunque esté en modo retiro
        $this->assertEquals(0.0, $test->instance()->costoEnvioDomicilio());

        // irAPago (con datos de contacto) avanza al stage de pago y notifica al timeline
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');
        $test->assertHasNoErrors();
        $test->assertSet('stage', 'pago');
        $test->assertDispatched('checkout-stage-changed', stage: 'pago');

        // El evento 'go-to-entrega' (disparado por CartComponent::goToStep) regresa el stage
        $test->dispatch('go-to-entrega');
        $test->assertSet('stage', 'entrega');

        // Eliminar el único producto del carrito redirige a /carrito
        $cartKey = $test->get('cartItems')[0]['cart_key'];
        $test->call('removeCartItem', $cartKey)->assertRedirect(route('cart.index'));
    }

    // Reproduce el bug reportado: "Continuar" se quedaba en "Validando..." sin
    // avanzar porque irAPago() exige nombres/apellidos pero el Step 2 (Entrega)
    // no tiene ningún input para esos campos -- deben llegar precargados desde
    // el perfil (igual que ya pasaba con correo), sin que nada los setee a mano.
    public function test_irapago_avanza_sin_setear_nombres_apellidos_a_mano(): void
    {
        $user = $this->crearUsuarioConCarrito();
        $user->forceFill(['name' => 'Juan Perez'])->save();

        Address::crearParaUsuario($user->id, [
            'label' => 'Casa',
            'departamento_id' => '1501',
            'departamento_nombre' => 'Lima',
            'provincia_id' => '1501',
            'provincia_nombre' => 'Lima',
            'distrito_id' => '150101',
            'distrito_nombre' => 'Lima',
            'calle' => 'Av. Test',
            'numero' => '123',
            'interior' => null,
            'celular' => '987654321',
            'es_favorita' => true,
        ]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('addressConfirmed', true);
        $test->assertSet('nombres', 'Juan');
        $test->assertSet('apellidos', 'Perez');

        $test->call('irAPago');
        $test->assertHasNoErrors();
        $test->assertSet('stage', 'pago');
    }

    public function test_usuario_con_direccion_guardada_ve_mi_direccion_de_entrada(): void
    {
        $user = $this->crearUsuarioConCarrito();

        Address::crearParaUsuario($user->id, [
            'label' => 'Oficina',
            'departamento_id' => '3518',
            'departamento_nombre' => 'Huanuco',
            'provincia_id' => '3567',
            'provincia_nombre' => 'Leoncio Prado',
            'distrito_id' => '3568',
            'distrito_nombre' => 'Rupa Rupa',
            'calle' => 'Jr. Ejemplo',
            'numero' => '100',
            'interior' => null,
            'celular' => '912345678',
            'es_favorita' => true,
        ]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('addressConfirmed', true);
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Tingo María')->value('id'),
            $test->get('selectedPickupPointKey')
        );
        // Huanuco/Leoncio Prado matchea un punto de retiro real -> "retiro" por defecto
        $test->assertSet('deliveryOption', 'retiro');
        // Huanuco/Leoncio Prado no matchea ninguna ubicación de envío -> cae a la zona default "Provincias"
        $this->assertSame('Provincias', $test->instance()->shippingZone->name);
        $test->assertSet('costoEnvio', 0); // "retiro" siempre cuesta 0
        $test->assertSee('Mi dirección');
        $test->assertSee('Jr. Ejemplo 100');
    }

    public function test_direccion_sin_punto_de_retiro_real_recomienda_despacho_programado(): void
    {
        $user = $this->crearUsuarioConCarrito();

        // Cajamarca no tiene ningún punto de retiro mapeado (solo hay puntos reales en
        // Lima/Huánuco/Ica/Junín) -- debe caer al punto is_default (Chanchamayo) solo
        // para poder mostrarlo como opción manual, pero NO debe quedar recomendado por
        // defecto: al no haber un punto de retiro real cerca, se recomienda Despacho
        // Programado en su lugar.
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

        $test = Livewire::test(Checkout::class);
        $test->assertSet('addressConfirmed', true);
        $test->assertSet('deliveryOption', 'domicilio');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Chanchamayo (Sede Principal)')->value('id'),
            $test->get('selectedPickupPointKey')
        );
        // La zona de envío sí tiene fallback ("Provincias"), por eso hay despacho disponible
        $this->assertSame('Provincias', $test->instance()->shippingZone->name);
    }
}
