<?php

namespace Tests\Feature;

use App\Livewire\Concerns\Toasts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sanity check del componente global de toasts (ver
 * resources/views/components/toast-container.blade.php y
 * app/Livewire/Concerns/Toasts.php) -- confirma que compila y que queda
 * incluido en el layout público, sin probar la animación/JS en sí (eso se
 * verificó a mano, ver memoria del proyecto sobre la convención de toasts).
 * Una request HTTP real (no Livewire::test(), que renderiza el componente
 * aislado sin el layout) para que layouts/app.blade.php -- donde vive
 * <x-toast-container /> -- de verdad se incluya en la respuesta.
 */
class ToastComponentRendersTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_contenedor_de_toasts_se_incluye_en_una_pagina_publica(): void
    {
        $response = $this->get('/es/carrito');

        $response->assertOk();
        $response->assertSeeHtml('toast-stack');
        $response->assertSeeHtml('x-on:toast.window');
    }

    /** El trait Toasts (App\Livewire\Concerns\Toasts) dispara el evento "toast" con los parámetros que toast-container.blade.php espera. */
    public function test_el_trait_toasts_dispara_el_evento_con_los_parametros_correctos(): void
    {
        $componente = new class extends Component {
            use Toasts;

            public function guardar()
            {
                $this->toastSuccess('Cambios guardados', 'Tu pedido fue actualizado.', 'Ver pedido', 'ver-pedido');
            }

            public function render()
            {
                return '<div></div>';
            }
        };

        $test = Livewire::test($componente);
        $test->call('guardar');

        $test->assertDispatched('toast',
            variant: 'success',
            title: 'Cambios guardados',
            description: 'Tu pedido fue actualizado.',
            actionLabel: 'Ver pedido',
            actionEvent: 'ver-pedido',
            duration: 5000,
        );
    }
}
