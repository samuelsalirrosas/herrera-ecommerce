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

    public function mount(): void
    {
        $this->selectedOrderId = Auth::user()->orders()->latest()->value('id');
    }

    public function setFilter(string $status): void
    {
        $this->statusFilter = $status;

        // Si el pedido seleccionado no pertenece al filtro nuevo, seleccionamos el
        // primero de la lista filtrada para no dejar el panel de detalle mostrando
        // un pedido que ya no aparece en el listado de la izquierda.
        $pedidosFiltrados = $this->pedidosFiltrados();
        if (! $pedidosFiltrados->contains('id', $this->selectedOrderId)) {
            $this->selectedOrderId = $pedidosFiltrados->first()?->id;
        }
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

    private function pedidosFiltrados()
    {
        $query = Auth::user()->orders()->latest();

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        return $query->get();
    }

    public function render()
    {
        $orders = $this->pedidosFiltrados();

        $selectedOrder = $this->selectedOrderId
            ? Auth::user()->orders()->with('items.product')->find($this->selectedOrderId)
            : null;

        return view('livewire.mis-pedidos', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
        ]);
    }
}
