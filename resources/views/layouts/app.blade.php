@php
    // "skeleton-loading" tapa la página (overflow bloqueado + navbar forzado a
    // fixed, ver style.css) mientras carga -- antes solo en home; ahora también
    // en las otras 3 pantallas del bottom nav mobile (Tienda/Pedidos/Perfil),
    // que ya traen su propio overlay ("#tienda-skeleton"/"#orders-skeleton"/
    // "#profile-skeleton", cada uno con class="page-skeleton" -- ver esa clase
    // en style.css y la vista de cada pantalla). Sin esto la clase nunca se
    // agregaba en esas rutas y esos overlays quedaban invisibles desde el
    // primer byte de HTML (ver JS que los remueve al "load", en app.js).
    $showsEntrySkeleton = request()->routeIs('home')
        || request()->routeIs('tienda')
        || request()->routeIs('orders.index')
        || request()->routeIs('profile.show');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" class="{{ $showsEntrySkeleton ? 'skeleton-loading' : '' }}">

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
    {{-- Font Awesome, flag-icons y Material Symbols (los 3 <link> de abajo) son
         los ÚNICOS estilos del layout que vienen de un CDN de terceros, no de
         este servidor -- y por spec, un <link rel="stylesheet"> pendiente
         BLOQUEA la ejecución de cualquier <script> que venga después en el
         documento (aunque tenga "defer"), no solo el render: el navegador no
         puede garantizar que un script no vaya a leer estilos calculados, así
         que espera a que el CSSOM esté completo antes de correr JS. Si uno de
         estos 3 CDNs está lento/caído (típico en mobile), eso frenaba TODO el
         JS del sitio -- Livewire/Alpine sin hidratar, wire:click sin responder,
         y hasta el propio fallback de app.js que oculta el skeleton de entrada
         (ver "1.5"/"1.6" ahí) sin poder correr, porque ese script tampoco se
         ejecutaba todavía. Exactamente el bug reportado: pantalla tapada de
         skeleton y clics que no hacen nada.
         Truco estándar (media="print" + onload que lo pasa a "all"): el
         navegador igual descarga el CSS, pero como para la media "print" no es
         render-blocking, no cuenta como hoja de estilo pendiente para la media
         actual y NO frena los scripts de más abajo. Cuando termina de cargar,
         "onload" lo aplica de verdad a la página -- los íconos/la tipografía
         aparecen un instante después en vez de estar desde el primer byte, pero
         ya no pueden colgar el sitio entero si el CDN falla. <noscript> como
         fallback para el (rarísimo, esta app ya depende de JS para Livewire)
         caso sin JavaScript. --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet"></noscript>
    {{-- Banderas SVG reales para el selector de código de país (AuthModal) -- los emoji de
         bandera no se renderizan de forma confiable en Windows, ver country-code-picker.blade.php --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/flag-icons/7.2.3/css/flag-icons.min.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdnjs.cloudflare.com/ajax/libs/flag-icons/7.2.3/css/flag-icons.min.css" rel="stylesheet"></noscript>
    <link href="{{ asset('css/tiny-slider.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    {{-- Material Symbols ROUNDED (no Outlined -- migrado a pedido, ver la nota en
         bottom-nav.blade.php): fuente única para TODOS los íconos genéricos del
         sitio (UI, navegación, acciones), vía la clase "material-symbols-rounded"
         que este mismo CSS de Google trae incluida. FILL/wght/GRAD/opsz son los
         4 ejes variables del glifo -- FILL 0..1 es el que se usa puntualmente
         (vía font-variation-settings) para pasar de trazo a relleno sin cambiar
         de ícono, ej. .trust-icon o el estado activo del bottom nav. Mismo truco
         media="print"/onload que Font Awesome y flag-icons arriba -- ver esa nota. --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" media="print" onload="this.media='all'" />
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" /></noscript>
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
    {{-- Barra de navegación inferior mobile: A PROPÓSITO acá, apenas abre <body>,
         antes que CUALQUIER otro contenido (navbar, skeleton de página, contenido
         real...) -- es position:fixed, así que su lugar en el <body> no cambia
         DÓNDE se ve (siempre el mismo, anclado al viewport), pero SÍ cuándo el
         navegador la pinta: los navegadores renderizan el HTML en el orden en que
         llega. Antes vivía casi al final del <body> (junto a los otros elementos
         globales tipo toasts) y en una carga de página nueva quedaba detrás de
         TODO lo demás (navbar, drawer, skeleton, contenido, footer, modales) en
         la cola de parseo -- en conexiones lentas había una ventana real donde el
         skeleton ya se veía pero el bottom nav todavía no había pintado. Puesta
         acá, es de lo primero que el navegador pinta, sin importar cuánto pese el
         resto de la página. Ver bottom-nav.blade.php para el resto del detalle
         (por qué usa Bootstrap/tokens propios y no Tailwind, por qué queda fija
         durante la transición de slide entre pantallas, etc.). Oculta en /carrito
         -- mismo $onCartRoute que ya esconde el footer en esa ruta, para no
         competir con el propio botón "Continuar"/"Proceder al Pago" del carrito. --}}
    @unless($onCartRoute)
    <x-bottom-nav />
    @endunless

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
                                    {{-- Misma card que /tienda, sliders y detalle de producto (ver
                                         product-card.blade.php) -- antes el mega menú tenía su propio
                                         markup a mano (.mega-menu-fav-card), desalineado en aspect-ratio
                                         de imagen, ausencia de carrusel/grayscale de agotado y badges
                                         calculados sin stock (principalBadges en vez de
                                         principalBadgesParaListado()). w-100 por defecto de
                                         .product-card-ui ya se ajusta solo al col-6 del grid, sin ancho
                                         fijo propio. --}}
                                    @foreach($weeklyFavorites as $favProduct)
                                    <div class="col-6">
                                        <x-product-card :product="$favProduct" :compact="true" />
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
                <span class="material-symbols-rounded material-symbols-filled" x-show="!mobileMenuOpen" aria-hidden="true">menu</span>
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
                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">home</span>
                        <span>{{ __('nav.home') }}</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('tienda*') ? 'is-active' : '' }}">
                    <a href="{{ route('tienda') }}" @click="mobileMenuOpen = false">
                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">storefront</span>
                        <span>{{ __('nav.tienda') }}</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('nosotros') ? 'is-active' : '' }}">
                    <a href="{{ route('nosotros') }}" @click="mobileMenuOpen = false">
                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">group</span>
                        <span>{{ __('nav.nosotros') }}</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('contacto') ? 'is-active' : '' }}">
                    <a href="{{ route('contacto') }}" @click="mobileMenuOpen = false">
                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">mail</span>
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
                        <span class="material-symbols-rounded material-symbols-filled mobile-drawer-cat-icon" aria-hidden="true">category</span>
                        {{ __('nav.categories') }}
                    </span>
                    <span class="material-symbols-rounded material-symbols-filled mobile-drawer-cat-chevron" :class="{ 'is-rotated': catOpen }" aria-hidden="true">keyboard_arrow_down</span>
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

    {{-- Oculto en /carrito (web y mobile: es el mismo markup responsive, no hay
         un footer aparte para mobile) -- $onCartRoute ya calculado más arriba,
         mismo flag que usa el navbar para su propio comportamiento en esta ruta. --}}
    @unless($onCartRoute)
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
                            <span class="material-symbols-rounded material-symbols-filled">arrow_forward</span>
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
    @endunless
    {{-- "defer" en los <script src> de acá abajo (y en @livewireScripts, ver
         AppServiceProvider::boot()) -- antes eran síncronos: cada uno bloqueaba
         el parser HTML (y por lo tanto el primer render y la hidratación de
         Livewire/Alpine) hasta terminar de descargarSE y ejecutarSE, uno
         detrás del otro. En una conexión lenta (mobile) eso podía tardar varios
         segundos, dejando la página "congelada" -- el overlay de skeleton de
         entrada (#tienda-skeleton y equivalentes, ver más abajo) sin ocultarse
         todavía Y wire:click sin responder porque livewire.js ni siquiera había
         terminado de cargar. Con "defer" los navegadores descargan todos estos
         scripts EN PARALELO sin bloquear el parseo/pintado de la página, y los
         ejecutan en el orden en que aparecen acá justo antes de
         DOMContentLoaded -- mismo orden de dependencias que ya había (tiny-slider
         antes que custom.js que lo usa, etc.), solo que sin la demora en serie.
         Los <script> INLINE (sin src) de esta sección quedan igual -- "defer" no
         aplica a scripts inline, y no hace falta: solo registran listeners
         (scroll, alpine:init), no ejecutan nada que dependa de que un script
         anterior ya haya cargado. --}}
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}" defer></script>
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
    <script src="{{ asset('js/tiny-slider.js') }}" defer></script>
    <script src="{{ asset('js/custom.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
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
            Alpine.store('checkoutUI', { pendingMetodoPago: null, paymentSheetOpen: false });

            // paymentSheetOpen: bottom sheet de método de pago en mobile
            // (checkout.blade.php, paso "Método de Pago") -- vive en este mismo
            // store, mismo motivo que pendingMetodoPago de arriba (el bloque que lo
            // usa solo se monta al llegar a stage 'pago'). Alpine.effect (no un
            // $watch de componente, este store no tiene uno) aplica el mismo
            // "modal-scroll-lock" (public/css/style.css) que ya usan
            // variant-picker/auth-modal mientras el sheet está abierto.
            Alpine.effect(() => {
                document.body.classList.toggle('modal-scroll-lock', Alpine.store('checkoutUI').paymentSheetOpen);
            });

            // Handle arrastrable (mouse Y touch) de TODOS los bottom sheets del sitio --
            // hoy: .checkout-payment-info (checkout.blade.php) y .variant-picker-sheet
            // (variant-picker.blade.php). Registrado acá una sola vez, mismo criterio que
            // "pdDragScroll"/"cartSwipeToDelete" (no duplicar la lógica de arrastre en
            // cada blade). x-data se pone directo en el <div> del handle (NO en el panel
            // grande que sí tiene wire:loading/morphs de Livewire debajo -- ver "OJO 2" en
            // checkout.blade.php sobre x-data montándose a mitad de un morph): el handle
            // es una hoja estática, siempre presente, así que montar un x-data ahí no
            // corre ese riesgo. dragInit() resuelve UNA vez, al montar, el panel real a
            // trasladar -- ".bottom-sheet-panel" es la clase común que ambos sheets
            // agregan a su contenedor position:fixed (ver checkout-payment-info/
            // variant-picker-sheet), así este handle no necesita saber el nombre concreto
            // de cada sheet.
            //
            // Por qué "translateY(dy)px" en línea (this.panel.style.transform) y NO una
            // variable reactiva de Alpine (:style="..."): el arrastre dispara decenas de
            // eventos mousemove/touchmove por segundo -- pasar por el ciclo reactivo de
            // Alpine en cada uno (que reevalúa expresiones y hace diffing) es más lento y
            // menos fluido que escribir el estilo directo al DOM, mismo criterio que
            // ".cart-swipe-row" en cart-component.blade.php (ver cartSwipeToDelete).
            //
            // Umbral de cierre (90px): igual que threshold suave de swipe-to-delete --
            // un arrastre corto (el usuario solo estaba tanteando el handle) rebota de
            // vuelta arriba en vez de cerrar; solo un arrastre real hacia abajo dispara
            // el cierre. Se dispara vía evento custom "bottom-sheet-dismiss" (bubbles
            // por default) en vez de una función pasada como parámetro -- cada sheet
            // define SU PROPIO cierre (store global en checkout, "close()" local en
            // variant-picker), y este componente no necesita conocer cuál es.
            Alpine.data('bottomSheetDragHandle', () => ({
                dragging: false,
                dy: 0,
                startY: 0,
                panel: null,

                dragInit() {
                    this.panel = this.$el.closest('.bottom-sheet-panel');
                },

                dragStart(e) {
                    if (e.type === 'mousedown' && e.button !== 0) return;
                    this.dragging = true;
                    this.dy = 0;
                    this.startY = e.touches ? e.touches[0].clientY : e.clientY;
                    if (this.panel) this.panel.style.transition = 'none';
                },

                dragMove(e) {
                    if (!this.dragging) return;
                    const y = e.touches ? e.touches[0].clientY : e.clientY;
                    // Nunca negativo -- el handle solo arrastra hacia ABAJO (a cerrar),
                    // igual que swipe-to-delete solo admite un sentido.
                    this.dy = Math.max(0, y - this.startY);
                    if (this.panel) this.panel.style.transform = `translateY(${this.dy}px)`;
                    if (this.dy > 0 && e.cancelable) e.preventDefault();
                },

                dragEnd() {
                    if (!this.dragging) return;
                    this.dragging = false;
                    if (this.panel) {
                        this.panel.style.transition = '';
                        this.panel.style.transform = '';
                    }
                    const shouldDismiss = this.dy > 90;
                    this.dy = 0;
                    if (shouldDismiss) this.$dispatch('bottom-sheet-dismiss');
                },
            }));

            // Swipe-to-delete (mobile) de las filas de /carrito y del drawer -- ver
            // cart-component.blade.php/cart-drawer.blade.php (fila envuelta en
            // ".cart-swipe-row", x-data="cartSwipeToDelete(autoDemo)"). Registrado acá
            // (mismo criterio que "pdDragScroll" en variant-picker.blade.php) porque
            // este layout carga ANTES del componente cart-drawer y de la página
            // /carrito -- un solo Alpine.data disponible en cualquier lado, en vez de
            // duplicar la lógica de arrastre en cada blade.
            //
            // dx: traslación horizontal actual en px (0 = cerrado, -revealWidth =
            // tope del arrastre, nunca se arrastra más allá). Nunca positivo -- solo se
            // puede arrastrar de derecha a izquierda, igual que el patrón de referencia.
            //
            // revealWidth (86) NO es el ancho real del botón -- ese sigue siendo 76px
            // (.cart-swipe-delete-bg en style.css, si cambia ese ancho hay que
            // acompañarlo acá). revealWidth = ancho del botón + 10px de separación --
            // esos 10px de más son a propósito: como el botón queda fijo pegado al
            // borde derecho (ancho fijo, position:absolute) y la tarjeta se corre
            // "dx" px, arrastrar más allá del ancho del botón (76 -> 86) deja un hueco
            // del color de fondo entre el borde de la tarjeta y el botón en vez de que
            // queden pegados -- se nota recién al llegar al tope del arrastre, que es
            // justo cuando el botón ya está mostrado del todo.
            //
            // axis: bloqueo de eje (null hasta el primer movimiento con desplazamiento
            // real) -- decide UNA sola vez, comparando deltaX vs deltaY de los primeros
            // ~6px de movimiento, si el gesto es horizontal (swipe, lo maneja este
            // componente) o vertical (scroll de la página, se lo cede al navegador sin
            // tocar "dx" ni llamar preventDefault). Sin este bloqueo, cualquier scroll
            // vertical normal de la lista quedaría interceptado como si fuera un swipe.
            //
            // Regla de soltado (igual que el resto de apps -- swipe completo elimina,
            // swipe a medias rebota, nunca se elimina "a medias"): onTouchEnd solo
            // elimina si "dx" llegó EXACTO al tope (-revealWidth, botón mostrado del
            // todo, sin ningún resto de la tarjeta encima). Cualquier otro valor (el
            // botón todavía queda parcialmente tapado por la tarjeta) rebota cerrado
            // sin eliminar nada -- ver onTouchEnd más abajo.
            //
            // autoDemo: solo true para filas 'out' de stock en /carrito (ver
            // $isOutOfStock en cart-component.blade.php) -- clientes que todavía no
            // saben que se elimina arrastrando. Se apaga solo (userSwiped) en cuanto el
            // cliente arrastra una vez de verdad, sea esa fila u otra: ya aprendió el
            // gesto, seguir repitiendo la demo cada 4s se sentiría intrusivo.
            //
            // El alto del panel rojo revelado (.cart-swipe-delete-bg) NO se maneja acá
            // -- es puro CSS (top/bottom insetados por el mismo padding que ya trae la
            // fila, ver ese selector en style.css), a propósito: se probó midiéndolo
            // con JS contra un hermano puntual y quedó fresco a timing/reflow (bug
            // reportado, un resto de rojo en un lugar raro) -- atado directo al padding
            // real de la fila es más simple y siempre correcto, sin medir nada.
            Alpine.data('cartSwipeToDelete', (autoDemo = false) => ({
                dx: 0,
                revealWidth: 86,
                dragging: false,
                snapping: false,
                axis: null,
                startX: 0,
                startY: 0,
                startDx: 0,
                demoTimer: null,
                userSwiped: false,

                init() {
                    if (autoDemo) {
                        this.demoTimer = window.setInterval(() => this.playDemo(), 4000);
                    }
                },

                stopDemo() {
                    if (this.demoTimer) {
                        window.clearInterval(this.demoTimer);
                        this.demoTimer = null;
                    }
                },

                onTouchStart(e) {
                    if (this.snapping) return;
                    this.stopDemo();
                    this.dragging = true;
                    this.axis = null;
                    this.startX = e.touches[0].clientX;
                    this.startY = e.touches[0].clientY;
                    this.startDx = this.dx;
                },

                onTouchMove(e) {
                    if (!this.dragging) return;
                    const touch = e.touches[0];
                    const deltaX = touch.clientX - this.startX;
                    const deltaY = touch.clientY - this.startY;

                    if (this.axis === null) {
                        if (Math.abs(deltaX) < 6 && Math.abs(deltaY) < 6) return;
                        this.axis = Math.abs(deltaX) > Math.abs(deltaY) ? 'x' : 'y';
                    }

                    if (this.axis === 'y') return;

                    // preventDefault SOLO una vez que ya se confirmó que el gesto es
                    // horizontal (this.axis === 'x') -- si se llamara antes (o siempre),
                    // un scroll vertical normal que empieza sobre una fila se quedaría
                    // trabado.
                    e.preventDefault();
                    this.dx = Math.min(0, Math.max(-this.revealWidth, this.startDx + deltaX));
                },

                // deleteCallback: la acción real de eliminar (fade + colapso de la fila,
                // recién después $wire.removeItem -- misma acción que dispara el botón
                // revelado (panel rojo) al tocarlo directo en cada blade). Vive afuera de
                // este componente (necesita el cart_id/clase de colapso de ESA fila
                // puntual), acá solo se decide SI corresponde llamarlo.
                onTouchEnd(e, deleteCallback) {
                    if (!this.dragging) return;
                    this.dragging = false;
                    if (this.axis === 'x') {
                        this.userSwiped = true;
                        if (this.dx <= -this.revealWidth) {
                            // Swipe completo: el botón quedó mostrado del todo, sin nada
                            // de la tarjeta encima -- soltar acá elimina directo, sin
                            // necesitar un toque aparte.
                            this.dx = -this.revealWidth;
                            if (typeof deleteCallback === 'function') deleteCallback();
                        } else {
                            // El botón todavía queda parcialmente cubierto por la
                            // tarjeta -- NUNCA elimina a medio camino, rebota cerrado.
                            this.snapTo(0);
                        }
                    }
                    this.axis = null;
                },

                // touchcancel (el sistema le "roba" el gesto al navegador -- notificación,
                // gesto de retroceso, etc.): siempre rebota cerrado sin eliminar, a
                // diferencia de onTouchEnd -- una cancelación no es un soltar deliberado.
                onTouchCancel() {
                    if (!this.dragging) return;
                    this.dragging = false;
                    this.axis = null;
                    this.snapTo(0);
                },

                // value: 0 (cerrado) o -revealWidth (abierto del todo) -- nunca un
                // punto intermedio, siempre snap a uno de los 2 extremos.
                snapTo(value) {
                    this.snapping = true;
                    this.dx = value;
                    window.setTimeout(() => { this.snapping = false; }, 300);
                },

                close() {
                    this.snapTo(0);
                },

                // Demo de enseñanza (solo autoDemo=true): arrastra sola hasta revelar el
                // panel de eliminar, espera un momento y vuelve a cerrar -- se salta si
                // el cliente está arrastrando en ese instante, si la fila ya está
                // abierta, o si el cliente ya demostró saber arrastrar (userSwiped).
                playDemo() {
                    if (this.dragging || this.dx !== 0 || this.userSwiped) return;
                    this.snapTo(-this.revealWidth);
                    window.setTimeout(() => this.snapTo(0), 900);
                },
            }));
        });
    </script>
    @livewireScripts
    {{-- Validación de celular por país (AuthModal, combo de código de país) --}}
    <script src="https://cdn.jsdelivr.net/npm/libphonenumber-js@1.11.14/bundle/libphonenumber-js.min.js" defer></script>
    <script src="{{ asset('js/phone-examples.js') }}" defer></script>
    <script src="{{ asset('js/phone-field.js') }}" defer></script>
    <script src="{{ asset('js/auth-modal.js') }}" defer></script>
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