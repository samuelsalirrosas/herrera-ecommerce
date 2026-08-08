<?php

namespace Tests\Feature;

use App\Livewire\VariantPicker;
use App\Models\PickupPoint;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre VariantPicker::addToCart()/buyNow() -- lo único que sigue siendo
 * Livewire de verdad tras convertir "abrir el modal + elegir presentación" a
 * Alpine puro (ver product-add-circle.blade.php/variant-picker.blade.php,
 * ya no hay ningún roundtrip al servidor para ESO). Mutar session('cart') es
 * server-side por definición, así que estos 2 métodos siguen aquí, ahora
 * recibiendo productId/variantName/quantity como parámetros (antes venían de
 * $this->product/$this->selectedVariant, seteados por un open()/selectVariant()
 * que ya no existen).
 */
class VariantPickerTest extends TestCase
{
    use RefreshDatabase;

    // addToCart()/buyNow() ahora validan stock real (ver StockService::availableQuantity()
    // en VariantPicker.php) -- antes este componente no chequeaba stock para nada. Un
    // punto de venta activo + 20 unidades por variante (bien por encima de lo que
    // cualquier test de este archivo pide) para que esa validación nueva nunca sea la
    // que bloquee estos tests, que siguen cubriendo lo de siempre (variante inválida,
    // producto inexistente, merge de cantidades, redirect).
    protected function crearProductoConVariantes(): Product
    {
        PickupPoint::firstOrCreate(
            ['name' => 'Sede Test'],
            ['active' => true, 'is_default' => true, 'address' => 'x', 'schedule_text' => 'x', 'departamento' => 'x']
        );

        $producto = Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
            'variants' => [
                ['name' => '500 gr', 'price' => 30],
                ['name' => '1 kg', 'price' => 45, 'discount_type' => 'percentage', 'discount_value' => 10],
            ],
        ]);
        $producto->stocks()->update(['quantity' => 20]);

        return $producto;
    }

    public function test_add_to_cart_guarda_la_variante_elegida_en_la_sesion(): void
    {
        $producto = $this->crearProductoConVariantes();

        $test = Livewire::test(VariantPicker::class);
        $test->call('addToCart', $producto->id, '1 kg', 2);

        $this->assertTrue($test->effects['returns'][0]['ok']);

        $cartId = $producto->id . '-1kg';
        $this->assertEquals(2, session('cart')[$cartId]['qty'] ?? null);
    }

    public function test_add_to_cart_suma_en_vez_de_pisar_si_ya_habia_cantidad(): void
    {
        $producto = $this->crearProductoConVariantes();
        $cartId = $producto->id . '-1kg';
        session(['cart' => [$cartId => ['id' => $cartId, 'qty' => 3]]]);

        $test = Livewire::test(VariantPicker::class);
        $test->call('addToCart', $producto->id, '1 kg', 2);

        $this->assertEquals(5, session('cart')[$cartId]['qty']);
    }

    public function test_add_to_cart_rechaza_una_presentacion_que_no_existe_en_el_producto(): void
    {
        $producto = $this->crearProductoConVariantes();

        // "2 kg" no es una presentación real de este producto -- ver
        // variantValidado(), la revalidación server-side que reemplaza al
        // selectVariant() previo (que solo dejaba setear $selectedVariant a
        // un nombre encontrado en el loop).
        $test = Livewire::test(VariantPicker::class);
        $test->call('addToCart', $producto->id, '2 kg', 1);

        $this->assertFalse($test->effects['returns'][0]['ok']);
        $this->assertEmpty(session('cart', []));
    }

    public function test_add_to_cart_rechaza_un_producto_inexistente(): void
    {
        $test = Livewire::test(VariantPicker::class);
        $test->call('addToCart', 999999, '500 gr', 1);

        $this->assertFalse($test->effects['returns'][0]['ok']);
    }

    public function test_buy_now_guarda_en_sesion_y_redirige_al_carrito(): void
    {
        $producto = $this->crearProductoConVariantes();

        $test = Livewire::test(VariantPicker::class);
        $test->call('buyNow', $producto->id, '500 gr', 1)
            ->assertRedirect(route('cart.index'));

        $cartId = $producto->id . '-500gr';
        $this->assertEquals(1, session('cart')[$cartId]['qty'] ?? null);
    }

    public function test_buy_now_no_redirige_ni_guarda_nada_si_la_variante_no_existe(): void
    {
        $producto = $this->crearProductoConVariantes();

        $test = Livewire::test(VariantPicker::class);
        $test->call('buyNow', $producto->id, 'presentacion-inventada', 1)
            ->assertNoRedirect();

        $this->assertEmpty(session('cart', []));
    }
}
