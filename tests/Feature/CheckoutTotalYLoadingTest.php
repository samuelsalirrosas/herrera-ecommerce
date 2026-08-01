<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Address;
use App\Models\Badge;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutTotalYLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConDireccionCajamarca(): User
    {
        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);
        ShippingZone::where('name', 'Provincias')->update(['price' => 15.00]);

        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);

        // Cajamarca no tiene punto de retiro real -> recomienda Despacho Programado.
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

    protected function crearProductoConBadgeEnvioGratis(): Product
    {
        $product = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);

        $badge = Badge::updateOrCreate(
            ['name' => 'Envío gratis', 'group' => 'secundario'],
            ['color_variant' => 'default', 'sort_order' => 0]
        );
        $product->secundarioBadges()->sync([$badge->id => ['group' => 'secundario']]);

        return $product;
    }

    /** Bug: "Subtotal" restaba 10 soles fijos en la vista, aunque $total (la propiedad real) ya estaba bien calculado. */
    public function test_subtotal_mostrado_en_la_vista_coincide_con_el_subtotal_real(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe Sin Promo',
            'slug' => 'cafe-sin-promo-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);

        $test->assertSee('S/ ' . number_format($test->get('subtotal'), 2));
        $test->assertDontSee('S/ ' . number_format($test->get('subtotal') - 10, 2));
    }

    public function test_total_renderizado_refleja_el_descuento_de_la_promocion(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $producto = $this->crearProductoConBadgeEnvioGratis();
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('deliveryOption', 'domicilio');

        $costoEnvio = $test->get('costoEnvio');
        $subtotal = $test->get('subtotal');
        $this->assertGreaterThan(0, $costoEnvio);

        // El Total renderizado en pantalla debe ser exactamente el subtotal (envío cancelado por la promo).
        $test->assertSee('S/ ' . number_format($subtotal, 2));
        $this->assertEquals($subtotal, $test->get('total'));

        // Nunca debe verse el total "roto" (subtotal + envío sin descontar la promo).
        $totalSinDescuento = $subtotal + $costoEnvio;
        if (round($totalSinDescuento, 2) !== round($subtotal, 2)) {
            $test->assertDontSee('S/ ' . number_format($totalSinDescuento, 2));
        }
    }

    public function test_total_suma_envio_normalmente_cuando_no_aplica_promocion(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe Sin Badge',
            'slug' => 'cafe-sin-badge-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('envioGratisPromoActiva', false);

        $subtotal = $test->get('subtotal');
        $costoEnvio = $test->get('costoEnvio');

        $this->assertEquals($subtotal + $costoEnvio, $test->get('total'));
        $test->assertSee('S/ ' . number_format($subtotal + $costoEnvio, 2));
    }

    public function test_filas_de_envio_y_promocion_tienen_wire_target_para_el_loading(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $producto = $this->crearProductoConBadgeEnvioGratis();
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);

        $test->assertSeeHtml('wire:target="deliveryOption,selectedAddressId,guardarNuevaDireccion"');
        $test->assertSeeHtml('class="skeleton"');
    }
}
