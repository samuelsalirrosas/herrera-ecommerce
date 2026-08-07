<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cubre la regla de negocio: en /carrito con 1+ unidades en el carrito, el
 * navbar muestra SOLO logo + carrito (categorías/buscador/idioma/avatar/
 * hamburguesa ocultos vía .nav-hide-on-cart, ver app.blade.php). Con el
 * carrito vacío, o en cualquier otra ruta, el navbar se ve completo.
 *
 * Esta funcionalidad ya existía una vez (con este mismo mecanismo: $hideNavOptions/
 * $onCartRoute en Blade + navCartCount en Alpine, sincronizado por
 * CartCounter::dispatchNavCartCount()) y fue eliminada por completo en un cambio
 * sin commitear -- este test existe para que una futura limpieza de "código
 * muerto" no la vuelva a borrar en silencio.
 *
 * No se prueba acá el toggle EN VIVO (sin recargar) al hacer +/- en /carrito --
 * eso depende del navegador ejecutando Alpine/el evento "nav-cart-count-updated"
 * y no es observable desde un test HTTP de PHPUnit; el mecanismo es el mismo
 * (mismo evento, mismo listener) que ya sincroniza el badge de CartCounter.
 */
class CartRouteNavbarVisibilityTest extends TestCase
{
    use RefreshDatabase;

    // Marcadores que solo aparecen en el HTML cuando Blade elige la rama
    // "nav-hide-on-cart" del ternario -- a propósito NO se usa un simple
    // assertSee('nav-hide-on-cart') porque ese string también vive, siempre,
    // dentro de los bindings :class="{ 'nav-hide-on-cart': ... }" de Alpine
    // (con dos puntos, no con comilla de cierre), sin importar si está activo.
    private const MARKER_CATEGORIAS = 'd-md-block nav-hide-on-cart"';
    private const MARKER_BUSCADOR_DESKTOP = 'navbar-search-form nav-hide-on-cart" id="navSearchForm"';
    private const MARKER_IDIOMA = 'nav-item dropdown nav-hide-on-cart"';
    private const MARKER_FILA2_MOBILE = 'align-items-center nav-hide-on-cart"';

    protected function crearProducto(): Product
    {
        return Product::create([
            'category_id' => null,
            'name' => 'Cafe Test',
            'slug' => 'cafe-test-' . uniqid(),
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);
    }

    protected function assertNavbarCompleto($response): void
    {
        $response->assertOk();
        $response->assertDontSee(self::MARKER_CATEGORIAS, false);
        $response->assertDontSee(self::MARKER_BUSCADOR_DESKTOP, false);
        $response->assertDontSee(self::MARKER_IDIOMA, false);
        $response->assertDontSee(self::MARKER_FILA2_MOBILE, false);
    }

    protected function assertNavbarReducido($response): void
    {
        $response->assertOk();
        $response->assertSee(self::MARKER_CATEGORIAS, false);
        $response->assertSee(self::MARKER_BUSCADOR_DESKTOP, false);
        $response->assertSee(self::MARKER_IDIOMA, false);
        $response->assertSee(self::MARKER_FILA2_MOBILE, false);
    }

    public function test_carrito_vacio_muestra_el_navbar_completo(): void
    {
        $this->assertNavbarCompleto($this->get('/es/carrito'));
    }

    public function test_carrito_con_un_producto_reduce_el_navbar_a_logo_y_carrito(): void
    {
        $producto = $this->crearProducto();
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $this->assertNavbarReducido($this->get('/es/carrito'));
    }

    public function test_carrito_con_dos_o_mas_unidades_tambien_reduce_el_navbar(): void
    {
        $producto = $this->crearProducto();
        session(['cart' => [$producto->id => ['qty' => 3]]]);

        $this->assertNavbarReducido($this->get('/es/carrito'));
    }

    public function test_prefijo_de_idioma_en_ingles_no_rompe_la_deteccion_de_la_ruta(): void
    {
        $producto = $this->crearProducto();
        session(['cart' => [$producto->id => ['qty' => 1]]]);

        $this->assertNavbarReducido($this->get('/en/carrito'));
    }

    public function test_carrito_vacio_en_ingles_muestra_el_navbar_completo(): void
    {
        $this->assertNavbarCompleto($this->get('/en/carrito'));
    }

    public function test_otra_ruta_con_productos_en_el_carrito_muestra_el_navbar_completo(): void
    {
        $producto = $this->crearProducto();
        session(['cart' => [$producto->id => ['qty' => 5]]]);

        $this->assertNavbarCompleto($this->get('/es'));
    }
}
