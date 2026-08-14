<div x-data="{ showToast: false, toastMessage: '' }"
     {{-- MisPedidos::volverAComprar() dispara "cart-updated" + "open-cart-drawer" +
          "mostrar-toast" juntos en la misma respuesta -- sin este delay, el toast
          aparecía a la vez que el drawer empezaba a deslizarse, antes de que el
          usuario llegara a ver los productos ya agregados. 380ms = duración del
          slide-in del panel (.cart-drawer-panel, transition transform .35s, ver
          cart-drawer.blade.php) + pequeño margen, así el toast sale recién cuando
          el drawer ya terminó de abrirse y los productos están a la vista. --}}
     x-on:mostrar-toast.window="const mensaje = $event.detail.mensaje; setTimeout(() => { toastMessage = mensaje; showToast = true; setTimeout(() => showToast = false, 3000); }, 380)">

    {{-- Skeleton de página completa: tapa el contenido real (ya renderizado debajo,
         sin JS) hasta que 'load' confirma que imágenes/assets terminaron -- mismo
         mecanismo que "#home-skeleton" en welcome.blade.php, generalizado vía la
         clase compartida ".page-skeleton" (ver style.css y la sección "1.6" de
         app.js). Filas con la misma forma que ".mis-pedidos-order-item" (avatar
         circular + 2 líneas de texto + badge de estado), no una réplica exacta
         pixel a pixel -- alcanza para transmitir "esto es la lista de pedidos".

         "wire:ignore" OBLIGATORIO -- mismo motivo que "#tienda-skeleton" en
         tienda.blade.php (ver el comentario completo ahí): este div vive dentro
         de la plantilla del propio componente Livewire, así que sin
         "wire:ignore" cualquier wire:click de esta pantalla vuelve a mandar la
         versión SIN "--hidden" (esa clase la agrega JS del lado del cliente, no
         el server) y el morph la pisa, volviendo a tapar toda la pantalla. --}}
    <div id="orders-skeleton" class="page-skeleton" aria-hidden="true" wire:ignore>
        <div class="skeleton-navbar">
            <div class="container h-100 d-flex align-items-center justify-content-between">
                <div class="skeleton" style="height: 24px; width: 110px; border-radius: 6px;"></div>
                <div class="d-none d-md-flex align-items-center gap-3">
                    <div class="skeleton" style="height: 32px; width: 180px; border-radius: 50px;"></div>
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 50%;"></div>
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 50%;"></div>
                </div>
                <div class="d-md-none">
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 6px;"></div>
                </div>
            </div>
        </div>

        <div class="container py-5">
            <div class="skeleton mb-4" style="height: 28px; width: 160px;"></div>

            <div class="d-flex gap-2 mb-4" style="overflow: hidden;">
                @for ($i = 0; $i < 4; $i++)
                <div class="skeleton flex-shrink-0" style="height: 32px; width: 90px; border-radius: 50px;"></div>
                @endfor
            </div>

            <div class="d-flex flex-column gap-3" style="max-width: 700px;">
                @for ($i = 0; $i < 4; $i++)
                <div class="d-flex align-items-center gap-3 p-3" style="border: 2px solid var(--color-border-subtle); border-radius: var(--radius-lg);">
                    <div class="skeleton flex-shrink-0" style="width: 40px; height: 40px; border-radius: 50%;"></div>
                    <div class="flex-grow-1">
                        <div class="skeleton mb-2" style="height: 12px; width: 55%;"></div>
                        <div class="skeleton" style="height: 10px; width: 35%;"></div>
                    </div>
                    <div class="skeleton flex-shrink-0" style="height: 22px; width: 70px; border-radius: 50px;"></div>
                </div>
                @endfor
            </div>
        </div>
    </div>

    <style>
        .mis-pedidos-card {
            background: #fff;
            border: 1px solid var(--color-border-subtle);
            border-radius: var(--radius-xl);
        }

        /* Toast de confirmación (solo tras "Volver a comprar", ver
           MisPedidos::volverAComprar() -- dispatch "mostrar-toast"). Verde de
           éxito de Bootstrap (mismo tono que .alert-success, ya usado en
           /perfil), no el teal de marca -- acá el color comunica "acción
           confirmada", un significado distinto al de la paleta de marca.
           Convención para TODOS los toasts del proyecto (no solo este): centrado
           horizontal arriba del viewport, entrando con un slide-down suave --
           ver clases .mis-pedidos-toast-enter* / -leave* más abajo, usadas vía
           x-transition:enter/leave en vez del x-transition genérico de Alpine
           (que solo anima opacity+scale, no el slide).
           El centrado horizontal vive en un wrapper aparte (.mis-pedidos-toast-wrap,
           position fijo + transform: translateX(-50%) SIN transition) para que el
           toast interno solo anime translateY -- si el translateX se animaba junto
           con el translateY en el mismo `transform`, cualquier reflow del ancho del
           box durante la transición (por el mensaje, el media query mobile, etc.)
           se notaba como un corrimiento horizontal al salir. Con el wrapper fijo,
           el toast siempre queda centrado sin importar la animación. */
        .mis-pedidos-toast-wrap {
            position: fixed;
            top: 24px;
            left: 50%;
            z-index: 2000;
            transform: translateX(-50%);
            pointer-events: none;
        }

        .mis-pedidos-toast {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            background-color: #198754;
            border: 1px solid #146c43;
            color: #fff;
            padding: 0.85rem 1.25rem;
            border-radius: var(--radius-md);
            font-weight: 600;
            font-size: var(--text-sm);
            white-space: nowrap;
            pointer-events: auto;
        }

        /* Entrada: slide-down + fade con leve rebote (cubic-bezier con overshoot
           en el transform) para que se sienta "premium" en vez de mecánica --
           la opacidad usa su propia curva ease-out (sin overshoot) porque un
           overshoot en opacity solo se ve como un corte raro al llegar a 1,
           no como rebote. */
        .mis-pedidos-toast-enter {
            transition: opacity .28s ease-out, transform .34s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .mis-pedidos-toast-enter-start {
            opacity: 0;
            transform: translateY(-24px);
        }

        .mis-pedidos-toast-enter-end {
            opacity: 1;
            transform: translateY(0);
        }

        /* Salida: misma dirección de la entrada (hacia arriba), curva de
           desaceleración estándar (sin overshoot -- un rebote al desaparecer se
           vería raro) para que se sienta consistente con la entrada sin ser un
           corte abrupto. */
        .mis-pedidos-toast-leave {
            transition: opacity .22s cubic-bezier(0.4, 0, 0.2, 1), transform .22s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .mis-pedidos-toast-leave-start {
            opacity: 1;
            transform: translateY(0);
        }

        .mis-pedidos-toast-leave-end {
            opacity: 0;
            transform: translateY(-24px);
        }

        @media (max-width: 575.98px) {
            .mis-pedidos-toast {
                white-space: normal;
                max-width: calc(100vw - 32px);
                text-align: center;
            }
        }

        /* Fila de una sola línea con scroll horizontal (sin scrollbar visible) en
           vez de romper a una 2da línea -- con 6 opciones no entran cómodas en el
           ancho de la columna izquierda, y partirlas en 2 filas se sentía "roto". */
        .mis-pedidos-filter-chips {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.4rem;
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding-bottom: 2px;
        }

        .mis-pedidos-filter-chips::-webkit-scrollbar {
            display: none;
        }

        .mis-pedidos-filter-chip {
            flex: 0 0 auto;
            white-space: nowrap;
            padding: 0.32rem 0.75rem;
            border: 1.5px solid var(--color-border-subtle);
            border-radius: var(--radius-full);
            background: #fff;
            font-size: var(--text-xs);
            font-weight: 600;
            color: var(--color-text-main, #2b170f);
            transition: border-color .15s ease, background-color .15s ease, color .15s ease, transform .1s ease;
        }

        .mis-pedidos-filter-chip:hover {
            border-color: var(--color-primary-hover);
            background-color: rgba(var(--color-primary-hover-rgb), 0.06);
        }

        .mis-pedidos-filter-chip:active {
            transform: scale(0.95);
        }

        /* Estado seleccionado con relleno sólido (en vez del tinte plano anterior)
           para que se sienta con más carácter -- mismo criterio de "lleno" que
           .order-status-badge.is-completed. */
        .mis-pedidos-filter-chip.is-selected {
            border-color: var(--color-primary);
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        /* "Todos" es el filtro por defecto -- acento en Golden Bronze cuando no
           está activo, para distinguirlo levemente sin romper la consistencia
           con el resto de los pills. */
        .mis-pedidos-filter-chip--all:not(.is-selected) {
            border-color: var(--color-primary-hover);
            color: var(--color-primary-hover-dark);
        }

        .mis-pedidos-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        /* Alinea el borde superior del panel de detalle (columna derecha) con el
           borde superior de la primera tarjeta de pedido (columna izquierda) --
           en desktop, la izquierda arranca más abajo por el título "Mis pedidos"
           + los pills de filtro, que no tienen equivalente en la columna derecha,
           así que compensamos con un margen igual al alto real de esos dos
           bloques + sus separaciones. */
        @media (min-width: 992px) {
            .mis-pedidos-detail-align {
                margin-top: 130px;
            }
        }

        /* Columna izquierda "pegada" al hacer scroll -- título + filtros + listado
           suben juntos como un solo bloque (mismo criterio que el resumen de
           checkout, .checkout-card.position-sticky): la columna padre sigue
           estirándose a la altura de la derecha (más alta), y este wrapper se
           queda fijo dentro de ese alto hasta que el scroll llega al final de esa
           columna, sin necesidad de JS. El título va DENTRO de este wrapper (no
           en su propio sticky aparte) para que no se desfase del resto del bloque
           al scrollear -- eso era lo que producía la superposición rara sobre el
           listado. Solo en desktop -- en mobile las columnas son pantallas
           separadas y nada de esto es sticky.
           top: 100px, no 20px -- el navbar (.custom-navbar) es sticky-top
           (layouts/app.blade.php) y se queda cubriendo la parte de arriba del
           viewport; con top:20px el sticky de acá se posicionaba a 20px del
           viewport, no de "debajo del navbar", y quedaba tapado por él. 100px
           ≈ alto real del navbar (padding 20px arriba/abajo + contenido ~42px)
           más un pequeño respiro. */
        @media (min-width: 992px) {
            .mis-pedidos-sticky-list {
                position: sticky;
                top: 100px;
            }
        }

        .mis-pedidos-order-item {
            display: block;
            width: 100%;
            text-align: left;
            background: #fff;
            border: 2px solid var(--color-border-subtle);
            border-radius: var(--radius-lg);
            padding: 1rem 1.75rem 1rem 1.25rem;
            cursor: pointer;
            transition: border-color .15s ease, background-color .15s ease;
        }

        .mis-pedidos-order-item:hover {
            border: 2px solid var(--color-border-box);
            background-color: rgba(var(--color-primary-rgb), 0.035);
        }

        /* La tarjeta seleccionada debe ser la que más destaque -- borde completo
           (4 lados) más grueso en color sólido de marca + un tinte de fondo casi
           imperceptible, para que el contraste contra las tarjetas inactivas sea
           evidente sin dejar de sentirse sutil (nada de bordes de un solo lado). */
        .mis-pedidos-order-item.is-active {
            border: 2px solid var(--color-primary);
            background-color: var(--color-bg-white);
        }

        .mis-pedidos-order-item.is-active .mis-pedidos-order-number {
            color: var(--color-primary);
        }

        /* Stack de miniaturas circulares (estilo "avatares superpuestos"): hasta 2
           fotos de producto. Si el pedido tiene más, en vez de una 3ra foto que
           el propio stack terminaba tapando a medias, se muestra un contador tipo
           badge (mismo criterio que .cart-badge del navbar) anclado a la esquina
           del stack -- así el número siempre queda completo y visible. */
        /* Ancho fijo (no depende de si hay 1 o 2 fotos) -- así el bloque de texto
           que sigue (código de pedido + fecha) arranca siempre en la misma
           coordenada X en todas las tarjetas, sin importar cuántos productos
           traiga cada pedido. */
        .mis-pedidos-order-thumbs {
            display: flex;
            flex-shrink: 0;
            position: relative;
            width: 52px;
            min-width: 52px;
        }

        .mis-pedidos-order-thumb {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            background: #fff;
        }

        .mis-pedidos-order-thumbs .mis-pedidos-order-thumb:not(:first-child) {
            margin-left: -28px;
        }

        /* Fondo gris suave para la 1ra foto -- es la única que queda 100% visible
           en el stack (la 2da queda parcialmente tapada por ella), así que si el
           producto tiene foto PNG transparente, sin esto se vería blanco sobre
           blanco (la tarjeta también es blanca). */
        .mis-pedidos-order-thumbs .mis-pedidos-order-thumb:first-child {
            background-color: #e9ecef;
        }

        /* Gris neutro a propósito -- es un contador informativo, no debe competir
           visualmente con el badge de estado ni con el borde teal de la tarjeta
           activa. z-index 15: por encima de la 2da foto (z-index 10) para
           sentarse SOBRE ella, pero por debajo de la 1ra (z-index 20) para
           seguir quedando detrás de esa. */
        .mis-pedidos-order-thumb-more {
            position: absolute;
            left: 40px;
            top: 2px;
            z-index: 15;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-full);
            border: 2px solid #fff;
            background-color: #6c757d;
            color: #fff;
            font-size: 0.55rem;
            font-weight: 400;
        }

        .mis-pedidos-back-btn {
            display: inline-flex;
            align-items: center;
            background: transparent;
            border: none;
            padding: 0;
            font-weight: 600;
            color: var(--color-primary);
        }

        .mis-pedidos-section-title {
            display: flex;
            align-items: center;
            font-weight: 500;
            font-size: var(--text-base);
            color: #2b170f;
            margin-bottom: 0.9rem;
        }

        .mis-pedidos-section-title i {
            color: var(--color-primary);
            font-size: var(--text-sm);
            margin-right: 0.5rem;
        }

        .mis-pedidos-divider {
            border-top: 1px solid var(--color-border-subtle);
            margin: 1.5rem 0;
        }

        /* Botón de copiar el código de pedido -- mismo color/tamaño/estilo que
           .btn-remove de /carrito (cart-component.blade.php): tono neutro, sin
           borde, mismo tinte de marca en hover. */
        .mis-pedidos-copy-btn {
            color: var(--color-text-muted);
            background: var(--color-bg-cream);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 10px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .mis-pedidos-copy-btn:hover {
            background: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        /* Chip cuadrado con el ícono del pedido, junto al número -- mismo criterio
           de tinte suave que .order-status-badge (fondo translúcido del color de
           marca + ícono sólido), inspirado en el ícono de encabezado del mockup. */
        .mis-pedidos-header-icon {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
            border-radius: var(--radius-md);
            font-size: var(--text-lg);
        }

        /* Sin "caja dentro de caja": estas secciones ya viven dentro de
           .mis-pedidos-card, así que no llevan fondo ni borde propio -- la
           separación entre secciones se resuelve solo con espacio en blanco
           (mb-5 en el markup), no con un recuadro visual adicional. */
        .mis-pedidos-tracker-box,
        .mis-pedidos-products-box {
            background-color: transparent;
            padding: 0;
        }

        /* Scroll SOLO en la lista de productos -- Subtotal/Envío/Promoción/Total
           viven fuera de este wrapper (ver markup más abajo) para quedar siempre
           visibles, sin que el usuario tenga que hacer scroll para verlos.
           Muestra 2 productos completos + la mitad del 3ro como affordance de que
           hay más para hacer scroll -- mismo criterio que .mis-pedidos-filter-chips
           más abajo: scrollbar oculto, el contenido parcialmente cortado es la señal
           de que se puede seguir desplazando, en vez de dejar la barra nativa
           visible. 220px ≈ 2 filas completas (60px de foto + pb-3 16px + borde 1px =
           77px de "caja" por fila, más mb-3 16px de separación entre filas) + la
           mitad de una 3ra fila. */
        .mis-pedidos-products-scroll {
            max-height: 220px;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }


        .mis-pedidos-products-scroll::-webkit-scrollbar {
            display: none;
        }

        /* Mismo criterio que .mis-pedidos-order-thumbs .mis-pedidos-order-thumb:first-child
           en el listado de pedidos -- si la foto del producto es un PNG
           transparente, sin esto se ve blanco sobre blanco (la tarjeta también
           es blanca). */
        .mis-pedidos-item-img {
            border-radius: var(--radius-md);
            object-fit: cover;
            background-color: #e9ecef;
        }

        /* "Mostrar más": mismo tratamiento que .btn-continue-shopping (cart-component.blade.php)
           -- botón secundario real (sin relleno ni borde), no un outline, para que no
           compita visualmente con "Volver a comprar" del panel de detalle. */
        .mis-pedidos-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: transparent;
            border: none;
            color: var(--color-primary);
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 15px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.2s ease;
        }

        .mis-pedidos-btn-secondary:hover {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        .mis-pedidos-btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: var(--btn-md-height);
            padding: 0 var(--btn-md-padding-x);
            border: 1.5px solid var(--color-primary);
            border-radius: var(--btn-md-radius);
            color: var(--color-primary);
            background: transparent;
            font-weight: 600;
            font-size: var(--btn-md-font-size);
            text-decoration: none;
            cursor: pointer;
            transition: background-color .15s ease, color .15s ease;
        }

        .mis-pedidos-btn-outline:hover {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        .mis-pedidos-btn-outline:disabled {
            opacity: .7;
            cursor: not-allowed;
        }

        .mis-pedidos-contact-link {
            font-size: var(--text-sm);
            color: #8a8072;
            text-decoration: underline;
        }

        .mis-pedidos-contact-link:hover {
            color: var(--color-primary);
        }

        .mis-pedidos-summary-total {
            padding-top: 0.9rem;
            margin-top: 0.4rem;
            border-top: 1px solid var(--color-border-subtle);
            font-size: var(--text-lg);
        }

        .mis-pedidos-item-name {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.3;
        }

        .mis-pedidos-item-name-col {
            flex: 1 1 0;
            min-width: 0;
        }

        .mis-pedidos-item-price {
            flex: 0 0 auto;
            min-width: 100px;
            justify-content: flex-end;
        }

        .mis-pedidos-item-arrow {
            flex-shrink: 0;
            font-size: var(--text-sm);
            color: #adb5bd;
            -webkit-text-stroke: 0.5px currentColor;
        }

        .mis-pedidos-payment-logo {
            width: 32px;
            height: 32px;
            object-fit: contain;
        }

        /* Tracker de estado: mismo markup/CSS que el Step 4 del checkout
           (resources/views/livewire/checkout.blade.php), reutilizado aquí para
           mostrar el progreso real del pedido seleccionado (con su status actual,
           no siempre "pending" como en la pantalla de éxito). */
        .order-tracker {
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .order-tracker-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.6rem;
            flex: 0 0 auto;
        }

        .order-tracker-node {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            background-color: #fff;
            border: 2px solid #ece4d6;
            color: #c2b7a3;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }

        .order-tracker-step.is-active .order-tracker-node {
            position: relative;
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-text-on-accent);
            box-shadow: 0 0 0 4px rgba(var(--color-primary-rgb), 0.12);
        }

        .order-tracker-step.is-active .order-tracker-node::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid var(--color-primary);
            animation: order-tracker-pulse 3.2s ease-out infinite;
        }

        @keyframes order-tracker-pulse {
            0% { transform: scale(1); opacity: .5; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        .order-tracker-step.is-done .order-tracker-node {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        .order-tracker-label {
            font-weight: 600;
            font-size: .82rem;
            color: #c2b7a3;
            text-align: center;
            white-space: nowrap;
        }

        .order-tracker-step.is-active .order-tracker-label,
        .order-tracker-step.is-done .order-tracker-label {
            color: #2b170f;
        }

        .order-tracker-line {
            flex: 0 1 28px;
            height: 2px;
            background-color: #ece4d6;
            margin: 20px 2px 0;
            min-width: 12px;
        }

        .order-tracker-line.is-done {
            background-color: var(--color-primary);
        }

        @media (max-width: 991.98px) {
            .order-tracker-label {
                font-size: .72rem;
            }
            .order-tracker-line {
                flex-basis: 16px;
            }
        }
    </style>

    <div class="container py-5">
        @if($orders->isEmpty() && $statusFilter === 'all')
        <div class="text-left mb-4">
            <h2 class="fw-bold" style="color: #2b170f;">Mis pedidos</h2>
        </div>
        <div class="mis-pedidos-card p-5 text-center mx-auto" style="max-width: 500px;">
            <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3 text-muted">inbox</span>
            <p class="text-muted mb-0">Todavía no tienes pedidos registrados.</p>
        </div>
        @else
        <div class="row g-4">
            {{-- Columna izquierda: título + filtros + listado, suben juntos como
                 un solo bloque sticky (ver .mis-pedidos-sticky-list) -- el título
                 vive acá adentro, no en su propio sticky aparte, para no
                 desfasarse del resto al scrollear. --}}
            <div class="col-lg-5 {{ $mobileView === 'detail' ? 'd-none d-lg-block' : '' }}">
                <div class="mis-pedidos-sticky-list">
                <div class="text-left mb-4">
                    <h2 class="fw-bold" style="color: #2b170f;">Mis pedidos</h2>
                </div>
                @php
                    $filtros = [
                        'all'        => 'Todos',
                        'pending'    => 'En revisión',
                        'processing' => 'En preparación',
                        'shipped'    => 'En camino',
                        'completed'  => 'Entregado',
                        'cancelled'  => 'Cancelado',
                    ];
                @endphp
                <div class="mis-pedidos-filter-chips mb-4">
                    @foreach($filtros as $value => $label)
                    <button type="button" wire:click="setFilter('{{ $value }}')" wire:key="filtro-{{ $value }}"
                        class="mis-pedidos-filter-chip {{ $statusFilter === $value ? 'is-selected' : '' }}">
                        {{ $label }}
                    </button>
                    @endforeach
                </div>

                @if($orders->isEmpty())
                <div class="mis-pedidos-card p-4 text-center text-muted">
                    No tienes pedidos con este estado.
                </div>
                @else
                <div class="mis-pedidos-list">
                    @foreach($orders as $order)
                    @php
                        $productosVisibles = $order->items->take(2);
                        $productosRestantes = max(0, $order->items->count() - 2);
                    @endphp
                    <button type="button" wire:click="selectOrder({{ $order->id }})" wire:key="pedido-{{ $order->id }}"
                        class="mis-pedidos-order-item {{ $selectedOrder && $selectedOrder->id === $order->id ? 'is-active' : '' }}">
                        <div class="d-flex align-items-center gap-3">
                            <div class="mis-pedidos-order-thumbs">
                                @foreach($productosVisibles as $itemVisible)
                                <img src="{{ $itemVisible->product?->image ? asset('storage/' . $itemVisible->product->image) : asset('images/producto-cafe.png') }}"
                                    alt="{{ $itemVisible->product?->name ?? 'Producto' }}" class="mis-pedidos-order-thumb"
                                    style="z-index: {{ 20 - ($loop->index * 10) }};">
                                @endforeach
                                @if($productosRestantes > 0)
                                <span class="mis-pedidos-order-thumb-more">+{{ $productosRestantes }}</span>
                                @endif
                            </div>
                            <div class="flex-grow-1" style="min-width: 0;">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="fw-semibold mis-pedidos-order-number" style="color: #2b170f;">{{ $order->number }}</span>
                                    <x-order-status-badge :status="$order->status" />
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">Realizado el {{ $order->created_at->locale('es')->isoFormat('D MMM YYYY') }}</span>
                                    <span class="fw-semibold" style="color: #2b170f;">S/ {{ number_format($order->total_price, 2) }}</span>
                                </div>
                            </div>
                            <span class="material-symbols-rounded material-symbols-filled ms-2 align-self-center mis-pedidos-item-arrow">chevron_right</span>
                        </div>
                    </button>
                    @endforeach
                </div>

                @if($hayMasPedidos)
                <button type="button" wire:click="mostrarMasPedidos" class="mis-pedidos-btn-secondary w-100 mt-3">
                    Mostrar más
                </button>
                @endif
                @endif
                </div>
            </div>

            {{-- Columna derecha: detalle del pedido seleccionado --}}
            <div class="col-lg-7 {{ $mobileView === 'list' ? 'd-none d-lg-block' : '' }}">
                @if($selectedOrder)
                @php
                    $order = $selectedOrder;
                    $subtotal = $order->items->sum(fn ($item) => $item->unit_price * $item->quantity);
                    // Bug real: antes esto asumía que TODA la diferencia entre
                    // (subtotal + envío) y total_price era la promoción de envío
                    // gratis -- si el pedido además tenía un cupón, su descuento
                    // quedaba escondido ADENTRO de este número y mostrado con la
                    // etiqueta de envío (o de plano no se mostraba si el cupón
                    // era mayor al envío). "discount_amount"/"coupon_code" ya se
                    // guardan aparte en el pedido (ver Checkout::guardarPedido()),
                    // así que el cupón se resta primero y lo que sobra es
                    // realmente solo la promo de envío.
                    $descuentoEnvio = max(0, ($subtotal + $order->shipping_price) - $order->discount_amount - $order->total_price);

                    $trackerStep = match($order->status) {
                        'pending' => 1, 'processing' => 2, 'shipped' => 3, 'completed' => 4,
                        default => 0, // cancelado u otro valor no contemplado en el tracker
                    };
                    $trackerSteps = [
                        1 => ['label' => 'En revisión', 'icon' => 'fa-clipboard-check'],
                        2 => ['label' => 'En preparación', 'icon' => 'fa-box-open'],
                        3 => ['label' => 'En camino', 'icon' => 'fa-truck'],
                        4 => ['label' => 'Entregado', 'icon' => 'fa-check-circle'],
                    ];

                    // Fallback para pedidos viejos cuyo payment_method ya no tiene un
                    // PaymentMethod real detrás (ver App\Models\PaymentMethod, gestionado
                    // desde Filament) -- si existe, se prefiere su logo/nombre actuales.
                    $metodoPagoLabels = ['yape' => 'Yape', 'plin' => 'Plin', 'bcp' => 'BCP', 'bbva' => 'BBVA'];
                    $metodoPagoRecord = \App\Models\PaymentMethod::where('code', $order->payment_method)->first();

                    $puntoRetiro = $order->delivery_type === 'retiro'
                        ? \App\Models\PickupPoint::find($order->pickup_point_key)
                        : null;

                    $horarioLabel = null;
                    if ($order->delivery_time_slot && str_contains($order->delivery_time_slot, '-')) {
                        [$horaInicio, $horaFin] = explode('-', $order->delivery_time_slot);
                        $horarioLabel = \Carbon\Carbon::createFromFormat('H:i', $horaInicio)->format('g:i a')
                            . ' - ' . \Carbon\Carbon::createFromFormat('H:i', $horaFin)->format('g:i a');
                    }
                @endphp

                <button type="button" wire:click="volverALista" class="mis-pedidos-back-btn d-lg-none mb-3">
                    <span class="material-symbols-rounded material-symbols-filled me-2">arrow_back</span> Volver a mis pedidos
                </button>

                <div class="mis-pedidos-card mis-pedidos-detail-align p-4 p-md-5">
                    <div class="d-flex justify-content-between align-items-start mb-4 gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="mis-pedidos-header-icon"><span class="material-symbols-rounded material-symbols-filled">inventory_2</span></span>
                            <div>
                                <div class="d-flex align-items-center gap-2" x-data="{ copied: false }">
                                    <h5 class="fw-bold mb-0" style="color: #2b170f;">{{ $order->number }}</h5>
                                    <button type="button" class="mis-pedidos-copy-btn" aria-label="Copiar código del pedido"
                                        @click="navigator.clipboard.writeText('{{ $order->number }}'); copied = true; setTimeout(() => copied = false, 1500)">
                                        <span class="material-symbols-rounded material-symbols-filled" x-show="copied" x-cloak>check</span>
                                        <x-icon-copy x-show="!copied" />
                                    </button>
                                </div>
                                <span class="text-muted small">Realizado el {{ $order->created_at->locale('es')->isoFormat('D MMM YYYY') }}</span>
                            </div>
                        </div>
                        {{-- El badge de estado solo se muestra aquí cuando NO hay tracker (ej.
                             pedido cancelado) -- si hay tracker, sería redundante mostrar el
                             mismo estado dos veces en el encabezado. --}}
                        @if($trackerStep === 0)
                        <x-order-status-badge :status="$order->status" />
                        @endif
                    </div>

                    @if($trackerStep > 0)
                    <p class="mis-pedidos-section-title mb-3">Seguimiento del pedido</p>
                    <div class="mis-pedidos-tracker-box mb-2">
                        <div class="order-tracker pb-2">
                            @foreach($trackerSteps as $n => $meta)
                            <div class="order-tracker-step {{ $trackerStep > $n ? 'is-done' : ($trackerStep === $n ? 'is-active' : '') }}">
                                <div class="order-tracker-node">
                                    <i class="fas {{ $trackerStep > $n ? 'fa-check' : $meta['icon'] }}"></i>
                                </div>
                                <span class="order-tracker-label">{{ $meta['label'] }}</span>
                            </div>
                            @if($n < 4)
                            <div class="order-tracker-line {{ $trackerStep > $n ? 'is-done' : '' }}"></div>
                            @endif
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <p class="mis-pedidos-section-title mb-3">Productos ({{ $order->items->count() }})</p>
                    <div class="mis-pedidos-products-box mb-5">
                        <div class="mis-pedidos-products-scroll">
                            @foreach($order->items as $item)
                            {{-- Sin border-bottom en el último: justo debajo va el
                                 .mis-pedidos-divider agregado entre la lista y el
                                 Subtotal, y las dos líneas juntas se veían dobles. --}}
                            <div class="mis-pedidos-product-row d-flex align-items-center mb-3 pb-3 {{ $loop->last ? '' : 'border-bottom' }}">
                                <div style="width: 60px; height: 60px; flex-shrink: 0;">
                                    <img src="{{ $item->product?->image ? asset('storage/' . $item->product->image) : asset('images/producto-cafe.png') }}"
                                        alt="{{ $item->product?->name ?? 'Producto' }}" class="mis-pedidos-item-img w-100 h-100">
                                </div>
                                <div class="ms-3 mis-pedidos-item-name-col">
                                    <x-truncate-tooltip :text="$item->product?->name ?? 'Producto no disponible'" class="mb-0 fw-semibold mis-pedidos-item-name" style="color: #2b170f;" />
                                    <small class="text-muted d-block" style="font-size: var(--text-sm);">
                                        @if($item->variant_name)
                                        {{ $item->variant_name }} &middot; Cant: {{ $item->quantity }} Und.
                                        @else
                                        Cant: {{ $item->quantity }} Und.
                                        @endif
                                    </small>
                                </div>
                                <span class="d-flex align-items-center gap-1 text-nowrap ms-2 mis-pedidos-item-price fw-semibold" style="color: #2b170f;">
                                    S/ {{ number_format($item->unit_price * $item->quantity, 2) }}
                                </span>
                            </div>
                            @endforeach
                        </div>

                        <div class="mis-pedidos-divider"></div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-medium" style="color: #2b170f;">S/ {{ number_format($subtotal, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Envío</span>
                            <span class="fw-medium" style="color: #2b170f;">{{ $order->shipping_price > 0 ? 'S/ ' . number_format($order->shipping_price, 2) : 'Gratis' }}</span>
                        </div>
                        @if($descuentoEnvio > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-success">Promoción de envío GRATUITO</span>
                            <span class="fw-medium text-success">-S/ {{ number_format($descuentoEnvio, 2) }}</span>
                        </div>
                        @endif
                        @if($order->discount_amount > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-success">Cupón "{{ $order->coupon_code }}"</span>
                            <span class="fw-medium text-success">-S/ {{ number_format($order->discount_amount, 2) }}</span>
                        </div>
                        @endif
                        <div class="mis-pedidos-summary-total d-flex justify-content-between">
                            <span class="fw-semibold" style="color: #2b170f;">Total pagado</span>
                            <span class="fw-bold" style="color: var(--color-primary);">S/ {{ number_format($order->total_price, 2) }}</span>
                        </div>
                    </div>

                    <div class="mis-pedidos-divider"></div>

                    <p class="mis-pedidos-section-title mb-3">{{ $order->delivery_type === 'retiro' ? 'Punto de retiro' : 'Dirección de entrega' }}</p>
                    @if($order->delivery_type === 'retiro')
                    <p class="mb-1 fw-semibold" style="color: #2b170f;">{{ $puntoRetiro->name ?? 'Punto de retiro' }}</p>
                    @if($puntoRetiro?->address)
                    <p class="mb-1 text-muted small">{{ $puntoRetiro->address }}</p>
                    @endif
                    @if($order->delivery_date)
                    <p class="mb-0 text-muted small">Disponible desde el {{ \Carbon\Carbon::parse($order->delivery_date)->format('d/m/Y') }}</p>
                    @endif
                    @else
                    <p class="mb-1 fw-semibold" style="color: #2b170f;">
                        {{ $order->shipping_address }}{{ $order->shipping_reference ? ', ' . $order->shipping_reference : '' }}
                    </p>
                    <p class="mb-1 text-muted small">
                        {{ collect([$order->shipping_district, $order->shipping_province, $order->shipping_department])->filter()->implode(', ') }}
                    </p>
                    @if($order->delivery_date)
                    <p class="mb-0 text-muted small">
                        Entrega programada para el {{ \Carbon\Carbon::parse($order->delivery_date)->format('d/m/Y') }}{{ $horarioLabel ? " de {$horarioLabel}" : '' }}
                    </p>
                    @endif
                    @endif

                    <div class="mis-pedidos-divider"></div>

                    <p class="mis-pedidos-section-title mb-3">Método de pago</p>
                    <div class="d-flex align-items-center gap-2">
                        @if($metodoPagoRecord?->logo)
                        <img src="{{ $metodoPagoRecord->logoUrl() }}" alt="{{ $metodoPagoRecord->name }}" class="mis-pedidos-payment-logo">
                        @elseif(file_exists(public_path("images/{$order->payment_method}-logo.png")))
                        <img src="{{ asset("images/{$order->payment_method}-logo.png") }}" alt="{{ $metodoPagoLabels[$order->payment_method] ?? $order->payment_method }}" class="mis-pedidos-payment-logo">
                        @endif
                        <span class="fw-semibold" style="color: #2b170f;">{{ $metodoPagoRecord->name ?? ($metodoPagoLabels[$order->payment_method] ?? $order->payment_method) }}</span>
                    </div>

                    <div class="mis-pedidos-divider"></div>

                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                        <button type="button" wire:click="volverAComprar" wire:loading.attr="disabled" wire:target="volverAComprar" class="mis-pedidos-btn-outline">
                            <span wire:loading.remove wire:target="volverAComprar">Volver a comprar</span>
                            <span wire:loading.flex wire:target="volverAComprar" class="align-items-center gap-2">
                                <span class="material-symbols-rounded icon-spin" aria-hidden="true">progress_activity</span> Agregando
                            </span>
                        </button>
                        <a href="https://wa.me/51993648437?text={{ urlencode('Hola, necesito ayuda con mi pedido #' . $order->number) }}" target="_blank" rel="noopener noreferrer" class="mis-pedidos-contact-link">¿Necesitas ayuda con este pedido? Contáctanos</a>
                    </div>
                </div>
                @else
                <div class="mis-pedidos-card mis-pedidos-detail-align p-5 text-center text-muted">
                    Selecciona un pedido para ver el detalle.
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>

    <div class="mis-pedidos-toast-wrap">
        <div x-show="showToast" x-cloak class="mis-pedidos-toast"
             x-transition:enter="mis-pedidos-toast-enter"
             x-transition:enter-start="mis-pedidos-toast-enter-start"
             x-transition:enter-end="mis-pedidos-toast-enter-end"
             x-transition:leave="mis-pedidos-toast-leave"
             x-transition:leave-start="mis-pedidos-toast-leave-start"
             x-transition:leave-end="mis-pedidos-toast-leave-end">
            <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">check_circle</span>
            <span x-text="toastMessage"></span>
        </div>
    </div>
</div>
