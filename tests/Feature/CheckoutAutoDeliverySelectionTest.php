<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre la tabla de casos de "Selección automática del tipo de entrega según
 * dirección del cliente": al cargar una dirección confirmada, el checkout debe
 * reusar PickupPoint::resolverExactoPara() (mismo match jerárquico distrito ->
 * provincia -> departamento que ya usa el selector de punto de retiro) para
 * decidir el deliveryOption por defecto, y esa auto-selección solo debe aplicar
 * como valor inicial -- nunca debe pisar una elección manual del cliente.
 */
class CheckoutAutoDeliverySelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);
    }

    protected function crearUsuarioConCarritoYDireccion(array $direccion): User
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $product = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);
        $this->actingAs($user);
        session(['cart' => [$product->id => ['qty' => 1]]]);

        Address::crearParaUsuario($user->id, [
            'label' => 'Casa',
            'departamento_id' => 'dep-x',
            'departamento_nombre' => $direccion['departamento'],
            'provincia_id' => 'prov-x',
            'provincia_nombre' => $direccion['provincia'],
            'distrito_id' => 'dist-x',
            'distrito_nombre' => $direccion['distrito'],
            'calle' => 'Jr. Test',
            'numero' => '100',
            'interior' => null,
            'celular' => '987654321',
            'es_favorita' => true,
        ]);

        return $user;
    }

    /** Caso 1: Lima / Lima / Miraflores -> Punto de retiro Lima (match por departamento) -> retiro */
    public function test_caso1_lima_matchea_por_departamento(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => 'Miraflores',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Lima')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 2: Huánuco / Leoncio Prado / cualquier distrito -> Tingo María (match específico por provincia) -> retiro */
    public function test_caso2_huanuco_leoncio_prado_matchea_tingo_maria_por_provincia(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Huanuco', 'provincia' => 'Leoncio Prado', 'distrito' => 'Cualquier Distrito',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Tingo María')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 3: Huánuco / Huamalíes / cualquier distrito -> Punto de retiro Huánuco (match por departamento, NO Tingo María) -> retiro */
    public function test_caso3_huanuco_huamalies_matchea_solo_por_departamento(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Huanuco', 'provincia' => 'Huamalies', 'distrito' => 'Cualquier Distrito',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Huánuco')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 4: Ica / Chincha / Chincha Alta -> Punto de retiro Chincha -> retiro */
    public function test_caso4_ica_chincha_matchea_chincha(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Ica', 'provincia' => 'Chincha', 'distrito' => 'Chincha Alta',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Chincha')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 5: Junín / Chanchamayo / La Merced -> Punto de retiro Chanchamayo (match real, no solo el fallback is_default) -> retiro */
    public function test_caso5_junin_chanchamayo_matchea_de_forma_real(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Junin', 'provincia' => 'Chanchamayo', 'distrito' => 'La Merced',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Chanchamayo (Sede Principal)')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 6: Arequipa / Arequipa / Cercado -> ningún punto de retiro coincide -> domicilio */
    public function test_caso6_arequipa_sin_match_recomienda_domicilio(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Arequipa', 'provincia' => 'Arequipa', 'distrito' => 'Cercado',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'domicilio');
    }

    /** Caso 7: Cusco / cualquier provincia/distrito -> ningún punto de retiro coincide -> domicilio */
    public function test_caso7_cusco_sin_match_recomienda_domicilio(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Cusco', 'provincia' => 'Cualquier Provincia', 'distrito' => 'Cualquier Distrito',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'domicilio');
    }

    /** Caso 8: Tingo María inactivo -> cae al siguiente match válido de la jerarquía (Huánuco departamento) */
    public function test_caso8_punto_mas_especifico_inactivo_cae_al_siguiente_nivel_activo(): void
    {
        PickupPoint::where('name', 'Punto de retiro Tingo María')->update(['active' => false]);

        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Huanuco', 'provincia' => 'Leoncio Prado', 'distrito' => 'Cualquier Distrito',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'retiro');
        $this->assertSame(
            PickupPoint::where('name', 'Punto de retiro Huánuco')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 8b: si además el punto de departamento también está inactivo, no debe sugerir ningún punto inactivo -> domicilio */
    public function test_caso8b_sin_ningun_punto_activo_en_la_jerarquia_cae_a_domicilio(): void
    {
        PickupPoint::where('name', 'Punto de retiro Tingo María')->update(['active' => false]);
        PickupPoint::where('name', 'Punto de retiro Huánuco')->update(['active' => false]);

        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Huanuco', 'provincia' => 'Leoncio Prado', 'distrito' => 'Cualquier Distrito',
        ]);

        $test = Livewire::test(Checkout::class);

        $test->assertSet('deliveryOption', 'domicilio');
        // El selector puede seguir ofreciendo el punto is_default como relleno,
        // pero no debe quedar auto-seleccionado como "retiro".
        $this->assertNotSame(
            PickupPoint::where('name', 'Punto de retiro Tingo María')->value('id'),
            $test->get('selectedPickupPointKey')
        );
    }

    /** Caso 9: el cliente cambia manualmente de punto de retiro -> se mantiene 'retiro' pero con el punto elegido a mano */
    public function test_caso9_cambio_manual_de_punto_de_retiro_no_se_revierte(): void
    {
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => 'Miraflores',
        ]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('deliveryOption', 'retiro');

        $puntoElegidoManualmente = PickupPoint::where('name', 'Punto de retiro Chincha')->value('id');
        $test->set('selectedPickupPointKey', $puntoElegidoManualmente);

        $test->assertSet('deliveryOption', 'retiro');
        $test->assertSet('selectedPickupPointKey', $puntoElegidoManualmente);

        // Otra actualización de propiedad no relacionada no debe revertir la elección manual
        $test->set('nombres', 'Juan');
        $test->assertSet('selectedPickupPointKey', $puntoElegidoManualmente);
    }

    /** Caso 10: el cliente cambia manualmente de tipo de entrega -> se respeta y no se vuelve a auto-seleccionar */
    public function test_caso10_cambio_manual_de_tipo_de_entrega_no_se_revierte(): void
    {
        // Dirección que auto-selecciona 'retiro' (Lima matchea)
        $this->crearUsuarioConCarritoYDireccion([
            'departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => 'Miraflores',
        ]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('deliveryOption', 'retiro');

        $test->set('deliveryOption', 'domicilio');
        $test->assertSet('deliveryOption', 'domicilio');

        // Otra actualización de propiedad no relacionada (re-render) no debe revertir la elección manual
        $test->set('nombres', 'Juan');
        $test->assertSet('deliveryOption', 'domicilio');
        $test->set('apellidos', 'Perez');
        $test->assertSet('deliveryOption', 'domicilio');
    }

    /** Al cambiar de dirección (otra guardada), la auto-selección se recalcula desde cero, descartando cualquier elección manual hecha para la dirección anterior. */
    public function test_cambio_de_direccion_recalcula_la_auto_seleccion_desde_cero(): void
    {
        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $product = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);
        $this->actingAs($user);
        session(['cart' => [$product->id => ['qty' => 1]]]);

        $direccionLima = Address::crearParaUsuario($user->id, [
            'label' => 'Casa', 'departamento_id' => 'dep-lima', 'departamento_nombre' => 'Lima',
            'provincia_id' => 'prov-lima', 'provincia_nombre' => 'Lima',
            'distrito_id' => 'dist-lima', 'distrito_nombre' => 'Miraflores',
            'calle' => 'Jr. Test', 'numero' => '100', 'interior' => null,
            'celular' => '987654321', 'es_favorita' => true,
        ]);

        $direccionCusco = Address::crearParaUsuario($user->id, [
            'label' => 'Trabajo', 'departamento_id' => 'dep-cusco', 'departamento_nombre' => 'Cusco',
            'provincia_id' => 'prov-cusco', 'provincia_nombre' => 'Cusco',
            'distrito_id' => 'dist-cusco', 'distrito_nombre' => 'Cusco',
            'calle' => 'Jr. Otro', 'numero' => '200', 'interior' => null,
            'celular' => '912345678', 'es_favorita' => false,
        ]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('selectedAddressId', $direccionLima->id);
        $test->assertSet('deliveryOption', 'retiro');

        // El cliente cambia manualmente el punto de retiro sugerido para Lima...
        $puntoElegidoManualmente = PickupPoint::where('name', 'Punto de retiro Chincha')->value('id');
        $test->set('selectedPickupPointKey', $puntoElegidoManualmente);
        $test->assertSet('selectedPickupPointKey', $puntoElegidoManualmente);

        // ...pero luego elige otra dirección guardada sin punto de retiro real cerca:
        // la auto-selección se vuelve a correr desde cero, descartando esa elección manual.
        $test->set('selectedAddressId', $direccionCusco->id);

        $test->assertSet('deliveryOption', 'domicilio');
        $this->assertNotSame($puntoElegidoManualmente, $test->get('selectedPickupPointKey'));
    }
}
