{{-- Reusado en el drawer y en /carrito -- ambos exponen clearCart() con la
     misma firma (ver CartDrawer::clearCart() / CartComponent::clearCart()). --}}
<button type="button" wire:click="clearCart" wire:loading.attr="disabled" wire:target="clearCart" class="cart-clear-btn">
    {{ __('carrito.clear_cart') }}
</button>
