<?php

namespace App\Livewire\Concerns;

/**
 * Clase reutilizable para disparar los toasts globales (ver
 * resources/views/components/toast-container.blade.php, incluido una sola vez
 * en layouts/app.blade.php) desde cualquier Livewire component -- basta con
 * `use Toasts;` y llamar a uno de los métodos de abajo, sin tener que armar el
 * dispatch() a mano ni acordarse del nombre del evento ("toast") o de los
 * nombres de los parámetros.
 *
 * Ejemplo:
 *   class MisPedidos extends Component
 *   {
 *       use Toasts;
 *
 *       public function volverAComprar()
 *       {
 *           ...
 *           $this->toastSuccess('Productos agregados', 'Ya los tienes en tu carrito.');
 *       }
 *   }
 *
 * $actionLabel/$actionEvent (opcionales, juntos): agregan un botón de acción
 * al toast -- al hacer clic, el CONTENEDOR global dispara $actionEvent como
 * evento de navegador (window.dispatchEvent), así que el propio componente que
 * originó el toast (u otro cualquiera) solo necesita un #[On($actionEvent)]
 * para reaccionar. El contenedor no conoce -- ni le hace falta conocer -- a
 * qué componente Livewire pertenece ese wire:click; el evento de navegador es
 * el único acoplamiento entre ambos, mismo patrón que ya usa el resto del
 * proyecto para comunicación entre componentes (ej. 'checkout-stage-changed',
 * 'order-placed').
 */
trait Toasts
{
    /**
     * Dispara el toast global. $variant: 'neutral' | 'neutral-blue' | 'success'
     * | 'warning' | 'error' (ver los 5 estados en toast-container.blade.php).
     * $duration en milisegundos; 0 desactiva el auto-cierre (el toast se queda
     * hasta que el cliente lo cierre a mano con la X).
     *
     * $placement: null (default) = flota arriba del viewport, en el stack
     * global (ver toast-container.blade.php). 'inline' = el contenedor global
     * lo IGNORA (no lo apila arriba) -- en su lugar, algún punto puntual de la
     * propia vista que originó el toast debe tener su propio listener anclado
     * en el documento (ver el bloque "sobre el botón Finalizar pedido" en
     * checkout.blade.php, dedupeKey 'stock-issue') que lo muestra ahí mismo,
     * reusando <x-toast-card /> para el mismo look. Sirve para avisos ligados
     * a una acción puntual de la pantalla (ej. el botón que van a habilitar/
     * bloquear) en vez de un aviso general de la página entera.
     */
    protected function toast(
        string $variant,
        string $title,
        ?string $description = null,
        ?string $actionLabel = null,
        ?string $actionEvent = null,
        int $duration = 5000,
        bool $dismissible = true,
        ?string $dedupeKey = null,
        ?string $placement = null,
    ): void {
        $this->dispatch('toast',
            variant: $variant,
            title: $title,
            description: $description,
            actionLabel: $actionLabel,
            actionEvent: $actionEvent,
            duration: $duration,
            dismissible: $dismissible,
            dedupeKey: $dedupeKey,
            placement: $placement,
        );
    }

    /**
     * Cierra (si existe) el toast que se haya disparado con ese mismo
     * $dedupeKey -- para toasts persistentes (duration: 0) que dependen de una
     * condición del servidor: cuando esa condición deja de existir, el propio
     * componente es quien sabe que ya no corresponde seguir mostrándolo (ver
     * Checkout::revalidarStock(), dedupeKey 'stock-issue'). No hace nada si
     * ese toast ya no está visible (dismiss idempotente).
     */
    protected function dismissToast(string $dedupeKey): void
    {
        $this->dispatch('dismiss-toast', dedupeKey: $dedupeKey);
    }

    protected function toastNeutral(string $title, ?string $description = null, ?string $actionLabel = null, ?string $actionEvent = null): void
    {
        $this->toast('neutral', $title, $description, $actionLabel, $actionEvent);
    }

    protected function toastNeutralBlue(string $title, ?string $description = null, ?string $actionLabel = null, ?string $actionEvent = null): void
    {
        $this->toast('neutral-blue', $title, $description, $actionLabel, $actionEvent);
    }

    protected function toastSuccess(string $title, ?string $description = null, ?string $actionLabel = null, ?string $actionEvent = null): void
    {
        $this->toast('success', $title, $description, $actionLabel, $actionEvent);
    }

    /** Advertencia de stock u otro aviso no bloqueante -- mismo tono ámbar que .cart-stock-alert--warning (/carrito, Step 3 del checkout). */
    protected function toastWarning(string $title, ?string $description = null, ?string $actionLabel = null, ?string $actionEvent = null): void
    {
        $this->toast('warning', $title, $description, $actionLabel, $actionEvent);
    }

    protected function toastError(string $title, ?string $description = null, ?string $actionLabel = null, ?string $actionEvent = null): void
    {
        $this->toast('error', $title, $description, $actionLabel, $actionEvent);
    }
}
