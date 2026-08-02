{{-- Reusado en el drawer y en /carrito -- ambos exponen clearCart() con la
     misma firma (ver CartDrawer::clearCart() / CartComponent::clearCart()).
     Confirmación en línea (clic 1: "¿Estás seguro?" / clic 2: dispara
     clearCart) en vez de vaciar de una -- vaciar el carrito completo no tiene
     deshacer, así que un clic accidental antes se perdía todo sin aviso.
     @click.outside vuelve al botón normal si el usuario no confirma. --}}
<div x-data="{ confirming: false }" @click.outside="confirming = false" class="d-inline-block">
    <button type="button" x-show="!confirming" @click="confirming = true" class="cart-clear-btn">
        {{ __('carrito.clear_cart') }}
    </button>

    <span x-show="confirming" x-cloak class="cart-clear-confirm">
        <span class="cart-clear-confirm-text" wire:loading.remove wire:target="clearCart">{{ __('carrito.clear_cart_confirm') }}</span>
        <button type="button" wire:click="clearCart" wire:loading.attr="disabled" wire:target="clearCart" class="cart-clear-confirm-yes">
            <span wire:loading.remove wire:target="clearCart">{{ __('carrito.clear_cart_confirm_yes') }}</span>
            <span wire:loading.flex wire:target="clearCart" class="align-items-center gap-1">
                <span class="cart-clear-confirm-spinner"></span> {{ __('carrito.clear_cart_loading') }}
            </span>
        </button>
    </span>
</div>
