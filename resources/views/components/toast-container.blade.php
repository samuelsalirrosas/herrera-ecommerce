{{-- Componente global de toasts -- se incluye UNA sola vez en layouts/app.blade.php
     (fuera de cualquier Livewire component puntual, así sobrevive a los morphs de
     cualquiera de ellos) y queda escuchando el evento de navegador "toast" para
     siempre. Cualquier componente Livewire lo dispara con una sola línea usando el
     trait App\Livewire\Concerns\Toasts (ver esa clase):

         $this->toastSuccess('Cambios guardados', 'Tu pedido fue actualizado.');
         $this->toast('warning', 'Stock limitado', 'Solo quedan 2 unidades.', actionLabel: 'Ver carrito', actionEvent: 'ir-a-carrito');

     Reemplaza al patrón ad-hoc que tenía mis-pedidos.blade.php (su propio x-data +
     window.addEventListener('mostrar-toast', ...) local, con un solo tono verde
     sólido) -- ese componente puede migrar a este más adelante, no se tocó acá para
     no arriesgar ese flujo ya andando.

     Convención de TODOS los toasts del proyecto (ver memoria): centrados
     horizontalmente arriba del viewport, entrando con un slide-down suave, SIN
     box-shadow -- ver .toast-card en style.css. --}}
<div class="toast-stack" x-data="{
        toasts: [],
        siguienteId: 1,
        iconos: {
            neutral: 'fa-circle-info',
            'neutral-blue': 'fa-bell',
            success: 'fa-check-double',
            warning: 'fa-triangle-exclamation',
            error: 'fa-ban',
        },
        agregar(detalle) {
            // placement: 'inline' -- este toast no va en el stack flotante:
            // algún punto puntual de la propia vista (ver checkout.blade.php,
            // dedupeKey 'stock-issue') ya lo escucha por su cuenta y lo pinta
            // anclado ahí mismo, reusando el mismo componente toast-card. Sin
            // este filtro se vería DOS veces -- acá arriba flotando Y anclado abajo.
            if (detalle.placement === 'inline') {
                return;
            }

            // dedupeKey (opcional, ver Checkout::revalidarStock() -> dedupeKey
            // 'stock-issue'): si ya hay un toast visible con la misma clave, se
            // actualiza en el lugar (nuevo texto/acción) en vez de apilar uno
            // encima del otro -- pasa cuando algo dispara el mismo aviso más
            // de una vez mientras el problema que lo originó sigue sin
            // resolver (ej. el cliente intenta 'Finalizar pedido' de nuevo).
            if (detalle.dedupeKey) {
                const existente = this.toasts.find((t) => t.dedupeKey === detalle.dedupeKey);
                if (existente) {
                    existente.title = detalle.title || '';
                    existente.description = detalle.description || null;
                    existente.actionLabel = detalle.actionLabel || null;
                    existente.actionEvent = detalle.actionEvent || null;
                    return;
                }
            }

            const id = this.siguienteId++;
            const duracion = detalle.duration ?? 5000;

            this.toasts.push({
                id,
                dedupeKey: detalle.dedupeKey || null,
                // dismissible: false quita la X -- para toasts persistentes
                // (duration: 0) atados a una condición real del servidor que
                // el cliente no debe poder ocultar mientras siga sin resolver
                // (ver Checkout::revalidarStock()).
                dismissible: detalle.dismissible ?? true,
                variant: detalle.variant || 'neutral',
                icon: this.iconos[detalle.variant] || this.iconos.neutral,
                title: detalle.title || '',
                description: detalle.description || null,
                actionLabel: detalle.actionLabel || null,
                actionEvent: detalle.actionEvent || null,
            });

            if (duracion > 0) {
                setTimeout(() => this.quitar(id), duracion);
            }
        },
        quitar(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        },
        quitarPorClave(dedupeKey) {
            this.toasts = this.toasts.filter((t) => t.dedupeKey !== dedupeKey);
        },
        ejecutarAccion(toast) {
            if (toast.actionEvent) {
                window.dispatchEvent(new CustomEvent(toast.actionEvent));
            }
            this.quitar(toast.id);
        }
    }"
    x-on:toast.window="agregar($event.detail)"
    x-on:dismiss-toast.window="quitarPorClave($event.detail.dedupeKey)">
    <template x-for="toast in toasts" :key="toast.id">
        <x-toast-card />
    </template>
</div>
