{{-- Bottom Navigation Bar: barra flotante tipo píldora, EXCLUSIVA de mobile (d-md-none
     de Bootstrap, mismo mecanismo que .mobile-drawer-nav/.mobile-topbar-row2 en
     app.blade.php -- oculta a partir del breakpoint md hacia arriba).

     Íconos: Material Symbols ROUNDED (Google Fonts,
     https://fonts.google.com/icons?icon.style=Rounded&icon.set=Material+Symbols),
     cargado en layouts/app.blade.php -- reemplaza a los SVG propios hechos a mano
     que este componente usaba antes (icon-home.blade.php y sus hermanos -solid,
     ya eliminados). Motivo del cambio: con SVG a mano, mantener el outline y el
     solid como el MISMO ícono (mismas coordenadas) era un problema real ya
     encontrado en este componente -- con una fuente de íconos real, outline y
     solid son literalmente el mismo glifo, la única diferencia es el eje
     variable "FILL" (0 = trazo, 1 = relleno) vía font-variation-settings, sin
     riesgo de que se desalineen entre sí. Ver ".mobile-bottom-nav-icon"/
     ".is-active" en style.css para el toggle de FILL -- acá el Blade ya no
     necesita ninguna rama @if/@else por ícono, un solo <span> por ítem alcanza.

     Modelo visual: solo el ítem activo muestra fondo + label (píldora en el verde
     claro/tenue de marca, no el Stormy Teal sólido, sobre una barra blanca); los
     demás son solo ícono, sin texto -- ver .mobile-bottom-nav-item/.is-active en
     style.css.

     OJO -- clases Tailwind (fixed/bottom-0/md:hidden/text-[10px]/etc.) NO tendrían
     ningún efecto acá: el sitio público no carga el build de Vite/Tailwind (ningún
     @vite en resources/views, ver nota en resources/css/app.css) -- solo Bootstrap
     (bootstrap.min.css, cargado en app.blade.php) + los tokens propios de
     public/css/style.css (ver bloque ":root" al inicio de ese archivo). Layout y
     colores acá van con esas dos herramientas, no con utilidades Tailwind (ver
     CLAUDE.md, sección de convenciones de CSS). Los colores tampoco salen de la
     paleta única del sitio (3 colores + neutros, ver comentario en el ":root" de
     style.css) -- nada de negro/gris "de más" fuera de esa paleta.

     Rutas: "orders.index" y "profile.show" exigen auth (ver routes/web.php) -- un
     visitante sin sesión que toque Pedidos/Perfil no rompe nada, el middleware
     "auth" ya redirige de vuelta con "?auth=login" para que el AuthModal se abra
     solo (ver redirectGuestsTo en bootstrap/app.php), sin necesitar lógica extra acá. --}}
@php
    // routeIs() evaluado una sola vez por ítem (no repetido entre class/aria-current
    // más abajo). "tienda*"/"product.show" comparten el mismo ítem porque el detalle
    // de producto se llega navegando DESDE la tienda -- mismo criterio que
    // .mobile-drawer-nav más arriba en este layout.
    $isHome = request()->routeIs('home');
    $isTienda = request()->routeIs('tienda*') || request()->routeIs('product.show');
    $isOrders = request()->routeIs('orders.index');
    $isProfile = request()->routeIs('profile.show');
@endphp
<nav class="mobile-bottom-nav d-md-none" aria-label="{{ __('nav.menu') }}">
    <a href="{{ route('home') }}" class="mobile-bottom-nav-item {{ $isHome ? 'is-active' : '' }}" @if($isHome) aria-current="page" @endif>
        <span class="material-symbols-rounded mobile-bottom-nav-icon" aria-hidden="true">home</span>
        <span class="mobile-bottom-nav-label">{{ __('nav.home') }}</span>
    </a>

    <a href="{{ route('tienda') }}" class="mobile-bottom-nav-item {{ $isTienda ? 'is-active' : '' }}" @if($isTienda) aria-current="page" @endif>
        <span class="material-symbols-rounded mobile-bottom-nav-icon" aria-hidden="true">storefront</span>
        <span class="mobile-bottom-nav-label">{{ __('nav.tienda') }}</span>
    </a>

    <a href="{{ route('orders.index') }}" class="mobile-bottom-nav-item {{ $isOrders ? 'is-active' : '' }}" @if($isOrders) aria-current="page" @endif>
        <span class="material-symbols-rounded mobile-bottom-nav-icon" aria-hidden="true">receipt_long</span>
        <span class="mobile-bottom-nav-label">{{ __('nav.bottom_nav_orders') }}</span>
    </a>

    <a href="{{ route('profile.show') }}" class="mobile-bottom-nav-item {{ $isProfile ? 'is-active' : '' }}" @if($isProfile) aria-current="page" @endif>
        <span class="material-symbols-rounded mobile-bottom-nav-icon" aria-hidden="true">person</span>
        <span class="mobile-bottom-nav-label">{{ __('nav.my_profile') }}</span>
    </a>
</nav>
