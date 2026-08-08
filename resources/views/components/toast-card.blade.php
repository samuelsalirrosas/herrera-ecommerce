{{-- Card de UN toast (solo el markup interno, sin el contenedor que lo posiciona
     en la pantalla) -- compartido entre el stack flotante global
     (toast-container.blade.php, dentro de su x-for) y cualquier lugar puntual
     que necesite mostrar un solo toast ANCLADO en su propio flujo del
     documento (ver checkout.blade.php, Alerta Estática de stock sobre
     "Finalizar pedido", toasts con placement: 'inline' -- ver
     App\Livewire\Concerns\Toasts). Ambos contextos exponen una variable Alpine
     llamada igual, "toast", en su propio x-data -- este markup no necesita
     saber en cuál de los dos está, ni le hace falta un @props: no recibe nada
     de Blade, todo el binding es Alpine en tiempo de cliente. --}}
<div class="toast-card" :class="`toast-card--${toast.variant}`"
    x-transition:enter="toast-card-enter"
    x-transition:enter-start="toast-card-enter-start"
    x-transition:enter-end="toast-card-enter-end"
    x-transition:leave="toast-card-leave"
    x-transition:leave-start="toast-card-leave-start"
    x-transition:leave-end="toast-card-leave-end"
    role="status">
    <span class="toast-icon-chip" :class="`toast-icon-chip--${toast.variant}`">
        <i class="fas" :class="toast.icon" aria-hidden="true"></i>
    </span>

    <span class="toast-body">
        <span class="toast-title" x-text="toast.title"></span>
        <span class="toast-description" x-show="toast.description" x-text="toast.description"></span>
    </span>

    <button type="button" class="toast-action" :class="`toast-action--${toast.variant}`"
        x-show="toast.actionLabel" x-cloak
        x-text="toast.actionLabel"
        @click="ejecutarAccion(toast)"></button>

    <button type="button" class="toast-close" aria-label="Cerrar notificación"
        x-show="toast.dismissible" x-cloak
        @click="quitar(toast.id)">
        <x-icon-close />
    </button>
</div>
