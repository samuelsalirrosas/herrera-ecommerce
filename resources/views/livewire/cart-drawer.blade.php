<div x-data="{ show: false }"
     x-on:open-cart-drawer.window="show = true"
     x-on:keydown.escape.window="show = false"
     x-effect="document.documentElement.classList.toggle('cart-drawer-open', show)">
    <style>
        /* Overlay/panel se quedan siempre en el DOM (nunca ocultos con una condicional
           de Blade) para poder animar opacity/transform con una transición CSS normal
           en vez de que aparezcan de golpe -- mismo criterio que .variant-picker-overlay. */
        .cart-drawer-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .6);
            z-index: 1060;
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s ease;
        }

        .cart-drawer-overlay.is-open {
            opacity: 1;
            pointer-events: auto;
        }

        /* Mismo criterio que html.skeleton-loading (ver public/css/style.css,
           usado en el skeleton de Home): bloquea el scroll de la página de fondo
           mientras el panel está abierto. Se activa/desactiva vía x-effect en el
           x-data de más abajo, siguiendo a "show". */
        html.cart-drawer-open,
        html.cart-drawer-open body {
            overflow: hidden;
        }

        .cart-drawer-panel {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 1061;
            width: 100%;
            max-width: 420px;
            background-color: var(--color-modal-bg);
            display: flex;
            flex-direction: column;
            transform: translateX(100%);
            transition: transform .35s cubic-bezier(.25, .8, .25, 1);
        }

        .cart-drawer-panel.is-open {
            transform: translateX(0);
        }

        .cart-drawer-header {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: var(--spacing-lg) var(--spacing-lg) var(--spacing-md);
            border-bottom: 1px solid var(--color-border-subtle);
        }

        .cart-drawer-title {
            margin: 0;
            font-weight: 600;
            font-size: var(--text-lg);
            color: var(--color-text-main);
        }

        .cart-drawer-body {
            flex: 1 1 auto;
            overflow-y: auto;
            padding: 0 var(--spacing-lg);
        }

        /* Bloqueo de UI mientras se vacía el carrito (clearCart) -- sin skeleton
           a propósito: la lista sigue viéndose (a diferencia de refreshCart, que
           sí usa skeleton porque cambia de contenido) atenuada + no clickeable,
           ya que va a desaparecer entera en cuanto la petición resuelva. */
        .cart-drawer-body.is-clearing {
            opacity: .5;
            pointer-events: none;
        }

        /* align-items:center (vuelve de align-items:stretch/display:grid -- se
           probó una imagen que escalara dinámicamente al alto de la fila y se
           descartó ese enfoque a propósito: ahora TODAS las imágenes miden lo
           mismo, sin importar cuántas líneas tenga la info de esa fila, ver
           .cart-drawer-item-img). El ícono de eliminar y el precio/subtotal, en
           .cart-drawer-item-side con su propio align-self:stretch, siguen
           ocupando el alto completo de la fila igual que antes. */
        .cart-drawer-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            padding: var(--spacing-md) 0;
            border-bottom: 1px solid var(--color-border-subtle);
        }

        .cart-drawer-item:last-child {
            border-bottom: none;
        }

        .cart-drawer-item-img-link {
            display: block;
            flex-shrink: 0;
        }

        /* Tamaño fijo (no dinámico): todas las imágenes del drawer miden
           exactamente 81.6x81.6 -- el alto real que ocupa una fila de 3 líneas
           (nombre + presentación + qty), medido en DevTools -- tenga la fila 2 o
           3 líneas de info. Es un valor fijo a propósito (no `height:100%` ni
           `aspect-ratio` calculado desde la fila): ver .cart-drawer-item-info,
           que centra verticalmente su contenido cuando falta la línea de
           "Presentación" en vez de reservarle un hueco.
           background-color gris (no --color-bg-cream, que usa el resto del sitio
           para este mismo propósito -- ver product-detail/cart-component/
           checkout): se pidió gris acá para que se note detrás de imágenes con
           transparencia (PNG/SVG con fondo alpha). Mismo tono que .is-broken de
           abajo (derivado de --color-text-muted, no un hex nuevo fuera de la
           paleta). */
        .cart-drawer-item-img {
            display: block;
            width: 81.6px;
            height: 81.6px;
            border-radius: var(--radius-md);
            object-fit: cover;
            background-color: rgba(106, 106, 106, 0.15);
        }

        /* Placeholder cuando la imagen no cargó (404/archivo faltante) -- el
           onerror del <img> quita el src y agrega esta clase; sin src, el
           navegador no dibuja el ícono de "imagen rota", solo queda el fondo. Ya
           es el mismo gris que .cart-drawer-item-img de arriba (ver ese
           comentario) -- esta clase queda igual por claridad semántica (imagen
           rota vs. imagen transparente), aunque el color coincida. */
        .cart-drawer-item-img.is-broken {
            background-color: rgba(106, 106, 106, 0.15);
        }

        /* Nombre + presentación + quantity agrupados y compactos. gap chico +
           line-height ajustado en cada línea -- el line-height por defecto del
           texto agrega más aire visual que el gap del flex por sí solo.

           justify-content:center: cuando el producto NO tiene variante, la línea
           de "Presentación" simplemente no se renderiza (ver el condicional sobre
           $item['variant'] más abajo) -- no se le reserva un hueco vacío. Con la imagen ahora en
           tamaño fijo (ver .cart-drawer-item-img) la fila completa la sigue
           definiendo en alto la más alta del drawer, y este center evita que
           nombre+qty queden pegados arriba con un espacio muerto debajo. */
        .cart-drawer-item-info {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 8px;
        }

        .cart-drawer-item-name {
            font-weight: 600;
            font-size: var(--text-sm);
            line-height: 1.2;
            color: var(--color-text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cart-drawer-item-variant {
            font-size: var(--text-sm);
            line-height: 1.2;
            color: var(--color-text-muted);
        }

        /* Columna derecha: ícono de eliminar arriba, precio/subtotal abajo (a la
           altura del quantity) -- align-self:stretch para ocupar el alto completo
           de la fila pese a que el padre (.cart-drawer-item) centra verticalmente
           por defecto (align-items:center). */
        .cart-drawer-item-side {
            flex-shrink: 0;
            align-self: stretch;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-between;
        }

        /* flex column con gap 0 (no solo display:block) para que el precio y el
           tachado se lean como un solo bloque -- el line-height por defecto de
           cada línea, no un margin/gap explícito, es lo único que los separa. */
        .cart-drawer-item-price-block {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0;
            text-align: right;
        }

        .cart-drawer-item-subtotal {
            font-size: var(--text-sm);
            font-weight: 700;
            line-height: 1.2;
            color: #2b170f;;
        }

        .cart-drawer-item-oldprice {
            font-size: var(--text-xs);
            line-height: 1.2;
            color: var(--color-text-muted);
            text-decoration: line-through;
        }

        /* Ícono de eliminar: tono neutro (nunca rojo -- ese color invita al
           clic, justo lo contrario de lo que se quiere acá). Mismo tinte suave
           de marca que ya usa el resto del sitio para hover, no un color de
           alerta genérico. */
        .cart-drawer-remove-btn {
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border: none;
            background: transparent;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--color-text-muted);
            transition: background-color .15s ease, color .15s ease;
        }

        .cart-drawer-remove-btn:hover {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        .cart-drawer-empty {
            padding: var(--spacing-2xl) 0;
            text-align: center;
            color: var(--color-text-muted);
        }

        .cart-drawer-empty i,
        .cart-drawer-empty .material-symbols-rounded {
            font-size: 2.5rem;
            color: var(--color-border-subtle);
            margin-bottom: var(--spacing-md);
            display: block;
        }

        .cart-drawer-empty-title {
            font-weight: 600;
            color: var(--color-text-main);
        }

        .cart-drawer-empty-desc {
            font-weight: 400;
            color: var(--color-text-muted);
        }

        .cart-drawer-footer {
            flex: 0 0 auto;
            padding: var(--spacing-lg);
            border-top: 1px solid var(--color-border-subtle);
        }

        /* Subtotal (precios originales) y Descuento -- mismos renglones que el
           resumen de checkout (ver checkout.blade.php), pero en tono muted/success
           respectivamente para no competir visualmente con el Total de abajo. */
        .cart-drawer-subtotal-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: var(--spacing-sm);
        }

        .cart-drawer-subtotal-label,
        .cart-drawer-subtotal-amount {
            font-size: var(--text-sm);
            color: var(--color-text-muted);
        }

        .cart-drawer-discount-amount {
            font-size: var(--text-sm);
            font-weight: 600;
            color: var(--color-success, #198754);
        }

        .cart-drawer-total-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: var(--spacing-md);
        }

        .cart-drawer-total-label {
            font-weight: 600;
            font-size: var(--text-base);
            color: var(--color-text-main);
        }

        .cart-drawer-total-amount {
            font-weight: 700;
            font-size: var(--text-base);
            color: var(--color-primary);
        }

        /* Botón "Seguir comprando": mismo tratamiento que .btn-continue-shopping de
           /carrito (ver cart-component.blade.php) -- sin relleno ni borde, texto en
           verde de marca, hover con tinte suave del mismo color, misma altura (48px)
           que ese botón y que "Proceder al Pago" acá abajo. */
        .cart-drawer-btn-text {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 48px;
            padding: 0 var(--btn-md-padding-x);
            margin-top: var(--spacing-sm);
            border-radius: var(--btn-md-radius);
            border: none;
            background-color: transparent;
            color: var(--color-primary);
            font-weight: 600;
            font-size: var(--btn-md-font-size);
            transition: background-color .2s ease;
        }

        .cart-drawer-btn-text:hover {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        /* Botón "Proceder al Pago": mismo color y altura que .btn-step-advance de
           /carrito (botón "Continuar", ver cart-component.blade.php) -- mismo
           background-color, radio de pastilla y 48px de alto, no el estilo/altura
           que trae la clase Bootstrap ".btn" por defecto. */
        .cart-drawer-checkout-btn {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 15px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .cart-drawer-checkout-btn:hover {
            background-color: var(--color-primary-dark);
            color: var(--color-text-on-accent);
        }

        /* Estado de carga de "Proceder al Pago" -- mismo botón, mismo w-100/height, solo
           cambia el contenido interno (texto <-> spinner) y una atenuación sutil, sin
           sombras. pointer-events:none es la barrera real contra doble clic; el guard en
           @click de arriba es un respaldo por si el navegador dispara el click antes de
           que la clase alcance a aplicarse. */
        .cart-drawer-checkout-btn.is-loading {
            opacity: .75;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* Nota: NO usar la utilidad ".d-inline-flex" de Bootstrap acá -- es "!important"
           y le gana al "display:none" inline que pone x-show para ocultar este span,
           dejando el spinner y el texto normal visibles al mismo tiempo. */
        .cart-drawer-checkout-loading {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* Alerta "envío gratis": mismo tinte suave de marca que usa el resto del
           sitio para fondos "soft" (rgba de --color-primary-rgb a baja opacidad),
           nunca colores de alerta genéricos. Sin box-shadow. */
        .cart-drawer-free-shipping {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            margin-bottom: var(--spacing-md);
            padding: var(--spacing-sm) var(--spacing-md);
            background-color: rgba(var(--color-primary-rgb), 0.08);
            border: 1px solid rgba(var(--color-primary-rgb), 0.3);
            border-radius: var(--radius-md);
            color: var(--color-text-main);
            font-weight: 400;
            font-size: var(--text-xs);
        }

        .cart-drawer-free-shipping i {
            color: var(--color-primary);
            font-size: var(--text-sm);
        }

        /* line-height reducido: cuando el texto envuelve a 2 líneas, el
           line-height por defecto (~1.5) deja un espacio excesivo entre ellas. */
        .cart-drawer-free-shipping span {
            line-height: 1.25;
        }

        /* Solo la parte "envío gratis" del mensaje lleva peso -- el resto de la
           frase queda en 400 (heredado del contenedor). */
        .cart-drawer-free-shipping strong {
            font-weight: 600;
        }

    </style>

    <div class="cart-drawer-overlay" :class="{ 'is-open': show }" @click="show = false"></div>

    <aside class="cart-drawer-panel" :class="{ 'is-open': show }" role="dialog" aria-modal="true" aria-label="{{ __('carrito.title') }}">
        <div class="cart-drawer-header">
            <h5 class="cart-drawer-title">{{ __('carrito.drawer_title', ['count' => $totalUnits]) }}</h5>
            <div class="d-flex align-items-center gap-3">
                @if(count($cartItems) > 0)
                    <x-cart-clear-button />
                @endif
                <button type="button" class="icon-close-btn" @click="show = false" aria-label="{{ __('auth.close_aria') }}">
                    <x-icon-close aria-hidden="true" />
                </button>
            </div>
        </div>

        <div class="cart-drawer-body" wire:loading.class="is-clearing" wire:target="clearCart">
            {{-- refreshCart() (#[On('addToCart')]/updateCartQuantity/removeFromCart) es
                 lo que corre cuando OTRO componente (ej. ProductDetail, o
                 MisPedidos::volverAComprar) dispara esos eventos -- ese round-trip no es
                 instantáneo, y como el drawer ya se abrió (Alpine, sin esperar a
                 Livewire), sin este skeleton se veía vacío/con el contenido viejo por
                 unos milisegundos antes de refrescar. --}}
            <div wire:loading.remove wire:target="refreshCart">
                @forelse($cartItems as $item)
                    {{-- cart-swipe-row + x-data="cartSwipeToDelete()": mismo patrón de arrastrar
                             de derecha a izquierda que /carrito -- ver el comentario largo en
                             cart-component.blade.php y el detalle de dx/axis/snapTo/playDemo en el
                             Alpine.data global (layouts/app.blade.php). Soltar con el botón mostrado
                             del todo elimina directo; soltar a medio camino (botón todavía tapado en
                             parte) siempre rebota cerrado sin eliminar -- ver el callback que se le
                             pasa a onTouchEnd más abajo. Sin autoDemo acá (el drawer no tiene el
                             mecanismo 'out'/'partial' de /carrito -- solo tope de cantidad, ver
                             disable-increase abajo -- así que no hay alerta de stock que "enseñar" a
                             resolver arrastrando). --}}
                    <div class="cart-drawer-item cart-swipe-row" wire:key="cart-drawer-item-{{ $item['cart_id'] }}"
                        x-data="cartSwipeToDelete()" x-on:alpine:destroy="stopDemo()">
                        {{-- d-md-none: SOLO mobile -- en desktop el tacho sigue siendo el botón
                                 estático de siempre (.cart-drawer-remove-btn, ver más abajo). --}}
                        <button type="button" class="cart-swipe-delete-bg d-md-none"
                            @click.stop="close(); window.cartAnimarEliminarFila($el.closest('.cart-drawer-item'), 'cart-drawer-item-collapsing', () => $wire.removeItem('{{ $item['cart_id'] }}'))"
                            wire:loading.attr="disabled" wire:target="removeItem('{{ $item['cart_id'] }}'), clearCart"
                            title="{{ __('carrito.remove_item') }}">
                            <x-icon-trash />
                        </button>

                        <div class="cart-swipe-surface"
                            :class="{ 'is-snapping': snapping }"
                            :style="'transform: translateX(' + dx + 'px)'"
                            x-on:touchstart="onTouchStart($event)"
                            x-on:touchmove="onTouchMove($event)"
                            x-on:touchend="onTouchEnd($event, () => window.cartAnimarEliminarFila($el.closest('.cart-drawer-item'), 'cart-drawer-item-collapsing', () => $wire.removeItem('{{ $item['cart_id'] }}')))"
                            x-on:touchcancel="onTouchCancel()">
                        <a href="{{ route('product.show', $item['slug']) }}" class="cart-drawer-item-img-link">
                            <img class="cart-drawer-item-img" src="{{ asset($item['image']) }}" alt="{{ $item['name'] }}"
                                 onerror="this.onerror=null; this.removeAttribute('src'); this.classList.add('is-broken');">
                        </a>

                        <div class="cart-drawer-item-info">
                            <span class="cart-drawer-item-name">{{ $item['name'] }}</span>
                            @if($item['variant'])
                                <span class="cart-drawer-item-variant">{{ __('producto.variant_label', ['variant' => $item['variant']]) }}</span>
                            @endif

                            {{-- Quantity + precio en la MISMA fila, alineados -- mismo criterio
                                     que ".cart-item-mobile-price-row" en /carrito (ver
                                     cart-component.blade.php, pedido explícito de que el drawer
                                     siga ese mismo patrón). Wrapper SIEMPRE presente (el drawer no
                                     tiene el estado 'out' de /carrito, el pill nunca se omite acá) --
                                     en desktop no hace nada visible (la copia del precio de acá
                                     abajo trae "d-md-none", el precio real sigue viviendo en
                                     .cart-drawer-item-side, ver más abajo), así que el pill queda
                                     solo, igual que antes de este wrapper. En mobile, en cambio, esa
                                     copia SÍ se pinta y "ms-auto" la empuja al extremo derecho de la
                                     fila -- así el precio queda a la altura del quantity en vez de
                                     desalineado más abajo, en su propia columna (.cart-drawer-item-side,
                                     ahora oculta del todo en mobile, ver ese comentario). --}}
                            <div class="d-flex align-items-center cart-drawer-item-mobile-price-row">
                                {{-- disable-increase: tope real de esta línea (ver
                                         CartDrawer::$stockCaps/loadCart()) -- mismo criterio que
                                         CartComponent ya usa en /carrito, acá sin el resto del
                                         mecanismo 'out'/'partial' (el drawer no resuelve un carrito
                                         sin stock, solo evita que el "+" pida más de lo que hay). --}}
                                <x-cart-qty-pill :cart-id="$item['cart_id']" :qty="$item['qty']"
                                    :disable-increase="isset($stockCaps[$item['cart_id']]) && $item['qty'] >= $stockCaps[$item['cart_id']]" />

                                <div class="cart-drawer-item-price-block ms-auto d-md-none">
                                    @if($item['original_subtotal'])
                                        <span class="cart-drawer-item-oldprice">S/ {{ number_format($item['original_subtotal'], 2) }}</span>
                                    @endif
                                    <span class="cart-drawer-item-subtotal">S/ {{ number_format($item['subtotal'], 2) }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- d-none d-md-flex acá (no solo en el tacho de adentro, ver más abajo):
                                 en mobile esta columna entera se apaga -- el tacho ya lo reemplaza el
                                 panel revelado por swipe (.cart-swipe-delete-bg, ver más arriba) y el
                                 precio ya lo reemplaza la copia de arriba, junto al quantity (pedido
                                 explícito, ver el comentario de ".cart-drawer-item-mobile-price-row").
                                 En desktop se mantiene exactamente igual que antes: tacho estático
                                 arriba, precio abajo. --}}
                        <div class="cart-drawer-item-side d-none d-md-flex">
                            {{-- Efecto de Desvanecimiento (Fade-Out) + Recálculo Post-Animación
                                     (ver cartAnimarEliminarFila() en el <script> del final de este
                                     archivo, misma función que ya usa cart-component.blade.php) --
                                     antes disparaba wire:click="removeItem(...)" directo; ahora anima
                                     PRIMERO (fila entera, fade + colapso de alto) y RECIÉN DESPUÉS
                                     llama a $wire.removeItem() -- el subtotal del footer del drawer
                                     solo cambia una vez que la fila ya terminó de desaparecer. --}}
                            <button type="button"
                                @click.prevent="window.cartAnimarEliminarFila($el.closest('.cart-drawer-item'), 'cart-drawer-item-collapsing', () => $wire.removeItem('{{ $item['cart_id'] }}'))"
                                wire:loading.attr="disabled" wire:target="removeItem('{{ $item['cart_id'] }}'), clearCart"
                                class="cart-drawer-remove-btn" title="{{ __('carrito.remove_item') }}">
                                <x-icon-trash />
                            </button>

                            <div class="cart-drawer-item-price-block">
                                @if($item['original_subtotal'])
                                    <span class="cart-drawer-item-oldprice">S/ {{ number_format($item['original_subtotal'], 2) }}</span>
                                @endif
                                <span class="cart-drawer-item-subtotal">S/ {{ number_format($item['subtotal'], 2) }}</span>
                            </div>
                        </div>
                        {{-- Cierra .cart-swipe-surface (abierto antes de .cart-drawer-item-img-link, más arriba) --}}
                        </div>
                    </div>
                @empty
                    <div class="cart-drawer-empty">
                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">shopping_basket</span>
                        <p class="mb-1 cart-drawer-empty-title">{{ __('carrito.empty_title') }}</p>
                        <p class="mb-0 cart-drawer-empty-desc">{{ __('carrito.empty_desc') }}</p>
                    </div>
                @endforelse
            </div>

            <div wire:loading.block wire:target="refreshCart" class="cart-drawer-skeleton">
                @for ($i = 0; $i < 3; $i++)
                <div class="cart-drawer-item">
                    <div class="cart-drawer-item-img-link">
                        <div class="skeleton cart-drawer-item-img"></div>
                    </div>
                    <div class="cart-drawer-item-info">
                        <div class="skeleton" style="height: 14px; width: 75%;"></div>
                        <div class="skeleton" style="height: 12px; width: 40%;"></div>
                    </div>
                    <div class="cart-drawer-item-side">
                        <div class="skeleton" style="height: 14px; width: 50px;"></div>
                    </div>
                </div>
                @endfor
            </div>
        </div>

        <div class="cart-drawer-footer">
            @if(count($cartItems) > 0)
                <div class="cart-drawer-subtotal-row">
                    <span class="cart-drawer-subtotal-label">{{ __('carrito.subtotal') }}</span>
                    <span class="cart-drawer-subtotal-amount">S/ {{ number_format($originalTotal, 2) }}</span>
                </div>

                @if($discountTotal > 0)
                    <div class="cart-drawer-subtotal-row">
                        <span class="cart-drawer-subtotal-label">{{ __('carrito.discount') }}</span>
                        <span class="cart-drawer-discount-amount">-S/ {{ number_format($discountTotal, 2) }}</span>
                    </div>
                @endif

                <div class="cart-drawer-total-row">
                    <span class="cart-drawer-total-label">{{ __('carrito.total') }}</span>
                    <span class="cart-drawer-total-amount">S/ {{ number_format($cartTotal, 2) }}</span>
                </div>

                @if($envioGratisAplica)
                    <div class="cart-drawer-free-shipping">
                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">local_shipping</span>
                        <span>{!! __('carrito.free_shipping_alert') !!}</span>
                    </div>
                @endif

                {{-- wire:loading.class reusa el mismo .is-loading que ya activa el guard
                     "checkingOut" de Alpine (pointer-events:none, cursor:not-allowed, opacity) --
                     mientras un +/- de cantidad (<x-cart-qty-pill>), un eliminar o un vaciado
                     completo están en vuelo, este link queda bloqueado igual que cuando ya se
                     hizo clic en él, para no navegar a /carrito con un total que está a punto de
                     cambiar (o a punto de desaparecer, si es un vaciado). --}}
                <a href="{{ route('cart.index') }}"
                   class="btn cart-drawer-checkout-btn w-100 d-flex justify-content-center align-items-center"
                   x-data="{ checkingOut: false }"
                   :class="{ 'is-loading': checkingOut }"
                   :aria-disabled="checkingOut ? 'true' : 'false'"
                   wire:loading.class="is-loading" wire:target="updateQuantity, removeItem, clearCart"
                   @click="
                        if (checkingOut) { $event.preventDefault(); return; }
                        checkingOut = true;
                        // Salvavidas: si por lo que sea la navegación nunca ocurre (bloqueada,
                        // error de red), el botón no debe quedar deshabilitado para siempre.
                        setTimeout(() => checkingOut = false, 10000);
                   ">
                    <span x-show="!checkingOut">{{ __('carrito.checkout_button_go_to_cart') }}</span>
                    <span x-show="checkingOut" x-cloak class="cart-drawer-checkout-loading">
                        <span class="material-symbols-rounded icon-spin" aria-hidden="true">progress_activity</span>{{ __('carrito.checkout_button_processing') }}
                    </span>
                </a>
            @endif

            {{-- Carrito vacío: "Carrito Vacío" (deshabilitado) desaparece y este link pasa a
                 ser el CTA principal (mismo estilo que "Ir al carrito" de arriba), con el
                 texto "Descubrir productos" -- con productos, se mantiene como link
                 secundario de texto "Seguir comprando", igual que antes. --}}
            <a href="{{ route('tienda') }}"
               class="{{ count($cartItems) > 0 ? 'cart-drawer-btn-text text-decoration-none' : 'btn cart-drawer-checkout-btn w-100 d-flex justify-content-center align-items-center' }}"
               @click="show = false">
                {{ count($cartItems) > 0 ? __('carrito.continue_shopping') : __('carrito.discover_products') }}
            </a>
        </div>
    </aside>
</div>

{{-- @script/@endscript (Livewire 3), no un <script> plano -- ver la nota larga
     en checkout.blade.php sobre por qué: este componente vive como singleton
     en layouts/app.blade.php (presente en TODA página), así que un <script>
     plano probablemente ejecutaría igual en el primer load, pero @script es
     la forma defensiva ya establecida en el proyecto para este tipo de bloque,
     sin depender de cómo termine montándose. window.cartAnimarEliminarFila:
     misma función que ya define cart-component.blade.php (Efecto de
     Desvanecimiento + Recálculo Post-Animación del tacho de eliminar) -- se
     redefine acá también en vez de asumir un orden de carga entre los 2
     archivos, ya que ambos pueden estar presentes en la misma página
     (/carrito, drawer + Step 1) y cualquiera de los 2 puede terminar de
     montarse primero. --}}
@script
<script>
    window.cartAnimarEliminarFila = function (fila, collapseClass, callback) {
        if (!fila) {
            callback();
            return;
        }

        fila.style.maxHeight = fila.offsetHeight + 'px';
        fila.offsetHeight;
        requestAnimationFrame(() => fila.classList.add(collapseClass));

        // 400ms == duración real de la transición de .cart-item-row-collapsing/
        // .cart-drawer-item-collapsing en style.css.
        setTimeout(callback, 400);
    };
</script>
@endscript
