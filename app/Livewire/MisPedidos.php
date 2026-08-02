<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MisPedidos extends Component
{
    public string $statusFilter = 'all';
    public ?int $selectedOrderId = null;
    public string $mobileView = 'list';
    public int $visibleCount = 3;

    public function mount(): void
    {
        $this->selectedOrderId = Auth::user()->orders()->latest()->value('id');
    }

    public function setFilter(string $status): void
    {
        $this->statusFilter = $status;
        $this->visibleCount = 3;

        // Si el pedido seleccionado no pertenece al filtro nuevo, seleccionamos el
        // primero de la lista filtrada para no dejar el panel de detalle mostrando
        // un pedido que ya no aparece en el listado de la izquierda.
        $pedidosFiltrados = $this->pedidosFiltrados();
        if (! $pedidosFiltrados->contains('id', $this->selectedOrderId)) {
            $this->selectedOrderId = $pedidosFiltrados->first()?->id;
        }
    }

    public function mostrarMasPedidos(): void
    {
        $this->visibleCount += 3;
    }

    public function selectOrder(int $orderId): void
    {
        $this->selectedOrderId = $orderId;
        $this->mobileView = 'detail';
    }

    public function volverALista(): void
    {
        $this->mobileView = 'list';
    }

    /**
     * Reagrega al carrito los productos de un pedido ya realizado y abre el
     * drawer. El merge se hace ACÁ, en una sola lectura+escritura de sesión,
     * en vez de disparar un evento "addToCart" por ítem hacia CartCounter: al
     * ser N ítems, esos N addToCart terminan como N requests separados hacia
     * CartCounter, y si el navegador los dispara en paralelo (no hay garantía
     * de que Livewire los serialice), cada uno lee la sesión, la modifica y la
     * guarda por su cuenta -- una carrera clásica de sesión donde el último en
     * escribir pisa lo que el anterior acababa de agregar, perdiendo items del
     * carrito que ya tenías. Haciendo el merge de los N ítems en un solo
     * read-modify-write no hay carrera posible.
     * "cart-updated" (ya lo escuchan CartCounter/CartDrawer, ver sus métodos
     * refresh()/refreshCart()) solo les pide releer la sesión -- no le pide a
     * CartCounter que vuelva a sumar qty, así no se duplica lo que ya sumamos
     * acá.
     * El carrito nunca guarda precio/nombre en sesión (solo id + qty), así
     * que el precio se resuelve en vivo contra el Product actual -- si cambió
     * desde que se hizo el pedido, puede no coincidir con lo que se pagó.
     */
    public function volverAComprar(): void
    {
        $order = Auth::user()->orders()->with('items')->find($this->selectedOrderId);

        if (! $order) {
            return;
        }

        $cart = session()->get('cart', []);

        foreach ($order->items as $item) {
            $cartKey = $item->variant_name
                ? $item->product_id . '-' . str_replace(' ', '', $item->variant_name)
                : (string) $item->product_id;

            if (isset($cart[$cartKey])) {
                $cart[$cartKey]['qty'] += $item->quantity;
            } else {
                $cart[$cartKey] = ['id' => $cartKey, 'qty' => $item->quantity];
            }
        }

        session()->put('cart', $cart);

        $this->dispatch('cart-updated');
        $this->dispatch('open-cart-drawer');
        $this->dispatch('mostrar-toast', mensaje: 'Productos agregados a tu carrito');
    }

    private function pedidosFiltrados()
    {
        // Eager-load del primer producto para la miniatura del listado -- sin
        // esto, cada tarjeta dispararía su propia consulta (N+1) al pedir
        // $order->items->first()->product en la vista.
        $query = Auth::user()->orders()->with('items.product')->latest();

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        return $query->get();
    }

    public function render()
    {
        $pedidosFiltrados = $this->pedidosFiltrados();
        $orders = $pedidosFiltrados->take($this->visibleCount);
        $hayMasPedidos = $pedidosFiltrados->count() > $this->visibleCount;

        $selectedOrder = $this->selectedOrderId
            ? Auth::user()->orders()->with('items.product')->find($this->selectedOrderId)
            : null;

        return view('livewire.mis-pedidos', [
            'orders' => $orders,
            'hayMasPedidos' => $hayMasPedidos,
            'selectedOrder' => $selectedOrder,
        ]);
    }
}
