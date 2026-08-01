{{-- Fila de badges de una sola línea: nunca hace wrap. Si el 2do badge no entra
     completo en el ancho disponible, se oculta por completo (display:none) en vez
     de recortarse a la mitad o desbordar la card. Reutilizable para los grupos
     Principales (sobre la imagen) y Secundarios (debajo del precio), en la card
     de /tienda y en el detalle de producto -- misma lógica en los 4 lugares. --}}
@props(['class' => ''])

<div
    {{ $attributes->merge(['class' => 'badge-row ' . $class]) }}
    x-data="{
        fit() {
            const items = Array.from(this.$el.children);
            if (items.length < 2) return;
            items[1].style.removeProperty('display');
            requestAnimationFrame(() => {
                if (this.$el.scrollWidth > this.$el.clientWidth + 1) {
                    items[1].style.display = 'none';
                }
            });
        }
    }"
    x-init="fit(); new ResizeObserver(() => fit()).observe($el)"
>
    {{ $slot }}
</div>
