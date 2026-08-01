<li x-data="{ bouncing: false }" 
    @cart-updated.window="bouncing = true; setTimeout(() => bouncing = false, 400)">
    
    {{-- En /carrito (steps 1-4, misma ruta cart.index -- ver CartComponent::$step)
         el ícono NO abre el drawer: se deja como link normal a cart.index, que
         hace un full reload y por lo tanto vuelve siempre al step 1 (CartComponent
         no restaura $step en mount(), su default es 1). Fuera de /carrito sigue
         abriendo el drawer como antes. --}}
    <a class="nav-link cart-nav-link position-relative d-inline-block" href="{{ route('cart.index') }}"
        @if(!request()->routeIs('cart.index')) @click.prevent="window.dispatchEvent(new CustomEvent('open-cart-drawer'))" @endif>
        <span class="cart-icon-wrap {{ $count > 0 ? 'cart-icon-wrap--pulse' : '' }}">
            <img src="{{ asset('images/cart.svg') }}"
                 :class="bouncing ? 'animating-cart' : ''"
                 style="display: inline-block;">
        </span>

        @if($count > 0)
            <span class="position-absolute badge rounded-pill cart-badge"
                  style="top: 0px; right: -5px; padding: 0.35em 0.5em;">
                {{ $count }}
            </span>
        @endif
    </a>
</li>