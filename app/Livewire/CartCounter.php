<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;

class CartCounter extends Component
{
    // Cuántos dispatchId recientes recordar en sesión para el guard de abajo.
    // Alcanza de sobra: solo hace falta cubrir la ventana de un mismo tick de
    // request (ver nota en add()), no un historial real.
    const DISPATCH_ID_HISTORY = 20;

    // 1. ESCUCHA CUANDO SE AGREGA POR PRIMERA VEZ
    //
    // <livewire:cart-counter /> está montado 2 veces en el layout (topbar mobile
    // y desktop -- ver app.blade.php), ambas visibles/ocultas solo por CSS, así
    // que las dos reciben este evento. Livewire agrupa las llamadas disparadas en
    // el mismo tick en un solo request HTTP, y dentro de ese request ambas
    // instancias comparten la misma sesión ya cargada en memoria: la primera deja
    // qty=1 y la segunda, al leer esa sesión ya mutada, sumaba otra vez -> qty=2
    // por un solo clic. $dispatchId (un valor único por clic, no por instancia)
    // hace que solo la primera invocación de cada clic aplique el cambio.
    #[On('addToCart')]
    public function add($productId, $qty, $dispatchId = null)
    {
        if ($dispatchId) {
            $processed = session()->get('cart_add_dispatch_ids', []);

            if (in_array($dispatchId, $processed, true)) {
                return;
            }

            $processed[] = $dispatchId;
            session()->put('cart_add_dispatch_ids', array_slice($processed, -self::DISPATCH_ID_HISTORY));
        }

        $cart = session()->get('cart', []);
        if (isset($cart[$productId])) {
            $cart[$productId]['qty'] += $qty;
        } else {
            $cart[$productId] = ['id' => $productId, 'qty' => $qty];
        }
        session()->put('cart', $cart);
        $this->dispatchNavCartCount($cart);
    }

    // 2. ESCUCHA CUANDO CAMBIAS LA CANTIDAD CON + O -
    #[On('updateCartQuantity')]
    public function updateQuantity($productId, $qty)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$productId])) {
            $cart[$productId]['qty'] = $qty; // Sobrescribe con la cantidad actual de Alpine
            session()->put('cart', $cart);
            $this->dispatchNavCartCount($cart);
        }
    }

    // 3. ESCUCHA CUANDO LA CANTIDAD LLEGA A CERO
    #[On('removeFromCart')]
    public function remove($productId)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$productId])) {
            unset($cart[$productId]);
            session()->put('cart', $cart);
            $this->dispatchNavCartCount($cart);
        }
    }

    // 4. ESCUCHA CUANDO OTRO COMPONENTE YA MODIFICÓ session('cart') DIRECTAMENTE
    // (ej. MisPedidos::volverAComprar(), que mergea varios ítems en una sola
    // escritura para evitar una carrera de sesión) -- relee la sesión y reenvía
    // el conteo actualizado al navbar (ver dispatchNavCartCount), nunca suma qty
    // él mismo, para no duplicar lo que el otro componente ya sumó. El resto del
    // re-render (badge/pulso del ícono) sale solo: Livewire re-renderiza el
    // componente después de recibir el evento, y render() vuelve a leer
    // session('cart') fresca.
    #[On('cart-updated')]
    public function refresh(): void
    {
        $this->dispatchNavCartCount(session()->get('cart', []));
    }

    // Avisa al navbar (app.blade.php, navCartCount en el x-data del <body>) el total
    // vigente de unidades, para que pueda ocultar/mostrar sus opciones en /carrito
    // sin recargar la página cuando la cantidad cambia con los botones +/- de la
    // propia página del carrito (CartComponent) -- ese cambio es una llamada
    // Livewire normal, no una navegación, así que el @php de app.blade.php (que
    // solo corre en el render inicial del layout) nunca se volvería a evaluar solo.
    private function dispatchNavCartCount(array $cart): void
    {
        $this->dispatch('nav-cart-count-updated', count: array_sum(array_column($cart, 'qty')));
    }

    public function render()
    {
        $cart = session()->get('cart', []);

        // SUMA TOTAL DE UNIDADES (2 de Café + 1 de Cacao = 3)
        $count = array_sum(array_column($cart, 'qty'));

        return view('livewire.cart-counter', [
            'count' => $count
        ]);
    }

}
