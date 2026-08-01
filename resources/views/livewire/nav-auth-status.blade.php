{{-- .nav-hide-on-cart: oculta el avatar en /carrito con el carrito no vacío, igual
     criterio que el resto del navbar (ver app.blade.php). $hideNavOptions/$onCartRoute
     llegan como propiedades del componente (no como atributos HTML sueltos en la
     etiqueta <livewire:nav-auth-status>, que Livewire no mezcla con este <li>). --}}
@if(auth()->check() && auth()->user()->hasCompletedOnboarding())
<li class="nav-item dropdown {{ $hideNavOptions ? 'nav-hide-on-cart' : '' }}"
    :class="{ 'nav-hide-on-cart': {{ $onCartRoute ? 'true' : 'false' }} && navCartCount >= 1 }">
    <a href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="text-decoration: none; display: inline-block;" x-data="{ avatarError: false }">
        @if(auth()->user()->avatar)
        <img src="{{ auth()->user()->avatar }}" alt="{{ auth()->user()->name }}" class="rounded-circle" style="width: 38px; height: 38px; object-fit: cover; border: 2px solid rgba(255,255,255,.2);" x-show="! avatarError" x-on:error="avatarError = true" x-init="if ($el.complete && $el.naturalWidth === 0) avatarError = true">
        <span x-show="avatarError" x-cloak class="rounded-circle avatar-fallback-circle" style="width: 38px; height: 38px; background-color: var(--color-primary); color: var(--color-text-on-accent); font-weight: 600; font-size: .95rem;">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </span>
        @else
        <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background-color: var(--color-primary); color: var(--color-text-on-accent); font-weight: 600; font-size: .95rem;">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </span>
        @endif
    </a>
    <ul class="dropdown-menu dropdown-menu-end locale-dropdown-menu" aria-labelledby="userDropdown">
        <li><a class="dropdown-item locale-dropdown-item" href="{{ route('profile.show') }}">{{ __('nav.my_profile') }}</a></li>
        <li><a class="dropdown-item locale-dropdown-item" href="{{ route('orders.index') }}">{{ __('nav.my_orders') }}</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="dropdown-item locale-dropdown-item">{{ __('nav.logout') }}</button>
            </form>
        </li>
    </ul>
</li>
@else
{{-- Invitado, o autenticado con onboarding pendiente: mismo estado visual que un invitado --}}
<li class="nav-item {{ $hideNavOptions ? 'nav-hide-on-cart' : '' }}"
    :class="{ 'nav-hide-on-cart': {{ $onCartRoute ? 'true' : 'false' }} && navCartCount >= 1 }">
    <a href="#" @click.prevent="window.dispatchEvent(new CustomEvent('open-login-modal'))" class="btn rounded-pill btn-nav-category login-nav-link" style="text-decoration: none;">
        {{ __('nav.login') }}
    </a>
</li>
@endif
