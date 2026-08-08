<!doctype html>
<html lang="{{ app()->getLocale() }}" class="{{ request()->routeIs('home') ? 'skeleton-loading' : '' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="Herrera Tech SAC">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    <meta name="description" content="{{ __('nav.meta_description') }}" />
    <meta name="keywords" content="{{ __('nav.meta_keywords') }}" />

    @foreach(config('app.available_locales') as $availableLocale)
    <link rel="alternate" hreflang="{{ $availableLocale }}" href="{{ localized_url($availableLocale) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ localized_url(config('app.available_locales')[0]) }}">

    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    {{-- Banderas SVG reales para el selector de código de país (AuthModal) -- los emoji de
         bandera no se renderizan de forma confiable en Windows, ver country-code-picker.blade.php --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/flag-icons/7.2.3/css/flag-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/tiny-slider.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <title>{{ __('nav.meta_title') }}</title>
    @livewireStyles
    <style>
        @keyframes cartBounce {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.3) translateY(-4px);
            }

            100% {
                transform: scale(1) translateY(0);
            }
        }

        .animating-cart {
            animation: cartBounce 0.4s ease-in-out !important;
        }

        /* Pulso del ícono del carrito: mismo criterio que el nodo activo del
           tracker del Step 4 del checkout (order-tracker-pulse en
           checkout.blade.php) -- anillo que se expande y se desvanece, lento
           (3.2s) y sutil, para transmitir "en vivo" sin llamar la atención.
           Usa --color-primary-light (no --color-primary/Stormy Teal sólido)
           porque el navbar ya es Stormy Teal de fondo -- el mismo tono se
           perdería contra sí mismo; --color-primary-light es justamente la
           variante de la paleta pensada para eso (ver definición en
           style.css). El anillo (::after) solo se pinta con el modificador
           --pulse (cart-counter.blade.php lo agrega cuando $count > 0) --
           con carrito vacío el ícono se queda estático. */
        .cart-icon-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Ancho/alto fijos + box-sizing:border-box en vez de "inset: 0" --
           así el círculo no depende de que .cart-icon-wrap termine midiendo
           exactamente lo mismo en ambos ejes dentro del flex del navbar
           (ahí sí se deformaba a óvalo). Centrado con top/left 50% + margin
           negativo (mitad del tamaño) en vez de transform para no pelear
           con el transform: scale(...) de la propia animación. */
        .cart-icon-wrap--pulse::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 28px;
            height: 28px;
            margin: -14px 0 0 -14px;
            box-sizing: border-box;
            border-radius: 50%;
            border: 2px solid var(--color-primary-light);
            animation: cart-icon-pulse 3.2s ease-out infinite;
            pointer-events: none;
        }

        @keyframes cart-icon-pulse {
            0% {
                transform: scale(1);
                opacity: 0.6;
            }

            100% {
                transform: scale(1.6);
                opacity: 0;
            }
        }

        [x-cloak] {
            display: none !important;
        }

        /* Layout puro para el círculo de iniciales del navbar (nav-auth-status.blade.php)
           -- deliberadamente SIN "display" aquí, para que x-show sea el único dueño de esa
           propiedad. Si "display" viviera en esta clase (o en la utilidad "d-flex" de
           Bootstrap, que es "!important"), x-show no podría restaurarlo de forma fiable al
           mostrar el elemento (Alpine cachea/effectivamente pierde el valor de "display"
           previo cuando compite con otra regla), dejando el círculo colapsado a tamaño de
           texto en vez de 38x38 centrado. */
        .avatar-fallback-circle {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Ocultamiento del navbar en /carrito con el carrito no vacío (ver navCartCount
           en el <body> y $hideNavOptions más abajo). Se aplica sobre los mismos
           elementos que ya usan utilidades de Bootstrap (d-none/d-md-block/d-flex/
           d-md-none), también "!important" -- por eso esta regla también lo es: al
           empatar en especificidad, gana la que aparece después en el documento
           (este <style> va después de bootstrap.min.css en el <head>). Se alterna
           con :class de Alpine en vez de x-show para no pelear con esas utilidades
           (mismo motivo que el comentario de .avatar-fallback-circle de arriba). */
        .nav-hide-on-cart {
            display: none !important;
        }

    </style>
</head>

@php
// Mapeo presentacional locale -> ISO de bandera (flag-icons). No toca
// config('app.available_locales') ni el routing i18n, solo decide qué
// bandera SVG mostrar junto a cada código de idioma. Se define acá (y no
// dentro del dropdown desktop) porque el drawer mobile la reutiliza también.
$localeFlagIso = ['es' => 'es', 'en' => 'gb'];

// Auto-ocultar el navbar con scroll (x-init de abajo) Y quedar sticky/fijo en
// pantalla son exclusivos de /inicio y /tienda -- en cualquier otra ruta
// (carrito -- con o sin productos, checkout, winstate, detalle de producto,
// perfil, etc.) el navbar fluye normal dentro del documento: sube y sale de
// vista junto con el resto del contenido al scrollear, no queda anclado
// arriba. Esto es independiente del ocultamiento de opciones en /carrito de
// abajo ($hideNavOptions) -- una regla es sobre scroll, la otra sobre qué
// elementos se muestran, no se pisan entre sí. routeIs() compara por nombre
// de ruta, no por URL, así que funciona igual con cualquier prefijo de idioma
// (/es/tienda, /en/tienda) sin parsear la URL a mano.
$navAutoHideRoute = request()->routeIs('home') || request()->routeIs('tienda');

// Misma fórmula de conteo que usa el pulso del ícono del carrito
// (cart-counter.blade.php: suma de qty, no cantidad de líneas distintas), pero
// OJO -- el umbral es distinto a propósito: el pulso solo se activa con más de
// 1 producto, mientras que acá el navbar se "limpia" (categorías, buscador,
// menús, idioma, avatar) con cualquier carrito NO VACÍO (1 o más productos)
// estando en /carrito. Con el carrito vacío, el navbar se ve normal incluso
// dentro de /carrito. $onCartRoute no cambia sin recargar
// la página (es la ruta actual), pero la cantidad SÍ puede cambiar sin recargar
// (botones +/- de /carrito, vía Livewire) -- por eso el show/hide real vive en
// Alpine (navCartCount, ver <body> abajo) y no solo en Blade: $hideNavOptions
// acá solo fija el estado inicial (primer render, sin parpadeo) que luego Alpine
// mantiene sincronizado con el evento "nav-cart-count-updated" que dispara
// CartCounter (ver app/Livewire/CartCounter.php) en cada alta/baja.
$onCartRoute = request()->routeIs('cart.index');
$navbarCartCount = array_sum(array_column(session('cart', []), 'qty'));
$hideNavOptions = $onCartRoute && $navbarCartCount >= 1;
@endphp
<body x-data="{ mobileMenuOpen: false, navCartCount: {{ $navbarCartCount }}, navHidden: false, navLastScrollY: 0 }"
      x-on:keydown.escape.window="mobileMenuOpen = false"
      @nav-cart-count-updated.window="navCartCount = $event.detail.count"
      {{-- Navbar sticky que se oculta al bajar y reaparece al subir: solo se
           esconde pasado 80px (evita el parpadeo justo al empezar a scrollear
           desde arriba) y reaparece con cualquier scroll hacia arriba, sin
           importar cuánto se haya bajado. Acotado a /inicio y /tienda
           ($navAutoHideRoute) -- en el resto de rutas ni siquiera se agrega
           el listener, así que navHidden se queda en "false" y el navbar (sin
           la clase "sticky-top", ver más abajo) fluye normal con la página. --}}
      @if($navAutoHideRoute)
      x-init="
          navLastScrollY = window.scrollY;
          window.addEventListener('scroll', () => {
              const currentY = Math.max(window.scrollY, 0);
              navHidden = currentY > 80 && currentY > navLastScrollY;
              navLastScrollY = currentY;
          }, { passive: true });
      "
      @endif
      >
    {{-- "sticky-top" (position:sticky) SOLO en /inicio y /tienda -- en el
         resto de rutas el navbar es un elemento normal del documento (sin
         position especial), así que se va con el scroll como cualquier otro
         contenido en vez de quedar anclado arriba. --}}
    <nav class="custom-navbar navbar navbar-expand-md navbar-dark bg-dark shadow-sm {{ $navAutoHideRoute ? 'sticky-top' : '' }}" style="z-index: 1050;" arial-label="Furni navigation bar" :class="{ 'navbar-hidden': navHidden && !mobileMenuOpen }">
        <div class="container d-flex align-items-center">

            <div class="d-flex align-items-center">
                <a class="navbar-brand mb-0 h3" href="{{ route('home') }}">Herrera<span>.</span></a>

                {{-- Categorías + buscador: ocultos en /carrito con el carrito no vacío.
                     Se usa la clase .nav-hide-on-cart (definida arriba) en vez de x-show
                     porque este div ya trae utilidades Bootstrap "!important"
                     (d-none/d-md-block) que x-show no podría pisar de forma confiable
                     -- mismo motivo que el comentario de .avatar-fallback-circle más
                     arriba. Reactivo vía navCartCount: cambia sin recargar la página si
                     la cantidad varía estando ya en /carrito (+/- de CartComponent). --}}
                <div class="dropdown ms-4 d-none d-md-block {{ $hideNavOptions ? 'nav-hide-on-cart' : '' }}"
                     :class="{ 'nav-hide-on-cart': {{ $onCartRoute ? 'true' : 'false' }} && navCartCount >= 1 }">
                    <button class="btn rounded-pill d-flex align-items-center gap-2 btn-nav-category" type="button" id="categoriesDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5z" />
                        </svg>
                        {{ __('nav.categories') }}
                    </button>

                    <div class="dropdown-menu p-4 custom-dropdown-brown" aria-labelledby="categoriesDropdown" style="min-width: 750px; margin-top: 15px; border-radius: 12px;">
                        <div class="row g-4">

                            <div class="col-4 mega-menu-col-divider pe-4">
                                <h6 class="text-warning text-uppercase fw-medium mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">{{ __('nav.our_catalog') }}</h6>
                                <ul class="list-unstyled mb-0 pe-1">

                                    @foreach($categories as $category)
                                    <li>
                                        <a class="dropdown-item category-hover-item py-2" href="{{ route('tienda', ['categoria' => $category->id]) }}">
                                            {{ $category->name }}
                                        </a>
                                    </li>
                                    @endforeach

                                    <li>
                                        <hr class="dropdown-divider mega-menu-divider my-2">
                                    </li>

                                    <li>
                                        <a class="dropdown-item category-hover-item text-white fw-semibold py-2" href="{{ route('tienda') }}">
                                            {{ __('nav.view_all_catalog') }}
                                        </a>
                                    </li>

                                </ul>
                            </div>

                            <div class="col-8">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="text-warning text-uppercase fw-medium mb-0" style="font-size: 0.75rem; letter-spacing: 1px;">{{ __('nav.weekly_favorites') }}</h6>
                                </div>

                                <div class="row g-3">
                                    @foreach($weeklyFavorites as $favProduct)
                                    @php
                                    $favImage = !empty($favProduct->image)
                                    ? asset('storage/' . $favProduct->image)
                                    : asset('images/producto-cafe.png');
                                    @endphp
                                    <div class="col-6">
                                        <div class="card mega-menu-fav-card h-100">
                                            <div class="position-relative">
                                                @if($favProduct->principalBadges->isNotEmpty())
                                                <x-badge-row class="product-card-badges">
                                                    @foreach(\App\Models\Badge::sortForDisplay($favProduct->principalBadges)->take(2) as $badge)
                                                    <x-badge :badge="$badge" />
                                                    @endforeach
                                                </x-badge-row>
                                                @endif
                                                <div class="mega-menu-fav-card-image overflow-hidden" style="height: 200px; background-color: #f8f9fa;">
                                                    <img src="{{ $favImage }}" class="w-100 h-100 object-fit-cover transition-scale" alt="{{ $favProduct->name }}">
                                                </div>
                                                <x-product-add-circle :product="$favProduct" :compact="true" />
                                            </div>
                                            <x-product-info-block :product="$favProduct" :compact="true" />
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <form action="/buscar" method="GET" class="position-relative ms-4 d-none d-md-block navbar-search-form {{ $hideNavOptions ? 'nav-hide-on-cart' : '' }}" id="navSearchForm"
                      :class="{ 'nav-hide-on-cart': {{ $onCartRoute ? 'true' : 'false' }} && navCartCount >= 1 }">
                    <svg class="position-absolute search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" />
                    </svg>

                    <input type="text" name="q" id="navbarSearchInput" class="form-control rounded-pill text-white shadow-none search-input" placeholder="{{ __('nav.search_placeholder') }}" autocomplete="off">

                    <button type="button" id="navbarClearBtn" class="btn btn-link position-absolute p-0 text-decoration-none d-none search-clear-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                        </svg>
                    </button>
                </form>
            </div>

            {{-- Fila 1 mobile: solo carrito a la derecha del logo. El carrito nunca debe
                 quedar escondido detrás del drawer -- por eso vive acá, fuera del
                 collapse/drawer, no dentro. La búsqueda y la hamburguesa van en la fila 2
                 (abajo), no acá. --}}
            <ul class="list-unstyled d-flex d-md-none align-items-center mobile-topbar-actions ms-auto mb-0">
                <livewire:cart-counter />
            </ul>

            <div class="collapse navbar-collapse justify-content-end" id="navbarsFurni">
                {{-- Accesos directos (Inicio/Tienda/Nosotros/Contacto) quitados de esta
                     barra a pedido -- quedan disponibles en el drawer mobile
                     (.mobile-drawer-nav, más abajo), que es la navegación principal en
                     pantallas chicas. --}}
                <ul class="custom-navbar-cta navbar-nav mb-2 mb-md-0 ms-5 align-items-md-center">
                    {{-- Selector de idioma + avatar: ocultos en /carrito con el carrito
                         no vacío (ver comentario de .nav-hide-on-cart arriba). El carrito
                         (<livewire:cart-counter> más abajo) se queda SIEMPRE visible --
                         nunca se le agrega esta clase. --}}
                    <li class="nav-item dropdown {{ $hideNavOptions ? 'nav-hide-on-cart' : '' }}"
                        :class="{ 'nav-hide-on-cart': {{ $onCartRoute ? 'true' : 'false' }} && navCartCount >= 1 }">
                        <button class="btn btn-link nav-link dropdown-toggle text-uppercase locale-toggle" type="button" id="localeDropdown" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                            <span class="fi fi-{{ $localeFlagIso[app()->getLocale()] ?? 'es' }} locale-toggle-flag d-none d-md-inline-block"></span>
                            <span class="locale-toggle-code">{{ app()->getLocale() }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end locale-dropdown-menu" aria-labelledby="localeDropdown">
                            @foreach(config('app.available_locales') as $availableLocale)
                            <li>
                                <a class="dropdown-item locale-dropdown-item {{ app()->getLocale() === $availableLocale ? 'active' : '' }}" href="{{ localized_url($availableLocale) }}">
                                    <span class="fi fi-{{ $localeFlagIso[$availableLocale] ?? 'es' }} me-2 d-none d-md-inline-block"></span>{{ strtoupper($availableLocale) }}
                                </a>
                            </li>
                            @endforeach
                        </ul>
                    </li>

                    {{-- $hideNavOptions/$onCartRoute van como propiedades reales del componente
                         (no como class="" suelto en la etiqueta): Livewire solo inyecta wire:id/
                         wire:snapshot en el <li> raíz de nav-auth-status.blade.php, no mezcla
                         atributos HTML arbitrarios pasados acá -- se hubieran perdido en silencio. --}}
                    <livewire:nav-auth-status :hide-nav-options="$hideNavOptions" :on-cart-route="$onCartRoute" />

                    <livewire:cart-counter />

                </ul>
            </div>
        </div>

        {{-- Fila 2 mobile: buscador siempre expandido (no un ícono que hay que tocar
             para abrir) + hamburguesa al final. No vive dentro del drawer para no
             duplicar el buscador en dos sitios. Oculta por completo en /carrito con
             el carrito no vacío -- la hamburguesa también, porque el drawer que abre
             solo contiene los mismos elementos (menús, categorías, idioma, avatar)
             ya ocultos arriba. .nav-hide-on-cart (no x-show) por el mismo motivo que
             el resto: este div ya usa utilidades Bootstrap "!important" (d-flex/
             d-md-none). --}}
        <div class="mobile-topbar-row2 d-flex d-md-none align-items-center {{ $hideNavOptions ? 'nav-hide-on-cart' : '' }}"
             :class="{ 'nav-hide-on-cart': {{ $onCartRoute ? 'true' : 'false' }} && navCartCount >= 1 }">
            <form action="/buscar" method="GET" class="position-relative mobile-search-form">
                <svg class="position-absolute search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" />
                </svg>
                <input type="text" name="q" class="form-control rounded-pill text-white shadow-none search-input" placeholder="{{ __('nav.search_placeholder') }}" autocomplete="off">
            </form>

            <button type="button" class="topbar-icon-btn" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()" :aria-label="mobileMenuOpen ? '{{ __('nav.close_menu') }}' : '{{ __('nav.open_menu') }}'">
                <i class="fas fa-bars" x-show="!mobileMenuOpen" aria-hidden="true"></i>
                <x-icon-close x-show="mobileMenuOpen" x-cloak aria-hidden="true" />
            </button>
        </div>
    </nav>

    {{-- ==========================================================================
         Drawer de navegación mobile (hamburguesa). Hermano de <nav>, no hijo -- así
         su z-index (1040/1041) compite con el de <nav> (1050) como elementos de
         primer nivel bajo <body>, y <nav> gana: la barra superior (con el ícono
         hamburguesa ya convertido en X) queda siempre visible y clickeable por
         encima del overlay oscurecido, sin necesitar un z-index "de escape" aparte.
         Mismo criterio visual que .cart-drawer-overlay/.cart-drawer-panel (overlay
         + panel deslizante), pero desde la derecha (mismo lado que el ícono
         hamburguesa) y sin tapar la barra superior.
         ========================================================================== --}}
    <div class="mobile-drawer-overlay d-md-none" :class="{ 'is-open': mobileMenuOpen }" @click="mobileMenuOpen = false"></div>

    <aside class="mobile-drawer-panel d-md-none" :class="{ 'is-open': mobileMenuOpen }" role="dialog" aria-modal="true" aria-label="{{ __('nav.menu') }}">
        <div class="mobile-drawer-body">

            {{-- Navegación principal: primero en el drawer y con look de menú de
                 primer nivel (ancho completo, ícono + label, divisor sutil entre
                 filas) -- para que se lea como el menú del sitio, no como un
                 submenú de "Categorías". --}}
            <ul class="mobile-drawer-nav list-unstyled mb-0">
                <li class="{{ request()->routeIs('home') ? 'is-active' : '' }}">
                    <a href="{{ route('home') }}" @click="mobileMenuOpen = false">
                        <i class="fas fa-house" aria-hidden="true"></i>
                        <span>{{ __('nav.home') }}</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('tienda*') ? 'is-active' : '' }}">
                    <a href="{{ route('tienda') }}" @click="mobileMenuOpen = false">
                        <i class="fas fa-store" aria-hidden="true"></i>
                        <span>{{ __('nav.tienda') }}</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('nosotros') ? 'is-active' : '' }}">
                    <a href="{{ route('nosotros') }}" @click="mobileMenuOpen = false">
                        <i class="fas fa-users" aria-hidden="true"></i>
                        <span>{{ __('nav.nosotros') }}</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('contacto') ? 'is-active' : '' }}">
                    <a href="{{ route('contacto') }}" @click="mobileMenuOpen = false">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                        <span>{{ __('nav.contacto') }}</span>
                    </a>
                </li>
            </ul>

            <div class="mobile-drawer-divider"></div>

            {{-- "Categorías": debajo de la navegación principal y con look de
                 combo/selector (tarjeta con borde propio + ícono de lista), para
                 que se distinga de un link de navegación directa. --}}
            <div class="mobile-drawer-section mobile-drawer-categories" x-data="{ catOpen: false }">
                <button type="button" class="mobile-drawer-cat-toggle" @click="catOpen = !catOpen" :aria-expanded="catOpen.toString()">
                    <span class="mobile-drawer-cat-toggle-label">
                        <i class="fas fa-bars-staggered mobile-drawer-cat-icon" aria-hidden="true"></i>
                        {{ __('nav.categories') }}
                    </span>
                    <i class="fas fa-chevron-down mobile-drawer-cat-chevron" :class="{ 'is-rotated': catOpen }" aria-hidden="true"></i>
                </button>
                <ul class="mobile-drawer-cat-list list-unstyled" x-show="catOpen" x-cloak x-transition>
                    @foreach($categories as $category)
                    <li>
                        <a href="{{ route('tienda', ['categoria' => $category->id]) }}" @click="mobileMenuOpen = false">{{ $category->name }}</a>
                    </li>
                    @endforeach
                    <li>
                        <a href="{{ route('tienda') }}" class="mobile-drawer-cat-all" @click="mobileMenuOpen = false">{{ __('nav.view_all_catalog') }}</a>
                    </li>
                </ul>
            </div>

            <div class="mobile-drawer-divider"></div>

            <div class="mobile-drawer-section mobile-drawer-account-section">
                @if(auth()->check() && auth()->user()->hasCompletedOnboarding())
                <div class="mobile-drawer-account" x-data="{ avatarError: false }">
                    @if(auth()->user()->avatar)
                    <img src="{{ auth()->user()->avatar }}" alt="{{ auth()->user()->name }}" class="rounded-circle mobile-drawer-avatar" x-show="! avatarError" x-on:error="avatarError = true" x-init="if ($el.complete && $el.naturalWidth === 0) avatarError = true">
                    <span x-show="avatarError" x-cloak class="rounded-circle mobile-drawer-avatar avatar-fallback-circle">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    @else
                    <span class="rounded-circle mobile-drawer-avatar avatar-fallback-circle">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    @endif
                    <span class="mobile-drawer-account-name">{{ auth()->user()->name }}</span>
                </div>
                <a href="{{ route('profile.show') }}" class="mobile-drawer-account-link" @click="mobileMenuOpen = false">{{ __('nav.my_profile') }}</a>
                <a href="{{ route('orders.index') }}" class="mobile-drawer-account-link" @click="mobileMenuOpen = false">{{ __('nav.my_orders') }}</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="mobile-drawer-account-link mobile-drawer-logout-btn">{{ __('nav.logout') }}</button>
                </form>
                @else
                <button type="button" class="mobile-drawer-login-btn" @click="mobileMenuOpen = false; window.dispatchEvent(new CustomEvent('open-login-modal'))">
                    {{ __('nav.login') }}
                </button>
                @endif

                <div class="mobile-drawer-locale">
                    @foreach(config('app.available_locales') as $availableLocale)
                    <a href="{{ localized_url($availableLocale) }}" class="mobile-drawer-locale-item {{ app()->getLocale() === $availableLocale ? 'active' : '' }}">
                        <span class="fi fi-{{ $localeFlagIso[$availableLocale] ?? 'es' }}"></span>{{ strtoupper($availableLocale) }}
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </aside>

    @yield('content')
    {{ $slot ?? '' }}

    <footer class="footer-section">
        <div class="container relative">
            <div class="row g-5">
                <div class="col-lg-4">
                    <div class="mb-4 footer-logo-wrap">
                        <a href="{{ route('home') }}" class="footer-logo">Herrera<span>.</span></a>
                    </div>
                    <p class="footer-text mb-4">{{ __('nav.footer_tagline') }}</p>

                    <ul class="list-unstyled footer-social d-flex gap-4">
                        <li><a href="#" class="social-fb" target="_blank"><i class="fab fa-facebook-f"></i></a></li>
                        <li><a href="#" class="social-tw" target="_blank"><i class="fab fa-twitter"></i></a></li>
                        <li><a href="https://www.instagram.com/herrera.origen" class="social-ig" target="_blank"><i class="fab fa-instagram"></i></a></li>
                        <li><a href="#" class="social-in" target="_blank"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                </div>


                <div class="col-6 col-lg-2">
                    <h6 class="footer-title">{{ __('nav.footer_about_us') }}</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="{{ route('nosotros') }}">{{ __('nav.footer_our_company') }}</a></li>
                        <li><a href="{{ route('tienda') }}">{{ __('nav.footer_our_products') }}</a></li>
                        <li><a href="{{ route('recetas') }}">{{ __('nav.footer_our_recipes') }}</a></li>
                        <li><a href="{{ route('contacto') }}">{{ __('nav.footer_contact_us') }}</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-2">
                    <h6 class="footer-title">{{ __('nav.footer_policies') }}</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="{{ route('terminos') }}">{{ __('nav.footer_terms') }}</a></li>
                        <li><a href="{{ route('envios') }}">{{ __('nav.footer_shipping') }}</a></li>
                        <li><a href="{{ route('reclamaciones') }}">{{ __('nav.footer_complaints_book') }}</a></li>
                        <li><a href="{{ route('faq') }}">{{ __('nav.footer_faq') }}</a></li>
                    </ul>
                </div>

                <div class="col-lg-4">
                    <h6 class="footer-title">{{ __('nav.footer_newsletter') }}</h6>
                    <p class="footer-text mb-4">{{ __('nav.footer_newsletter_text') }}</p>

                    <form action="#" class="position-relative mt-3">
                        <input type="email" class="newsletter-input" placeholder="{{ __('nav.footer_email_placeholder') }}" required>
                        <button type="submit" class="newsletter-btn">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                        <p class="mb-0 footer-copyright">{{ __('nav.footer_copyright') }}</p>
                    </div>
                    <div class="col-md-6 text-center text-md-end">
                        <ul class="list-unstyled d-inline-flex mb-0 footer-bottom-links align-items-center">
                            <li>
                                <a href="https://wa.me/51993648437" target="_blank" class="fw-semibold d-flex align-items-center gap-2" style="text-decoration: none; transition: opacity 0.3s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                                    <i class="fab fa-whatsapp fs-5"></i>
                                    <span>{{ __('nav.footer_customer_service', ['phone' => '993 648 437']) }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    {{-- Cierra cualquier dropdown de Bootstrap abierto del navbar (categorías,
         idioma, perfil/avatar -- los 3 usan data-bs-toggle="dropdown") al
         hacer scroll -- si no, el menú se queda flotando en su posición
         original mientras el navbar/contenido se mueve debajo, quedando
         desalineado de su botón (más notorio ahora que el navbar ya no queda
         sticky fuera de /inicio y /tienda, ver más abajo). Un solo listener
         global (no uno por dropdown) porque alcanza con recorrer los
         ".dropdown-menu.show" presentes en cada scroll y pedirle a la
         instancia de Bootstrap de cada uno (vía su propio botón toggle,
         enlazado por "aria-labelledby") que se cierre -- Bootstrap ya se
         encarga de la animación/estado (aria-expanded, clase .show) él
         mismo. Plano, sin Alpine, a propósito: corre en TODAS las páginas
         (los 3 dropdowns viven en el navbar de cualquier ruta), no solo
         /inicio y /tienda como el auto-ocultar del navbar. --}}
    <script>
        window.addEventListener('scroll', () => {
            document.querySelectorAll('.dropdown-menu.show').forEach((menu) => {
                const toggle = document.getElementById(menu.getAttribute('aria-labelledby'));
                if (toggle) {
                    bootstrap.Dropdown.getInstance(toggle)?.hide();
                }
            });
        }, { passive: true });
    </script>
    <script src="{{ asset('js/tiny-slider.js') }}"></script>
    <script src="{{ asset('js/custom.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    {{-- Store global del lightbox de QR (checkout.blade.php, paso "Método de Pago"): tiene que
         vivir en un store, no en un x-data local sobre el .checkout-card de esa sección -- ese div
         se monta recién cuando stage pasa de 'entrega' a 'pago', y un x-data montándose en la MISMA
         pasada de morph que los wire:loading de ese bloque hacía tronar a Livewire ("missing closing
         tags found" / "Cannot read properties of null (reading 'before')"), dejando tanto Alpine
         (lightboxOpen/qrUrl "is not defined") como window.livewireScriptConfig rotos -- cualquier
         petición Livewire posterior terminaba en 419. Un store se registra una sola vez al boot y no
         vuelve a montarse nunca, así que evita el problema de raíz. --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('qrLightbox', { open: false, url: '' });
            // Mismo motivo que el store de arriba: pendingMetodoPago necesita sobrevivir
            // al mount del bloque "Método de Pago" (checkout.blade.php), que solo existe una
            // vez stage === 'pago' -- un x-data local ahí adentro pisaría el mismo bug
            // documentado arriba. Se usa para elegir la forma del skeleton (QR vs lista de
            // datos bancarios) mientras la petición que cambia metodoPago está en curso.
            Alpine.store('checkoutUI', { pendingMetodoPago: null });
        });
    </script>
    @livewireScripts
    {{-- Validación de celular por país (AuthModal, combo de código de país) --}}
    <script src="https://cdn.jsdelivr.net/npm/libphonenumber-js@1.11.14/bundle/libphonenumber-js.min.js"></script>
    <script src="{{ asset('js/phone-examples.js') }}"></script>
    <script src="{{ asset('js/phone-field.js') }}"></script>
    <script src="{{ asset('js/auth-modal.js') }}"></script>
    <livewire:auth-modal />
    <livewire:variant-picker />
    <livewire:cart-drawer />
    {{-- Toasts globales (ver app/Livewire/Concerns/Toasts.php) -- una sola instancia
         para todo el sitio, igual que auth-modal/cart-drawer arriba: vive afuera de
         cualquier Livewire component puntual para no desmontarse cuando ESE
         componente se destruye/remonta. --}}
    <x-toast-container />
</body>

</html>