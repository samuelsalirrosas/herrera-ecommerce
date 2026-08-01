<?php

namespace Tests\Feature;

use App\Livewire\Checkout;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\PickupPointSeeder;
use Database\Seeders\ShippingZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutProductosAccordionTest extends TestCase
{
    use RefreshDatabase;

    protected function crearUsuarioSinDireccion(): User
    {
        $this->seed(ShippingZoneSeeder::class);
        $this->seed(PickupPointSeeder::class);

        $user = User::factory()->create(['onboarding_completed_at' => now()]);
        $this->actingAs($user);

        return $user;
    }

    public function test_encabezado_muestra_cantidad_y_totales_con_precio_tachado_cuando_hay_descuento(): void
    {
        $this->crearUsuarioSinDireccion();

        $conDescuento = Product::create([
            'category_id' => null,
            'name' => 'Cafe con descuento',
            'slug' => 'cafe-con-descuento',
            'brand' => 'Marca',
            'price' => 100,
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'is_active' => true,
        ]);
        $sinDescuento = Product::create([
            'category_id' => null,
            'name' => 'Cafe sin descuento',
            'slug' => 'cafe-sin-descuento',
            'brand' => 'Marca',
            'price' => 50,
            'is_active' => true,
        ]);

        session(['cart' => [
            $conDescuento->id => ['qty' => 1],
            $sinDescuento->id => ['qty' => 1],
        ]]);

        $test = Livewire::test(Checkout::class);

        // Original: 100 + 50 = 150. Con descuento: 80 + 50 = 130.
        $this->assertEquals(150.0, $test->instance()->totalProductosOriginal());
        $this->assertEquals(130.0, $test->get('subtotal'));

        $test->assertSee('Productos (2)');
        $test->assertSee('150.00'); // precio tachado (original)
        $test->assertSee('130.00'); // precio final
    }

    public function test_no_muestra_precio_tachado_cuando_ningun_producto_tiene_descuento(): void
    {
        $this->crearUsuarioSinDireccion();

        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe sin descuento',
            'slug' => 'cafe-sin-descuento-2',
            'brand' => 'Marca',
            'price' => 50,
            'is_active' => true,
        ]);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);

        $this->assertEquals($test->get('subtotal'), $test->instance()->totalProductosOriginal());
        $test->assertSee('Productos (1)');
        $test->assertDontSee('line-through');
    }

    public function test_listado_de_productos_esta_colapsado_por_defecto(): void
    {
        $this->crearUsuarioSinDireccion();

        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-accordion',
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(Checkout::class);
        $test->assertSee('productosOpen: false');
    }
}
