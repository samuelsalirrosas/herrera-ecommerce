@props(['cartId', 'qty', 'disableIncrease' => false])

@php
    // Mismos 3 estados/click-targets en drawer y /carrito -- ambos componentes
    // (CartDrawer y CartComponent) exponen updateQuantity($cartId, $action) y
    // removeItem($cartId) con la misma firma, así que este partial puede
    // asumirlos sin necesitar props extra por caller.
    $isLastUnit = $qty <= 1;
    $decreaseClick = $isLastUnit
        ? "removeItem('{$cartId}')"
        : "updateQuantity('{$cartId}', 'decrease')";
    // "clearCart" incluido en el target -- estos botones también deben
    // bloquearse mientras se vacía el carrito completo (ver cart-drawer.blade.php).
    $targets = "updateQuantity('{$cartId}', 'decrease'), updateQuantity('{$cartId}', 'increase'), removeItem('{$cartId}'), clearCart";
@endphp

{{-- Mismo lenguaje visual que el botón circular de /tienda (product-add-circle):
     tacho en vez de "-" cuando qty=1, spinner de carga, +. Ver .cart-qty-pill en
     public/css/style.css -- comparte la animación @keyframes con el círculo,
     pero sin flotar sobre foto (sin blur/box-shadow).

     Ítems 'out' en /carrito (ver CartComponent::$stockIssues) ni siquiera llaman
     a este componente -- cart-component.blade.php no lo renderiza para esos, así
     que no hace falta un modo "oculto pero presente" acá (existió una versión
     así, :reserveHidden, para reservar el ancho del selector y no correr el
     precio/tacho de eliminar -- ver ese mismo archivo para el reemplazo: ahora
     .cart-item-info absorbe ese espacio en vez de dejarlo reservado y vacío). --}}
<div class="cart-qty-pill" wire:key="qty-pill-{{ $cartId }}">
    <button type="button" class="cart-qty-pill-btn"
        wire:click="{{ $decreaseClick }}"
        wire:loading.attr="disabled" wire:target="{{ $targets }}"
        title="{{ $isLastUnit ? __('carrito.remove_item') : __('carrito.decrease_qty') }}">
        @if($isLastUnit)
            <x-icon-trash />
        @else
            <span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">remove</span>
        @endif
    </button>

    <span class="cart-qty-pill-value" wire:loading.remove wire:target="{{ $targets }}">{{ $qty }}</span>
    {{-- .flex es obligatorio acá: sin modificador de layout, wire:loading fuerza
         display:inline-block por defecto (ver toggleBooleanStateDirective en el
         bundle de Livewire), pisando el display:flex del CSS -- eso "desblockifica"
         el ::after del spinner (un pseudo-elemento solo se blockifica cuando su
         padre es de verdad flex) y el pill se veía colapsado a una línea delgada
         durante el loading. --}}
    <span class="cart-qty-pill-spinner" wire:loading.flex wire:target="{{ $targets }}"></span>

    {{-- $disableIncrease: stock parcial (ver CartComponent::$stockIssues -- loadCart()
         ya bajó $qty al máximo real disponible) -- no tiene sentido pedir más de lo
         que existe. disabled nativo (no solo wire:loading) para que el cursor
         "not-allowed" de .cart-qty-pill-btn--maxed:disabled aplique incluso fuera de
         un request en vuelo; updateQuantity() en el servidor repite este mismo tope
         por si igual llega el wire:click (DevTools, estado desfasado). --}}
    <button type="button" class="cart-qty-pill-btn {{ $disableIncrease ? 'cart-qty-pill-btn--maxed' : '' }}"
        wire:click="updateQuantity('{{ $cartId }}', 'increase')"
        wire:loading.attr="disabled" wire:target="{{ $targets }}"
        @disabled($disableIncrease)
        title="{{ $disableIncrease ? __('carrito.max_qty_reached') : __('carrito.increase_qty') }}">
        <span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">add</span>
    </button>
</div>
