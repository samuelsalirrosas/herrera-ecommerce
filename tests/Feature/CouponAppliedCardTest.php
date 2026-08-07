<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre la tarjeta "cupón aplicado" del Step 3 (pago) del checkout: que
 * reemplace al input cuando el cupón es válido, que el texto de descuento sea
 * el correcto según el TIPO de cupón (porcentaje vs monto fijo -- antes no
 * existía "appliedCouponType"/"appliedCouponValue", así que este texto no se
 * podía armar), y que "quitarCupon" limpie ese estado nuevo también. No cubre
 * la lógica de elegibilidad del cupón (Coupon::razonInvalidez), que no cambió.
 */
class CouponAppliedCardTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioListoParaPago(): User
    {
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

    protected function crearProducto(float $price = 100): Product
    {
        return Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => $price,
            'is_active' => true,
        ]);
    }

    /** Deja el checkout en el Step 3 (pago), donde vive el bloque de cupón. */
    protected function checkoutEnStagePago()
    {
        $test = Livewire::test(Checkout::class);
        $test->set('nombres', 'Juan');
        $test->set('apellidos', 'Perez');
        $test->set('correo', 'juan@example.com');
        $test->call('irAPago');
        $test->assertSet('stage', 'pago');

        return $test;
    }

    public function test_cupon_de_monto_fijo_muestra_la_tarjeta_con_el_monto_en_soles(): void
    {
        $this->crearUsuarioListoParaPago();
        Coupon::create(['code' => 'FIJO10', 'type' => 'fixed', 'value' => 10, 'active' => true]);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->checkoutEnStagePago();
        $test->set('couponCode', 'FIJO10');
        $test->call('aplicarCupon');
        $test->assertHasNoErrors('couponCode');

        $test->assertSet('appliedCouponType', 'fixed');
        $this->assertEquals('S/ 10.00', $test->instance()->cuponDescuentoTexto());

        // El input desaparece (ya no debe verse "Aplicar") y aparece la tarjeta.
        $test->assertSee('FIJO10');
        $test->assertSee('Ganaste un descuento de S/ 10.00');
        $test->assertDontSee('Ingresa el código');
    }

    public function test_cupon_de_porcentaje_muestra_el_porcentaje_no_el_monto_en_soles(): void
    {
        $this->crearUsuarioListoParaPago();
        Coupon::create(['code' => 'PORC20', 'type' => 'percentage', 'value' => 20, 'active' => true]);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->checkoutEnStagePago();
        $test->set('couponCode', 'PORC20');
        $test->call('aplicarCupon');
        $test->assertHasNoErrors('couponCode');

        $test->assertSet('appliedCouponType', 'percentage');
        // 20% de 100 = 20 soles de descuento, pero la tarjeta debe mostrar el
        // PORCENTAJE (20%), no el monto resultante (S/ 20.00) -- son 2 textos
        // distintos y solo uno es correcto para este tipo de cupón.
        $this->assertEquals(20.0, $test->get('couponDiscount'));
        $this->assertEquals('20%', $test->instance()->cuponDescuentoTexto());
        $test->assertSee('Ganaste un descuento de 20%');
        $test->assertDontSee('Ganaste un descuento de S/');
    }

    public function test_cupon_porcentaje_con_decimales_no_pierde_el_decimal_real(): void
    {
        $this->crearUsuarioListoParaPago();
        Coupon::create(['code' => 'DOCEYMEDIO', 'type' => 'percentage', 'value' => 12.5, 'active' => true]);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->checkoutEnStagePago();
        $test->set('couponCode', 'DOCEYMEDIO');
        $test->call('aplicarCupon');

        $this->assertEquals('12.5%', $test->instance()->cuponDescuentoTexto());
    }

    public function test_quitar_cupon_limpia_el_tipo_y_valor_y_vuelve_a_mostrar_el_input(): void
    {
        $this->crearUsuarioListoParaPago();
        Coupon::create(['code' => 'FIJO10', 'type' => 'fixed', 'value' => 10, 'active' => true]);
        $producto = $this->crearProducto(100);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = $this->checkoutEnStagePago();
        $test->set('couponCode', 'FIJO10');
        $test->call('aplicarCupon');
        $test->assertSet('appliedCouponType', 'fixed');

        $totalConCupon = $test->get('total');

        $test->call('quitarCupon');

        $test->assertSet('appliedCouponId', null);
        $test->assertSet('appliedCouponCode', null);
        $test->assertSet('appliedCouponType', null);
        $test->assertSet('appliedCouponValue', 0);
        $test->assertSet('couponDiscount', 0);
        $this->assertGreaterThan($totalConCupon, $test->get('total'));

        // Vuelve a verse el input vacío (estado original), no la tarjeta.
        $test->assertSee('Ingresa el código');
        $test->assertDontSee('Ganaste un descuento');
    }
}
