<?php

namespace App\Observers;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Services\Inventory\StockService;
use Filament\Notifications\Notification;

/**
 * Mantiene el stock sincronizado con el ciclo de vida del pedido, más allá
 * del descuento inicial que hace Checkout::guardarPedido() al crearlo (ver
 * StockService::sellForOrder(), llamado ahí). Registrado en
 * AppServiceProvider::boot() vía Order::observe(self::class).
 */
class OrderObserver
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * Cancelar repone el stock. Reactivar (sacar un pedido de "cancelled")
     * intenta volver a descontarlo -- si ya no alcanza, el pedido vuelve a
     * quedar "cancelled" (no se puede reactivar sin stock) y se avisa al
     * admin con una notificación, en vez de dejar el pedido en un estado
     * activo con inventario ya comprometido por otra venta.
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $anterior = $order->getOriginal('status');
        $actual = $order->status;

        if ($actual === 'cancelled' && $anterior !== 'cancelled') {
            $this->stock->restoreForCancelledOrder($order);

            return;
        }

        if ($anterior === 'cancelled' && $actual !== 'cancelled') {
            try {
                $this->stock->sellForOrder($order);
            } catch (InsufficientStockException $e) {
                $order->forceFill(['status' => 'cancelled'])->saveQuietly();

                Notification::make()
                    ->danger()
                    ->title('No se pudo reactivar el pedido')
                    ->body($e->getMessage())
                    ->send();
            }
        }
    }

    /**
     * Cierra el hueco de borrar (soft delete) un pedido "pending"/"processing"
     * desde el DeleteBulkAction de OrderResource sin devolver su stock -- si
     * ya estaba cancelado, restoreForCancelledOrder() ya se corrió en
     * updated() y no hay que repetirlo.
     */
    public function deleting(Order $order): void
    {
        if ($order->status !== 'cancelled') {
            $this->stock->restoreForCancelledOrder($order);
        }
    }
}
