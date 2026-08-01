<div>
    <style>
        body {
            background-color: #fdfaf4;
        }

        .cart-container {
            padding-top: 3rem;
            padding-bottom: 5rem;
        }

        .cart-card {
            background: #fff;
            border: 1px solid #eee;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
        }

        .cart-item {
            border-bottom: 1px solid #f0f0f0;
            padding: 1rem 0;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-img-wrap {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            overflow: hidden;
            background-color: #f8f9fa;
            flex-shrink: 0;
        }

        .cart-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Botón de eliminar: tono neutro (nunca rojo -- invita al clic, justo lo
           contrario de lo que se quiere acá). Mismo tinte suave de marca que ya
           usa el resto del sitio para hover, no un color de alerta genérico. */
        .btn-remove {
            color: var(--color-text-muted);
            background: var(--color-bg-cream);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .btn-remove:hover {
            background: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        /* Marca fuera SOLO en /carrito -- sin tocar product-info-block.blade.php
           (componente compartido con /tienda). Los badges principales (Bloque 0)
           ya no se piden vía :show-principal-badges, y los secundarios (Bloque 3)
           reciben la relación vacía desde la vista (ver $productSinBadgesSecundarios
           más abajo) -- ninguno de los dos llega a pintarse, no hace falta CSS para
           esos dos. La marca (Bloque 1) es la única sin prop para desactivarla, así
           que se esconde por CSS acá, scoped a .cart-item-info (clase que solo
           existe en esta pantalla). */
        .cart-item-info .product-card-row-brand {
            display: none;
        }

        /* "Envío gratis": tercera línea de metadata, pegada bajo "Presentación: X"
           -- texto plano (sin cápsula/pill), no un badge. Solo se pinta (y solo
           entonces ocupa espacio) cuando el producto realmente califica -- NO
           reserva una altura fantasma cuando no aplica, para que el
           align-items-md-center que ya trae .cart-item centre la imagen contra
           el alto real del bloque de texto (2 o 3 líneas), mismo criterio que
           usa el drawer (.cart-drawer-item / .cart-drawer-item-info) para
           centrar su imagen contra nombre+variante+qty sin alturas fijas.
           margin-top: var(--spacing-sm) reproduce el mismo gap que
           .product-card-body usa entre sus bloques (Bloque 1.5 -> Bloque 3),
           ya que esta línea vive fuera del componente product-info-block.
           padding-left: 1rem replica el padding izquierdo de .p-3 (Bootstrap)
           que trae el div raíz de ese componente -- como este bloque es
           hermano, no hijo, de ese div, no lo hereda solo; sin esto el texto
           arranca en el borde de .cart-item-info en vez de alinear con
           "Presentación" y el nombre del producto. */
        .cart-item-shipping-badge {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: var(--spacing-sm);
            padding-left: 1rem;
            font-size: var(--text-xs);
            line-height: 1.3;
            color: var(--color-primary);
            font-weight: 500;
        }

        /* El Bloque 3 (badges secundarios) de product-info-block siempre llega
           vacío acá -- $productSinBadgesSecundarios le limpia la relación (ver
           más abajo) -- pero igual reserva 24px + el padding-bottom (p-3) del
           bloque, lo que dejaba a .cart-item-shipping-badge suelto y separado
           de "Presentación: X" en vez de pegado debajo. Se colapsa acá, scoped
           a /carrito, sin tocar product-info-block.blade.php (compartido con
           /tienda). */
        .cart-item-info .product-card-row-infobadges {
            display: none;
        }

        /* .product-card-body trae la clase Bootstrap .p-3 (padding: 1rem en los
           4 lados, !important -- ver public/css/bootstrap.min.css), pero acá solo
           hace falta el padding-left (separar el texto de la imagen); el padding-
           top empujaba el bloque de texto hacia abajo y lo desalineaba
           verticalmente contra la imagen, y el padding-right/bottom no cumplen
           ninguna función acá (la columna de cantidad/precio es un flex hermano
           aparte, separado por el gap-2 de .cart-item, no por este padding).
           !important necesario para ganarle al !important de .p-3 -- el
           selector, aunque más específico, no alcanza por sí solo. */
        .cart-item-info .product-card-body {
            padding: 0 !important;
            padding-left: 1rem !important;
        }

        /* Ancho fijo (no basado en contenido) para las 3 columnas de cada fila de
           /carrito, para que ninguna varíe de ancho entre filas según el
           contenido puntual de esa fila (ej. si tiene precio tachado o no).
           Imagen ya es fija (.cart-img-wrap, 80px); acá se fija también la
           columna de acciones (qty/precio/eliminar) y la de info toma
           "flex: 1 1 0" (basis 0, no auto) para repartirse siempre el mismo
           remanente. Solo desde el breakpoint md, que es donde .cart-item pasa
           de columna apilada a fila (flex-md-row) -- en mobile cada bloque ya
           ocupa el 100% del ancho apilado, sin este problema. */
        @media (min-width: 768px) {
            .cart-item-info {
                flex: 1 1 0;
                min-width: 0;
            }

            .cart-item-actions {
                flex: 0 0 260px;
            }
        }

        /* Botón "Continuar"/"Proceder al Pago": mismo estilo que su equivalente
           en el checkout (.btn-step-advance) -- pill, sin ícono, verde del proyecto,
           48px de alto, sin box-shadow, con estado de carga vía wire:loading. */
        .btn-step-advance {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 15px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .btn-step-advance:hover {
            background-color: var(--color-primary-dark);
            color: var(--color-text-on-accent);
        }

        .btn-step-advance:disabled {
            opacity: .75;
            cursor: not-allowed;
        }

        /* "Seguir comprando": botón secundario debajo de "Continuar" -- mismo alto/
           radio que .btn-step-advance para alinear el ritmo vertical del botón de
           arriba, pero sin relleno ni borde (secundario real, no un outline). */
        .btn-continue-shopping {
            background-color: transparent;
            border: none;
            color: var(--color-primary);
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 15px;
            margin-top: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.2s ease;
        }

        .btn-continue-shopping:hover {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        /* Alerta "envío gratis": mismo tinte suave de marca que ya se usa para
           estados de hover/selección (rgba de --color-primary-rgb a baja opacidad),
           nunca colores de alerta genéricos. Sin box-shadow. */
        .free-shipping-alert {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            border: 1px solid rgba(var(--color-primary-rgb), 0.3);
            border-radius: var(--radius-md);
            padding: 12px 14px;
            color: #2b170f;
            font-weight: 400;
            font-size: var(--text-xs);
        }

        .free-shipping-alert i {
            color: var(--color-primary);
            font-size: var(--text-xs);
        }

        /* line-height reducido: cuando el texto envuelve a 2 líneas, el
           line-height por defecto (~1.5) deja un espacio excesivo entre ellas. */
        .free-shipping-alert span {
            line-height: 1.25;
        }

        /* Solo la parte "envío gratis" del mensaje lleva peso -- el resto de la
           frase queda en 400 (heredado del contenedor). */
        .free-shipping-alert strong {
            font-weight: 500;
        }

        /* Alerta "todavía no aplica envío gratis": mutuamente excluyente con
           .free-shipping-alert (ver blade, if/else sobre $envioGratisAplica).
           Mismo tamaño/caja/ícono-a-la-izquierda que la de referencia, pero en
           escala de grises (fondo gris claro, ícono y texto negros) para que no
           compita visualmente con la alerta de "sí califica" -- a diferencia del
           drawer, acá esta alerta se mantiene, solo se le baja la intensidad. */
        .shipping-upsell-alert {
            background-color: #f2f2f2;
            border: 1px solid #dcdcdc;
            border-radius: var(--radius-md);
            padding: 12px 14px;
            color: #000;
            font-weight: 400;
            font-size: var(--text-xs);
        }

        .shipping-upsell-alert i {
            color: #000;
            font-size: var(--text-xs);
        }

        .shipping-upsell-alert span {
            line-height: 1.25;
        }

        .shipping-upsell-alert strong {
            font-weight: 500;
        }

        /* Timeline / stepper de las 4 etapas de compra */
        .checkout-timeline {
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .checkout-timeline-step {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex: 0 0 auto;
        }

        .checkout-timeline-node {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.95rem;
            background-color: #eee6d9;
            color: #a99a80;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .checkout-timeline-step.is-done .checkout-timeline-node {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        .checkout-timeline-step.is-active .checkout-timeline-node {
            background-color: var(--color-primary-hover);
            color: var(--color-text-on-accent);
        }

        .checkout-timeline-label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            color: #a99a80;
        }

        .checkout-timeline-step.is-done .checkout-timeline-label,
        .checkout-timeline-step.is-active .checkout-timeline-label {
            color: #2b170f;
        }

        .checkout-timeline-sub {
            display: block;
            font-size: 0.78rem;
            color: #a99a80;
        }

        .checkout-timeline-step.is-active .checkout-timeline-sub {
            color: var(--color-primary-hover);
        }

        .checkout-timeline-step.is-done .checkout-timeline-sub {
            color: var(--color-primary);
        }

        .checkout-timeline-line {
            flex: 0 1 80px;
            height: 2px;
            background-color: #eee6d9;
            margin: 0 0.75rem;
            align-self: center;
            min-width: 24px;
            transition: background-color 0.2s ease;
        }

        .checkout-timeline-line.is-done {
            background-color: var(--color-primary);
        }

        .checkout-timeline-step.is-clickable {
            cursor: pointer;
        }

        .checkout-timeline-step.is-clickable:hover .checkout-timeline-node {
            filter: brightness(0.92);
        }

        .checkout-timeline-step.is-clickable:hover .checkout-timeline-label {
            text-decoration: underline;
        }

        @media (max-width: 767px) {
            .checkout-timeline-label,
            .checkout-timeline-sub {
                display: none;
            }

            .checkout-timeline-line {
                flex-basis: 40px;
                margin: 0 0.4rem;
                min-width: 14px;
            }
        }
    </style>

    <div class="cart-container container">

        {{-- Timeline de las 3 etapas de compra. Encima del listado, no lo reemplaza.
             x-data espeja $step en el cliente: cuando el Checkout anidado (componente
             Livewire aparte) cambia de etapa internamente, avisa por el evento de
             navegador "checkout-stage-changed" -- el mismo instante en que su propio
             contenido ya se pintó como Step 3. Si esperáramos al round-trip del
             servidor para que CartComponent actualice $step (listener en
             CartComponent::onCheckoutStageChanged), el timeline se queda un tick
             completo atrás del contenido (bug reportado). Escuchando el evento acá
             en JS, ambos cambian en el mismo instante; el $step real del servidor
             llega poco después y siempre coincide, así que no se nota el re-render.

             wire:key atado a $step: Alpine preserva su x-data al hacer morph (para no
             resetear estado interno en cada render), así que sin esto el "step" local
             se quedaba pegado en el valor con el que se montó la primera vez y nunca
             se enteraba de cambios directos de $step que NO pasan por los eventos de
             arriba (ej. CartComponent::irAlCheckout/goToStep/onAuthUpdated, que tocan
             $step del propio componente en un solo request, sin componente anidado de
             por medio -- ese caso ya funcionaba bien antes de meter Alpine acá). Al
             cambiar la key, Livewire desmonta y remonta este div con el $step real del
             servidor en vez de reusar el Alpine viejo.

             $step === 4 (pantalla de éxito, ver Checkout::procesarPedido/order-placed)
             ya no tiene un nodo propio en el timeline -- se oculta el bloque entero en
             vez de mostrarlo, porque no hay una 4ta etapa que resaltar. --}}
        @if($step < 4)
        <div class="checkout-timeline mb-5"
             wire:key="checkout-timeline-{{ $step }}"
             x-data="{ step: {{ $step }} }"
             @checkout-stage-changed.window="step = $event.detail.stage === 'pago' ? 3 : 2"
             @order-placed.window="step = 4"
        >
            @php
                $timelineSteps = __('carrito.timeline');
            @endphp
            @foreach($timelineSteps as $n => $meta)
                <div
                    class="checkout-timeline-step"
                    :class="{
                        'is-done': step > {{ $n }},
                        'is-active': step === {{ $n }},
                        'is-clickable': step > {{ $n }} && step < 4
                    }"
                    x-on:click="if (step > {{ $n }} && step < 4) { $wire.goToStep({{ $n }}) }"
                    :role="(step > {{ $n }} && step < 4) ? 'button' : null"
                    :tabindex="(step > {{ $n }} && step < 4) ? 0 : null"
                >
                    <div class="checkout-timeline-node">
                        <i class="fas fa-check" x-show="step > {{ $n }}"></i>
                        <span x-show="step <= {{ $n }}">{{ $n }}</span>
                    </div>
                    <div class="checkout-timeline-text">
                        <span class="checkout-timeline-label">{{ $meta['label'] }}</span>
                        <small class="checkout-timeline-sub">{{ $meta['sub'] }}</small>
                    </div>
                </div>
                @unless($loop->last)
                    <div class="checkout-timeline-line" :class="{ 'is-done': step > {{ $n }} }"></div>
                @endunless
            @endforeach
        </div>
        @endif

        {{-- Skeleton: se conecta al estado de carga real del componente, PERO excluyendo
             updateQuantity -- ese ya tiene su propio spinner scoped en <x-cart-qty-pill>
             (wire:loading.flex ahí adentro, wire:target="updateQuantity(...), removeItem(...)"
             solo para esa fila). Sin este wire:target acá, cada + / - de cantidad repintaba
             la pantalla completa a skeleton (bug reportado) encima del spinner del pill, que
             ya alcanza como feedback. removeItem/clearCart/loadCart sí quedan (eliminar un
             ítem, vaciar carrito, o que se agregue algo desde otro componente mientras estás
             en /carrito), mismo patrón que /tienda -- este skeleton se queda en /carrito, así
             que sigue mostrando la forma de la lista de productos. irAlCheckout tiene su
             propio skeleton aparte (ver más abajo), porque esa acción SALE de /carrito hacia
             Entrega: mientras esa petición está en vuelo, $step acá todavía vale 1 (el
             servidor no respondió con el nuevo valor), así que si compartiera este mismo
             bloque se vería la forma de "lista de productos" en vez de la pantalla a la que
             en realidad se está navegando. --}}
        @if($step === 1)
        <div wire:loading.block wire:target="removeItem, clearCart, loadCart" class="cart-skeleton">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="skeleton mb-2" style="height: 28px; width: 220px;"></div>
                    <div class="skeleton" style="height: 14px; width: 320px;"></div>
                </div>
            </div>

            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="cart-card p-4">
                        @for ($i = 0; $i < 3; $i++)
                        <x-skeleton-cart-row />
                        @endfor
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="cart-card p-4">
                        <div class="skeleton mb-4" style="height: 22px; width: 120px;"></div>

                        <div class="d-flex justify-content-between mb-3">
                            <div class="skeleton" style="height: 14px; width: 70px;"></div>
                            <div class="skeleton" style="height: 14px; width: 70px;"></div>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <div class="skeleton" style="height: 14px; width: 60px;"></div>
                            <div class="skeleton" style="height: 14px; width: 110px;"></div>
                        </div>

                        <hr class="my-4" style="border-color: #e0d5c1;">

                        <div class="d-flex justify-content-between mb-4">
                            <div class="skeleton" style="height: 20px; width: 120px;"></div>
                            <div class="skeleton" style="height: 20px; width: 90px;"></div>
                        </div>

                        <div class="skeleton" style="height: 50px; width: 100%; border-radius: 12px;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Skeleton de la transición Carro -> Entrega ("Proceder al Pago"/"Continuar"):
             a diferencia del de arriba, este imita la forma real de la pantalla de Entrega
             (checkout.blade.php, stage 'entrega') -- título "Mi dirección" + recuadro con la
             grilla de 6 campos del formulario (Departamento/Provincia/Distrito/Celular/
             Calle/Número), y a la derecha "Resumen de compra" con el acordeón "Productos",
             Subtotal/Envío y el botón "Continuar" -- para no mostrar la forma de una lista
             de productos justo antes de aterrizar en un formulario de dirección. --}}
        <div wire:loading.block wire:target="irAlCheckout" class="cart-skeleton">
            <div class="row g-5 mb-4">
                <div class="col-lg-7">
                    <div class="skeleton" style="height: 28px; width: 220px;"></div>
                </div>
                <div class="col-lg-5">
                    <div class="skeleton" style="height: 28px; width: 180px;"></div>
                </div>
            </div>

            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="cart-card p-4">
                        <div class="skeleton mb-4" style="height: 20px; width: 200px;"></div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="skeleton" style="height: 48px; width: 100%; border-radius: 10px;"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="skeleton" style="height: 48px; width: 100%; border-radius: 10px;"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="skeleton" style="height: 48px; width: 100%; border-radius: 10px;"></div>
                            </div>
                            <div class="col-md-6">
                                <div class="skeleton" style="height: 48px; width: 100%; border-radius: 10px;"></div>
                            </div>
                            <div class="col-md-8">
                                <div class="skeleton" style="height: 48px; width: 100%; border-radius: 10px;"></div>
                            </div>
                            <div class="col-md-4">
                                <div class="skeleton" style="height: 48px; width: 100%; border-radius: 10px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="cart-card p-4">
                        <div class="d-flex justify-content-between mb-4">
                            <div class="skeleton" style="height: 16px; width: 120px;"></div>
                            <div class="skeleton" style="height: 16px; width: 60px;"></div>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <div class="skeleton" style="height: 14px; width: 70px;"></div>
                            <div class="skeleton" style="height: 14px; width: 70px;"></div>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <div class="skeleton" style="height: 14px; width: 60px;"></div>
                            <div class="skeleton" style="height: 14px; width: 60px;"></div>
                        </div>

                        <hr class="my-4" style="border-color: #e0d5c1;">

                        <div class="d-flex justify-content-between mb-4">
                            <div class="skeleton" style="height: 20px; width: 100px;"></div>
                            <div class="skeleton" style="height: 20px; width: 90px;"></div>
                        </div>

                        <div class="skeleton" style="height: 48px; width: 100%; border-radius: 999px;"></div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Contenido real: se oculta mientras haya una de las peticiones de arriba en curso
             (mismo wire:target que el skeleton -- updateQuantity queda afuera a propósito).
             Gateado a $step === 1: a partir de Entrega/Pago, este bloque (lista de items +
             botón "Proceder al Pago") se reemplaza por <livewire:checkout> -- el timeline y
             el cart-container que lo envuelven (arriba) SÍ siguen mostrándose en todas las
             etapas, ver comentario de checkout-timeline más arriba. --}}
        @if($step === 1)
        <div wire:loading.remove wire:target="removeItem, irAlCheckout, clearCart, loadCart" class="cart-real-content">
        @if($orphanNotice)
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-warning">{{ $orphanNotice }}</div>
            </div>
        </div>
        @endif

        {{-- Títulos fuera de los recuadros, mismo tratamiento que "Mi dirección" /
             "Resumen de compra" en el checkout (Step 2) -- ver checkout.blade.php. --}}
        <div class="row g-5 mb-4">
            <div class="{{ count($cartItems) > 0 ? 'col-lg-7' : 'col-12' }}">
                <h3 class="fw-bold" style="color: #2b170f;">{{ __('carrito.title') }}</h3>
            </div>
            @if(count($cartItems) > 0)
            <div class="col-lg-5">
                <h3 class="fw-semibold mb-0" style="color: #2b170f;">{{ __('carrito.summary_title') }}</h3>
            </div>
            @endif
        </div>

        <div class="row g-5">
            <div class="{{ count($cartItems) > 0 ? 'col-lg-7' : 'col-12' }}">
                <div class="cart-card p-4">
                    @forelse($cartItems as $item)
                    @php
                        // /carrito: NO reutiliza el componente badge-row acá (evitar
                        // tocarlo/romperlo de nuevo) -- solo importa si el producto tiene el badge real
                        // "Envío gratis" entre sus secundarios, para reusar su name real
                        // (texto plano acá, no el estilo pill de los badges secundarios).
                        $envioGratisBadge = $item['product']->secundarioBadges->first(
                            fn ($badge) => $badge->getTranslation('name', 'es') === 'Envío gratis'
                        );

                        // product-info-block.blade.php (componente compartido con /tienda,
                        // no se toca) no tiene prop para desactivar su Bloque 3 (badges
                        // secundarios) -- se le pasa un clon con esa relación ya vacía, así
                        // su propio "isNotEmpty()" evita que pinte nada ahí, en vez de
                        // ocultarlo por CSS y dejar el badge equivocado invisible pero
                        // presente en el HTML. .cart-item-shipping-badge (abajo) lo reemplaza.
                        $productSinBadgesSecundarios = (clone $item['product'])->setRelation('secundarioBadges', collect());
                    @endphp
                    <div class="cart-item d-flex flex-column flex-md-row align-items-md-center gap-2">
                        <div class="cart-img-wrap">
                            <img src="{{ asset($item['image'] ?? 'images/placeholder.png') }}" alt="{{ $item['name'] }}"
                                 onerror="this.onerror=null; this.removeAttribute('src');">
                        </div>

                        <div class="flex-grow-1 cart-item-info">
                            <x-product-info-block
                                :product="$productSinBadgesSecundarios"
                                :price-info="$item['price_info']"
                                :compact="true"
                                :hide-price="true"
                                :variant="$item['variant']"
                                :truncate-name="false"
                                :reserve-variant-row="true"
                            />

                            {{-- Reemplaza el Bloque 3 (badges informativos) del componente
                                 compartido, que no se pinta acá porque $productSinBadgesSecundarios
                                 recibe la relación ya vacía (ver arriba). Solo se pinta (ver CSS)
                                 cuando el producto realmente califica -- no reserva espacio vacío,
                                 así la imagen queda centrada contra el alto real del bloque. --}}
                            @if($envioGratisBadge)
                            <div class="cart-item-shipping-badge">
                                <span>{{ $envioGratisBadge->name }}</span>
                            </div>
                            @endif
                        </div>

                        <div class="d-flex align-items-center justify-content-between mt-3 mt-md-0 gap-4 cart-item-actions">
                            <x-cart-qty-pill :cart-id="$item['cart_id']" :qty="$item['qty']" />

                            <div class="text-start" style="min-width: 80px;">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="fw-semibold d-block" style="color: #2b170f;">S/ {{ number_format($item['subtotal'], 2) }}</span>
                                    @if($item['price_info']['original'])
                                    <span class="pd-badge discount-badge">-{{ \App\Models\Product::discountPercent($item['price_info']['original'], $item['price_info']['price']) }}%</span>
                                    @endif
                                </div>
                                @if($item['price_info']['original'])
                                <div class="product-card-row-oldprice d-flex align-items-center justify-content-start gap-1">
                                    <span class="product-card-old-price">S/ {{ number_format($item['price_info']['original'] * $item['qty'], 2) }}</span>
                                </div>
                                @endif
                            </div>

                            <button wire:click="removeItem('{{ $item['cart_id'] }}')" class="btn-remove" title="{{ __('carrito.remove_item') }}">
                                <x-icon-trash />
                            </button>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-basket fa-3x mb-3" style="color: #e0d5c1;"></i>
                        <h5 class="fw-semibold" style="color: #2b170f;">{{ __('carrito.empty_title') }}</h5>
                        <p class="text-muted">{{ __('carrito.empty_desc') }}</p>
                        <a href="{{ route('tienda') }}" class="btn btn-step-advance mt-3 px-4 d-inline-flex align-items-center justify-content-center">{{ __('carrito.discover_products') }}</a>
                    </div>
                    @endforelse

                </div>
            </div>

            @if(count($cartItems) > 0)
            <div class="col-lg-5">
                <div class="cart-card p-4 position-sticky" style="top: 100px;">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted" style="color: #2b170f;">{{ __('carrito.subtotal') }}</span>
                        <span class="fw-semibold" style="color: #2b170f;">S/ {{ number_format($cartTotal, 2) }}</span>
                    </div>

                    <hr class="my-4" style="border-color: #e0d5c1;">

                    <div class="d-flex justify-content-between mb-4">
                        <span class="fw-semibold" style="color: #2b170f; font-size: 16px;">{{ __('carrito.total') }}</span>
                        <span class="fw-bold" style="color: var(--color-primary); font-size: 16px;">S/ {{ number_format($cartTotal, 2) }}</span>
                    </div>

                    @if($envioGratisAplica)
                    <div class="free-shipping-alert d-flex align-items-center gap-2 mb-3">
                        <i class="fas fa-truck"></i>
                        <span>{!! __('carrito.free_shipping_alert') !!}</span>
                    </div>
                    @else
                    <div class="shipping-upsell-alert d-flex align-items-center gap-2 mb-3">
                        <i class="fas fa-info-circle"></i>
                        <span>{!! __('carrito.not_free_shipping_alert') !!}</span>
                    </div>
                    @endif

                    {{-- wire:loading.attr="disabled" lleva updateQuantity/removeItem además de
                         irAlCheckout -- así "Continuar" queda bloqueado también mientras el
                         +/- de cantidad de <x-cart-qty-pill> está en vuelo, no solo durante su
                         propia acción (evita avanzar a Entrega con un total que está a punto de
                         cambiar). Los dos <span> de abajo (texto <-> spinner) siguen scoped SOLO
                         a irAlCheckout -- no se quiere el spinner "Cargando..." cuando lo que
                         está pasando es una actualización de cantidad, solo el disabled. --}}
                    <button type="button" wire:click="irAlCheckout" wire:loading.attr="disabled" wire:target="irAlCheckout, updateQuantity, removeItem" class="btn btn-step-advance w-100 d-flex justify-content-center align-items-center gap-2">
                        <span wire:loading.remove wire:target="irAlCheckout">{{ $this->checkoutButtonLabel }}</span>
                        <span wire:loading wire:target="irAlCheckout"><i class="fas fa-spinner fa-spin"></i> Cargando...</span>
                    </button>

                    <a href="{{ route('tienda') }}" class="btn-continue-shopping w-100 d-flex justify-content-center align-items-center gap-2">
                        {{ __('carrito.continue_shopping') }}
                    </a>
                </div>
            </div>
            @endif
        </div>

        <x-slider-recommended
            title="{{ __('carrito.recommended_title') }}"
            :products="$recommendedProducts"
            :view-all-url="route('tienda')"
            :view-all-label="__('carrito.view_more')"
        />
        @else
        <livewire:checkout wire:key="checkout-flow" />
        @endif
        </div>
    </div>
</div>