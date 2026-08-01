<?php

namespace Tests\Feature;

use App\Livewire\CartComponent;
use App\Livewire\CartDrawer;
use App\Models\Badge;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartFreeShippingAlertTest extends TestCase
{
    use RefreshDatabase;

    // Contiene <strong> sin escapar (la vista lo renderiza con {!! !!} para
    // resaltar solo "envío gratis") -- por eso assertSee() de abajo pasa
    // false como segundo argumento, si no compararía contra la version
    // HTML-escapada del string.
    protected function alertText(): string
    {
        return __('carrito.free_shipping_alert');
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

    public function test_alerta_aparece_cuando_el_carrito_califica_para_envio_gratis(): void
    {
        $producto = $this->crearProducto(true);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(CartComponent::class);
        $test->assertSet('envioGratisAplica', true);
        $test->assertSee($this->alertText(), false);
    }

    public function test_alerta_no_aparece_cuando_el_carrito_no_califica(): void
    {
        $producto = $this->crearProducto(false);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(CartComponent::class);
        $test->assertSet('envioGratisAplica', false);
        $test->assertDontSee($this->alertText());
    }

    public function test_alerta_no_aparece_con_carrito_vacio(): void
    {
        $test = Livewire::test(CartComponent::class);
        $test->assertSet('envioGratisAplica', false);
        $test->assertDontSee($this->alertText());
    }

    public function test_drawer_alerta_aparece_cuando_el_carrito_califica_para_envio_gratis(): void
    {
        $producto = $this->crearProducto(true);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(CartDrawer::class);
        $test->assertSet('envioGratisAplica', true);
        $test->assertSee($this->alertText(), false);
    }

    public function test_drawer_alerta_no_aparece_cuando_el_carrito_no_califica(): void
    {
        $producto = $this->crearProducto(false);

        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $test = Livewire::test(CartDrawer::class);
        $test->assertSet('envioGratisAplica', false);
        $test->assertDontSee($this->alertText());
    }

    public function test_drawer_alerta_aparece_ni_bien_se_agrega_un_producto_con_envio_gratis(): void
    {
        $test = Livewire::test(CartDrawer::class);
        $test->assertSet('envioGratisAplica', false);

        $producto = $this->crearProducto(true);
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        // Mismo evento que ProductDetail dispara al agregar al carrito.
        $test->dispatch('addToCart', productId: (string) $producto->id);

        $test->assertSet('envioGratisAplica', true);
        $test->assertSee($this->alertText(), false);
    }
}
