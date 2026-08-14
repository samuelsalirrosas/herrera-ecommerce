@props([
    // Colección/array de categorías a mostrar como pills -- cada ítem necesita
    // "id" y "name" (acepta modelos Eloquent u objetos/arrays planos: se lee
    // con data_get() para no asumir un tipo concreto).
    'categories',
    // Id de la categoría activa actualmente (null = ninguna, o "Todos" si
    // $allLabel está seteado más abajo).
    'active' => null,
    // Nombre del método Livewire que cada pill dispara por wire:click, recibe
    // el id de la categoría clickeada (o null para el pill "Todos"). El
    // componente NO asume qué componente Livewire lo escucha -- queda
    // desacoplado a propósito para poder reusarse en cualquier pantalla que
    // filtre por categoría, no solo /tienda.
    'method' => 'setCategoria',
    // Label del pill "Todos" al inicio de la fila -- si se deja null, ese
    // pill no se renderiza (el consumidor decide si lo necesita).
    'allLabel' => null,
])

{{-- Fila horizontal de categorías tipo "pill", con scroll por arrastre de
     mouse y corte visual deliberado del último pill contra el borde derecho
     (ver ".category-pill-row" en public/css/style.css) como pista de que hay
     más categorías para deslizar -- mismo principio que
     ".pd-variant-grid--carousel" (buy box) pero SIN scroll-snap acá a
     propósito: el snap "completaría" el último pill visible apenas se suelta
     el mouse, tapando justo la pista de corte que se busca.

     "pdDragScroll" es el Alpine.data global registrado una sola vez en
     variant-picker.blade.php (montado en el layout en toda página), reusado
     acá para no duplicar la misma lógica de arrastre una 3ra vez en el
     proyecto -- ver ese archivo para el detalle de dragStart/dragMove/dragEnd
     y por qué "moved" distingue un drag real de un simple click (evita que
     soltar después de arrastrar dispare el wire:click del pill por
     accidente). --}}
<div
    class="category-pill-row custom-scrollbar"
    x-data="pdDragScroll"
    x-on:mousedown="dragStart($event)"
    x-on:mousemove.window="dragMove($event)"
    x-on:mouseup.window="dragEnd()"
    x-on:mouseleave="dragEnd()"
    x-on:dragstart.prevent
    x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
    :class="{ 'is-dragging': dragging }"
>
    @if($allLabel)
    <button type="button" wire:click="{{ $method }}(null)" wire:loading.attr="disabled" wire:target="{{ $method }}"
        class="category-pill {{ !$active ? 'active' : '' }}">
        {{ $allLabel }}
    </button>
    @endif

    @foreach($categories as $category)
    @php $categoryId = data_get($category, 'id'); @endphp
    <button type="button" wire:key="pill-{{ $categoryId }}" wire:click="{{ $method }}({{ $categoryId }})" wire:loading.attr="disabled" wire:target="{{ $method }}"
        class="category-pill {{ (string) $active === (string) $categoryId ? 'active' : '' }}">
        {{ data_get($category, 'name') }}
    </button>
    @endforeach
</div>
