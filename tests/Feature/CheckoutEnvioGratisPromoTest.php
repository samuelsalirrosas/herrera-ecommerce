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

class CheckoutEnvioGratisPromoTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioConDireccionCajamarca(): User
    {
        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);
        // El seeder deja precios placeholder en 0.00 -- lo fijamos para poder
        // comprobar que la promoción realmente cancela un costo de envío > 0.
        ShippingZone::where('name', 'Provincias')->update(['price' => 15.00]);

        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);

        // Cajamarca no tiene punto de retiro real mapeado -> se recomienda
        // Despacho Programado por defecto (ver CheckoutEntregaTest).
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

    protected function crearProducto(bool $conEnvioGratis): Product
    {
        $product = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);

        if ($conEnvioGratis) {
            $badge = Badge::updateOrCreate(
                ['name' => 'Envío gratis', 'group' => 'secundario'],
                ['color_variant' => 'default', 'sort_order' => 0]
            );
            $product->secundarioBadges()->sync([$badge->id => ['group' => 'secundario']]);
        }

        return $product;
    }

    public function test_promocion_activa_cuando_un_producto_tiene_badge_y_entrega_es_domicilio(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $productoConBadge = $this->crearProducto(true);
        $productoSinBadge = $this->crearProducto(false);

        session(['cart' => [
            $productoConBadge->id => ['qty' => 1],
            $productoSinBadge->id => ['qty' => 1],
        ]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('deliveryOption', 'domicilio');
        $test->assertSet('envioGratisPromoActiva', true);

        $costoEnvio = $test->get('costoEnvio');
        $this->assertGreaterThan(0, $costoEnvio);
        $this->assertEquals($costoEnvio, $test->instance()->promocionEnvioGratis());
        // El envío queda cancelado por la promoción: el Total equivale al subtotal solo.
        $this->assertEquals($test->get('subtotal'), $test->get('total'));

        $test->assertSee('Promoción de envío GRATUITO');
    }

    public function test_promocion_no_aplica_sin_badge(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $producto = $this->crearProducto(false);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('envioGratisPromoActiva', false);
        $this->assertEquals(0.0, $test->instance()->promocionEnvioGratis());
        $test->assertDontSee('Promoción de envío GRATUITO');
    }

    public function test_promocion_no_aplica_en_punto_de_retiro(): void
    {
        $this->crearUsuarioConDireccionCajamarca();
        $producto = $this->crearProducto(true);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSet('envioGratisPromoActiva', true);

        $test->set('deliveryOption', 'retiro');
        $this->assertEquals(0.0, $test->instance()->promocionEnvioGratis());
        $test->assertDontSee('Promoción de envío GRATUITO');
    }
}
