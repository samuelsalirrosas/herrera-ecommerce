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
            background: var(--color-bg-white);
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
           El padding-left que antes vivía acá (duplicando el mismo "1rem" que
           .cart-item-info .product-card-body) ahora lo pone .cart-item-info-inner
           una sola vez para todos sus hijos (título, esta línea, alerta de stock,
           "Avisarme") -- ver ese selector y el resto de este bloque en style.css. */
        .cart-item-shipping-badge {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: var(--spacing-sm);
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
           4 lados, !important -- ver public/css/bootstrap.min.css); se anula
           completa acá (ya no solo el padding-left, ver arriba) porque ahora
           .cart-item-info-inner (style.css) es el único dueño del padding-left
           que separa el texto de la imagen -- si esta regla conservara su
           propio padding-left, el título quedaría con el doble (el de acá +
           el del wrapper) y ya no alinearía con sus hermanos. !important
           necesario para ganarle al !important de .p-3. */
        .cart-item-info .product-card-body {
            padding: 0 !important;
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

        /* Precio con descuento de la fila -- white-space:nowrap para que "S/" y el
           monto nunca se partan en 2 líneas dentro de .text-start (min-width:80px
           es angosto y, sin esto, el navegador puede cortar justo en el espacio
           entre "S/" y el número). Reemplaza el "fw-semibold d-block" + color
           inline que tenía antes este span -- mismo color, ahora en la clase. */
        .cart-item-price {
            display: block;
            font-weight: 700;
            color: #2b170f;
            white-space: nowrap;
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
            @order-placed.window="step = 4">
            @php
            $timelineSteps = __('carrito.timeline');
            @endphp
            @foreach($timelineSteps as $n => $meta)
            @php
            $stepEsDone = $step > $n;
            $stepEsActive = $step === $n;
            $stepEsClickable = $stepEsDone && $step < 4;
                @endphp
                {{-- class estática (además del :class de Alpine, que sigue igual abajo): mismo
                     motivo que el style inline de más abajo -- en cada remount forzado por
                     wire:key el HTML llega recién insertado y Alpine todavía no corrió su
                     binding, así que sin esto el círculo se pinta sin color "hecho" un
                     instante (bug reportado: el check ya se ve, pero el círculo no está
                     verde). Object syntax de Alpine (":class" con {..}) solo prende/apaga
                     ESTAS clases puntuales sin tocar el resto, así que conviven sin pisarse. --}}
                <div
                class="checkout-timeline-step {{ $stepEsDone ? 'is-done' : ($stepEsActive ? 'is-active' : '') }} {{ $stepEsClickable ? 'is-clickable' : '' }}"
                :class="{
                        'is-done': step > {{ $n }},
                        'is-active': step === {{ $n }},
                        'is-clickable': step > {{ $n }} && step < 4
                    }"
                x-on:click="if (step > {{ $n }} && step < 4) { $wire.goToStep({{ $n }}) }"
                :role="(step > {{ $n }} && step < 4) ? 'button' : null"
                :tabindex="(step > {{ $n }} && step < 4) ? 0 : null">
                {{-- style inline calculado con el $step del servidor (no el de Alpine): en cada
                         remount forzado por wire:key (ver comentario arriba) el HTML llega recién
                         insertado y Alpine todavía no corrió x-show sobre él -- sin este style ambos
                         nodos (check y número) se pintan visibles un instante hasta que Alpine hidrata,
                         superpuestos en el mismo círculo (bug reportado). Con el estado inicial ya
                         resuelto en el propio HTML, no hay nada que ocultar en ese primer paint; x-show
                         toma el control después normalmente. --}}
                <div class="checkout-timeline-node">
                    <i class="fas fa-check" x-show="step > {{ $n }}" @if($step <= $n) style="display: none;" @endif></i>
                    <span x-show="step <= {{ $n }}" @if($step > $n) style="display: none;" @endif>{{ $n }}</span>
                </div>
                <div class="checkout-timeline-text">
                    <span class="checkout-timeline-label">{{ $meta['label'] }}</span>
                    <small class="checkout-timeline-sub">{{ $meta['sub'] }}</small>
                </div>
    </div>
    @unless($loop->last)
    <div class="checkout-timeline-line {{ $stepEsDone ? 'is-done' : '' }}" :class="{ 'is-done': step > {{ $n }} }"></div>
    @endunless
    @endforeach
</div>
@endif

{{-- Skeleton: se conecta al estado de carga real del componente, PERO excluyendo
             updateQuantity -- ese ya tiene su propio spinner scoped en <x-cart-qty-pill>
             (wire:loading.flex ahí adentro, wire:target="updateQuantity(...), removeItem(...)"
             solo para esa fila). Sin este wire:target acá, cada + / - de cantidad repintaba
             la pantalla completa a skeleton (bug reportado) encima del spinner del pill, que
             ya alcanza como feedback. TAMPOCO incluye removeItem (bug reportado aparte: el
             cliente perdía de vista el resto de su carrito detrás del skeleton entero solo
             por eliminar UNA fila) -- ahora esa acción tiene su propio Efecto de
             Desvanecimiento + Recálculo Post-Animación (ver animarEliminarFilaCarrito() en
             el <script> del final de este archivo), así que ya no necesita, ni debe, tapar
             la pantalla completa. clearCart/loadCart sí quedan (vaciar TODO el carrito de una
             sola vez sí justifica el repintado completo, y loadCart cubre que se agregue algo
             desde otro componente mientras estás en /carrito), mismo patrón que /tienda --
             este skeleton se queda en /carrito, así que sigue mostrando la forma de la lista
             de productos. irAlCheckout NO usa este ni ningún otro skeleton de pantalla completa
             (bug reportado: el cliente perdía de vista los productos que estaba comprando justo
             al hacer clic en "Continuar") -- el propio botón ya tiene su spinner + "Cargando..."
             scoped (ver wire:loading/wire:loading.remove wire:target="irAlCheckout" en los 2
             <span> del botón, mismo criterio que el "Continuar" de Entregar -> Pago en
             checkout.blade.php), así que alcanza como feedback sin tapar el resto de la
             pantalla. --}}
@if($step === 1)
<div wire:loading.block wire:target="clearCart, loadCart" class="cart-skeleton">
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

@endif

{{-- Contenido real: se oculta mientras haya una de las peticiones de arriba en curso
             (mismo wire:target que el skeleton -- updateQuantity, removeItem e irAlCheckout
             quedan afuera a propósito: los primeros 2 tienen su propio feedback scoped -ver
             el bloque del skeleton más arriba y cartAnimarEliminarFila()-, e irAlCheckout ya
             no tiene ningún skeleton de pantalla completa que lo justifique -bug reportado,
             ver el comentario del botón "Continuar" más abajo-, así que este bloque debe
             seguir visible mientras esa petición está en vuelo). Gateado a $step === 1: a
             partir de Entrega/Pago, este bloque (lista de items + botón "Proceder al Pago")
             se reemplaza por <livewire:checkout> -- el timeline y el cart-container que lo
             envuelven (arriba) SÍ siguen mostrándose en todas las etapas, ver comentario de
             checkout-timeline más arriba. --}}
@if($step === 1)
<div wire:loading.remove wire:target="clearCart, loadCart" class="cart-real-content">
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
        <div class="col-lg-5 d-flex align-items-center justify-content-between"
            {{-- Este bloque entero vive dentro de @if($step === 1) (ver más arriba) --
                     a diferencia del mismo header en checkout.blade.php, acá NO hace falta
                     un wire:key especial para forzar el remount al volver de Entrega/Pago:
                     ese @if($step === 1) ya saca el nodo del DOM por completo mientras el
                     cliente está en otro step, así que cuando vuelve a aparecer es una
                     inserción nueva (Alpine arranca de cero, con reservationSeconds recién
                     calculado del lado del servidor) en vez de un morph sobre un nodo vivo. --}}
            x-data="{
                reservationSeconds: {{ $this->stockReservationSecondsRemaining() }},
                reservationInterval: null,
                // mm:ss, nunca negativo -- al llegar a 0 el interval se limpia solo (ver
                // x-init) y el label se queda fijo en 00:00 en vez de seguir a -1, -2...
                reservationLabel() {
                    const total = Math.max(0, this.reservationSeconds);
                    const minutos = Math.floor(total / 60).toString().padStart(2, '0');
                    const segundos = (total % 60).toString().padStart(2, '0');
                    return minutos + ':' + segundos;
                }
            }"
            x-init="reservationInterval = setInterval(() => {
                if (reservationSeconds > 0) {
                    reservationSeconds--;
                } else {
                    clearInterval(reservationInterval);
                }
            }, 1000);"
            {{-- Solo por prolijidad: ver el mismo cleanup en checkout.blade.php. --}}
            x-on:alpine:destroy.window="clearInterval(reservationInterval)">
            <h3 class="fw-semibold mb-0" style="color: #2b170f;">{{ __('carrito.summary_title') }}</h3>

            {{-- Solo si ya existe un hold activo de ESTA sesión (ver
                     CartComponent::stockReservationSecondsRemaining()) -- recién existe
                     después de haber hecho clic en "Ir a pagar" al menos una vez y haber
                     vuelto acá (ver activarReservaInicial()); en la primera visita a
                     /carrito, antes de ese clic, todavía no hay nada que contar. Misma
                     etiqueta/clases que en checkout.blade.php (Entrega/Pago) -- un solo
                     lugar visual en los 3 steps. --}}
            @if($this->stockReservationSecondsRemaining() > 0)
            <span class="checkout-reservation-timer" title="El inventario queda apartado por este tiempo mientras completas la compra">
                <span class="checkout-reservation-timer-label">Stock reservado por:</span>
                <span class="checkout-reservation-timer-value" x-text="reservationLabel()">{{ sprintf('%02d:%02d', intdiv($this->stockReservationSecondsRemaining(), 60), $this->stockReservationSecondsRemaining() % 60) }}</span>
            </span>
            @endif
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

                // Chequeo suave de stock (ver CartComponent::$stockIssues/loadCart()).
                // 'out': sin stock en ningún punto de venta -- no hay cantidad que
                // ofrecer, la fila entera se pinta apagada/informativa (ver CSS
                // .cart-item-out-of-stock) y ya vive al final de $cartItems (loadCart()
                // la movió ahí). 'partial': queda menos de lo pedido -- loadCart() ya
                // bajó $item['qty'] al máximo real, acá solo queda avisarlo.
                $issue = $stockIssues[$item['cart_id']] ?? null;
                $isOutOfStock = $issue && $issue['status'] === 'out';
                $isPartialStock = $issue && $issue['status'] === 'partial';
                @endphp

                {{-- Subtítulo que separa los ítems sin stock del resto -- se inserta
                         justo antes del primero (loadCart() ya los agrupó al final de
                         $cartItems, así que este cart_id es siempre el primero de ese
                         grupo). Solo texto muted + una línea divisoria neutra (no un
                         acento de un solo lado -- ver convención del proyecto), nunca
                         compite visualmente con el título "Carrito de compras" de arriba. --}}
                @if($item['cart_id'] === $firstOutOfStockCartId)
                <div class="cart-unavailable-divider">
                    <span>{{ __('carrito.unavailable_section_title') }}</span>
                </div>
                @endif

                {{-- wire:key estable (antes no tenía): sin esto, morphdom puede confundir
                         filas al quitar una del medio de la lista -- mismo motivo que ya
                         documentó checkout.blade.php para su propio acordeón "Productos (N)". --}}
                <div class="cart-item d-flex flex-column flex-md-row align-items-md-center gap-2 {{ $isOutOfStock ? 'cart-item-out-of-stock' : '' }}"
                    wire:key="cart-item-{{ $item['cart_id'] }}">
                    <div class="cart-img-wrap">
                        <img src="{{ asset($item['image'] ?? 'images/placeholder.png') }}" alt="{{ $item['name'] }}"
                            onerror="this.onerror=null; this.removeAttribute('src');">
                    </div>

                    <div class="flex-grow-1 cart-item-info">
                        {{-- Envuelve TODO el contenido de texto de la fila (título, "Envío
                                 gratis", alerta de stock, "Avisarme") en un único contenedor que
                                 es el dueño exclusivo del padding-left que los alinea con el borde
                                 izquierdo real del título -- antes ese padding-left vivía dentro del
                                 componente product-info-block (.cart-item-info .product-card-body,
                                 ver el bloque style inline de arriba) y cada bloque HERMANO de ese
                                 componente tenía que copiar el mismo "1rem" a mano en su propia regla (ej.
                                 .cart-item-shipping-badge lo hacía así). La alerta de stock y
                                 "Avisarme" nunca tuvieron esa copia -- nacían pegadas al borde
                                 izquierdo de .cart-item-info, corridas respecto al título. Con este
                                 wrapper como única fuente del padding-left (ver
                                 .cart-item-info-inner en style.css) y .product-card-body ya sin el
                                 suyo (ver arriba), el título y sus hermanos quedan alineados sin
                                 duplicar el valor en cada selector nuevo. --}}
                        <div class="cart-item-info-inner">
                            <x-product-info-block
                                :product="$productSinBadgesSecundarios"
                                :price-info="$item['price_info']"
                                :compact="true"
                                :hide-price="true"
                                :variant="$item['variant']"
                                :truncate-name="false"
                                :reserve-variant-row="false" />

                            {{-- Reemplaza el Bloque 3 (badges informativos) del componente
                                     compartido, que no se pinta acá porque $productSinBadgesSecundarios
                                     recibe la relación ya vacía (ver arriba). Solo se pinta (ver CSS)
                                     cuando el producto realmente califica -- no reserva espacio vacío,
                                     así la imagen queda centrada contra el alto real del bloque. --}}
                            @if($envioGratisBadge && !$isOutOfStock)
                            <div class="cart-item-shipping-badge">
                                <span>{{ $envioGratisBadge->name }}</span>
                            </div>
                            @endif

                            {{-- Alerta de stock (chequeo suave, ver CartComponent::$stockIssues) +
                                     "Notificarme" (solo 'out'), en la misma fila -- .cart-stock-alert-row
                                     es un flex container propio de /carrito, sin tocar la clase base
                                     .cart-stock-alert en sí (el Step 3 de checkout.blade.php dejó de
                                     usarla -- esa Alerta Estática ahora es un toast global, ver
                                     App\Livewire\Concerns\Toasts -- pero la clase sigue siendo
                                     compartida/reutilizable por diseño, no exclusiva de acá). Al
                                     volverse ítem flex de
                                     este wrapper (en vez de vivir directo dentro de un div de bloque),
                                     .cart-stock-alert deja de estirarse al 100% del ancho disponible y
                                     se ajusta sola a su contenido -- así queda lugar en la misma línea
                                     para el botón de al lado. 'out' es puramente informativa (icono +
                                     texto, sin botón adentro de la caja roja -- "Notificarme" vive aparte,
                                     como flex-item hermano); 'partial' también es solo informativa porque
                                     loadCart() ya autoajustó la cantidad al máximo real disponible, no hay
                                     nada que el cliente deba hacer (y no tiene botón "Notificarme" al
                                     lado -- ese solo aplica cuando no hay NADA que comprar). --}}
                            @if($issue)
                            <div class="cart-stock-alert-row">
                                <div class="cart-stock-alert {{ $isPartialStock ? 'cart-stock-alert--warning' : '' }}">
                                    <span class="cart-stock-alert-icon"><i class="fas fa-exclamation" aria-hidden="true"></i></span>
                                    <span class="cart-stock-alert-text">
                                        {{ $isOutOfStock ? __('carrito.out_of_stock_alert') : __('carrito.partial_stock_alert', ['available' => $issue['available']]) }}
                                    </span>
                                </div>

                                {{-- Acción positiva que reemplaza al viejo botón "Eliminar" de la
                                         alerta: sin backend de notificaciones todavía (no hay tabla de
                                         suscripción a reposición de stock en el proyecto), así que solo
                                         confirma la intención en el cliente vía Alpine -- si el negocio
                                         pide guardar esto de verdad más adelante, acá es el gancho. --}}
                                @if($isOutOfStock)
                                <div class="cart-notify-stock" x-data="{ solicitado: false }">
                                    <button type="button" class="cart-notify-stock-btn" x-show="!solicitado" @click="solicitado = true">
                                        <i class="fas fa-bell" aria-hidden="true"></i> {{ __('carrito.notify_stock') }}
                                    </button>
                                    <span class="cart-notify-stock-confirm" x-show="solicitado" x-cloak>
                                        <i class="fas fa-check-circle" aria-hidden="true"></i> {{ __('carrito.notify_stock_confirmed') }}
                                    </span>
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-3 mt-md-0 gap-4 cart-item-actions">
                        {{-- El selector de cantidad ya NO se renderiza (ni siquiera oculto) para
                                 'out' -- no tiene sentido pedir unidades de algo que no existe, y a
                                 diferencia de un enfoque anterior (reservarle el espacio igual, para
                                 no correr el precio/tacho de eliminar) ahora esa columna directamente
                                 se achica (ver .cart-item-out-of-stock .cart-item-actions en style.css)
                                 y .cart-item-info -- flex-grow real, hermano a la izquierda de TODO
                                 este row -- absorbe el espacio liberado, quedando un bloque de
                                 información más ancho para que la alerta roja y "Notificarme" entren
                                 en la misma línea. El precio y el tacho de eliminar (ver
                                 .cart-item-price-actions más abajo) siguen alineados igual que en
                                 las filas con stock: esta columna, tenga 1 o 2 hijos, siempre termina
                                 pegada al borde derecho real de la fila -- lo que cambia es SOLO su
                                 ancho, nunca su borde derecho. Para 'partial' el selector se mantiene
                                 visible/activo como siempre, solo con "+" deshabilitado -- ya está en
                                 el máximo real. --}}
                        @unless($isOutOfStock)
                        <x-cart-qty-pill :cart-id="$item['cart_id']" :qty="$item['qty']" :disable-increase="$isPartialStock" />
                        @endunless

                        {{-- Contenedor único para precio + tacho de eliminar, con un
                                 min-width fijo (ver .cart-item-price-actions en style.css) que ya
                                 contempla el ancho del badge rojo de descuento -- así, cuando el
                                 badge aparece (o desaparece) en esta misma fila, este bloque no
                                 cambia de ancho ni corre al selector de cantidad (hermano flex a la
                                 izquierda, cuando existe) hacia ningún lado. justify-content-between
                                 PROPIO (no heredado del padre) mantiene el tacho de eliminar siempre
                                 pegado al borde derecho de este bloque, sea cual sea el ancho real
                                 del precio -- y sigue funcionando igual aunque sea el ÚNICO hijo de
                                 .cart-item-actions (filas 'out', ver arriba): con un solo hijo no hay
                                 "espacio entre" que repartir, así que termina ocupando el 100% de una
                                 columna que ya viene ajustada a su propio contenido. --}}
                        <div class="d-flex align-items-center justify-content-between gap-4 cart-item-price-actions">
                            <div class="text-start cart-item-price-block">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="cart-item-price">S/ {{ number_format($item['subtotal'], 2) }}</span>
                                    @if($item['price_info']['original'])
                                    <x-discount-badge :percentage="\App\Models\Product::discountPercent($item['price_info']['original'], $item['price_info']['price'])" />
                                    @endif
                                </div>
                                @if($item['price_info']['original'])
                                <div class="product-card-row-oldprice d-flex align-items-center justify-content-start gap-1">
                                    <span class="product-card-old-price">S/ {{ number_format($item['price_info']['original'] * $item['qty'], 2) }}</span>
                                </div>
                                @endif
                            </div>

                            {{-- Efecto de Desvanecimiento (Fade-Out) + Recálculo Post-Animación (ver
                                     cartAnimarEliminarFila() en el <script> del final de este archivo) --
                                     antes esto era un wire:click="removeItem(...)" directo, que disparaba
                                     el skeleton de pantalla completa de arriba (bug reportado: el cliente
                                     perdía de vista el resto de su carrito solo por eliminar una fila).
                                     Ahora anima PRIMERO (fila entera, fade + colapso de alto) y RECIÉN
                                     DESPUÉS llama a $wire.removeItem() -- el Subtotal/Total del bloque de
                                     la derecha (fuera de este wire:target ya) solo cambia una vez que la
                                     fila ya terminó de desaparecer, nunca a mitad de la animación. --}}
                            {{-- .btn-remove--attention (ver animación trashAttentionPulse en
                                     style.css) SOLO para filas 'out': guía la mirada hacia el tacho
                                     apenas se pinta la fila -- es la única acción que resuelve un ítem
                                     sin stock, así que conviene señalarlo de inmediato en vez de dejar
                                     que el cliente lo descubra solo. No se aplica a 'partial' (esa fila
                                     ya es 100% comprable, autoajustada por loadCart() -- no hay nada
                                     urgente que eliminar) ni al resto del carrito. --}}
                            <button type="button"
                                @click.prevent="window.cartAnimarEliminarFila($el.closest('.cart-item'), 'cart-item-row-collapsing', () => $wire.removeItem('{{ $item['cart_id'] }}'))"
                                class="btn-remove {{ $isOutOfStock ? 'btn-remove--attention' : '' }}" title="{{ __('carrito.remove_item') }}">
                                <x-icon-trash />
                            </button>
                        </div>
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
                    <span class="fw-semibold" style="color: #2b170f;">S/ {{ number_format($originalTotal, 2) }}</span>
                </div>

                @if($discountTotal > 0)
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted" style="color: #2b170f;">{{ __('carrito.discount') }}</span>
                    <span class="fw-semibold text-success">-S/ {{ number_format($discountTotal, 2) }}</span>
                </div>
                @endif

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
                         está pasando es una actualización de cantidad, solo el disabled.

                         @disabled($firstOutOfStockCartId !== null): mientras exista al menos un
                         ítem 'out' (sin stock, ver $stockIssues/$firstOutOfStockCartId), no se
                         puede avanzar -- el cliente tiene que quitarlo primero. Los 'partial' NO
                         bloquean: loadCart() ya bajó esa fila al máximo real disponible, así que
                         si el carrito solo tiene 'partial' ya está en un estado 100% comprable
                         (la alerta que queda es informativa, ver el comentario en
                         CartComponent::loadCart() sobre por qué 'partial' se mantiene marcado
                         incluso después de autoajustarse). Al resolverse el 'out' (quitar el
                         ítem o que vuelva a haber stock), loadCart() recalcula y el botón se
                         reactiva solo, sin acción extra acá. --}}
                {{-- Mismo spinner que "Validando" (checkout.blade.php, Entrega -> Pago) y
                         "Generando pedido" (Pago -> Finalizar) -- antes este botón usaba un
                         <i class="fas fa-spinner"> distinto (girando sobre sí mismo, sin el
                         circulito propio de .btn-step-advance-spinner), inconsistente con los
                         otros 2 pasos del mismo timeline. --}}
                <button type="button" wire:click="irAlCheckout" wire:loading.attr="disabled" wire:target="irAlCheckout, updateQuantity, removeItem" @disabled($firstOutOfStockCartId !== null) class="btn btn-step-advance w-100 d-flex justify-content-center align-items-center gap-2">
                    <span wire:loading.remove wire:target="irAlCheckout">{{ $this->checkoutButtonLabel }}</span>
                    <span wire:loading.flex wire:target="irAlCheckout" class="align-items-center gap-2">
                        <span class="btn-step-advance-spinner"></span> Cargando
                    </span>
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
        :view-all-label="__('carrito.view_more')" />
    @else
    <livewire:checkout wire:key="checkout-flow" />
    @endif
</div>
</div>
</div>

{{-- @script/@endscript (Livewire 3), no un <script> plano -- CartComponent es el
     componente raíz real de /carrito (montado por carga de página completa, ver
     routes/web.php), así que un <script> normal funcionaría igual acá, pero
     @script es la forma defensiva ya establecida en este proyecto para este
     tipo de bloque (ver la nota larga en checkout.blade.php sobre por qué):
     Livewire lo engancha a su propio ciclo de montaje en vez de depender del
     parseo inicial del navegador. --}}
@script
<script>
    // Fase única (fade + colapso de alto) del Efecto de Desvanecimiento +
    // Recálculo Post-Animación al eliminar una fila de /carrito -- ver el
    // botón de tacho más arriba. Sin Fase 1 gris a propósito (a diferencia de
    // checkout.blade.php): acá es una decisión deliberada del cliente, no algo
    // que le "pasa" a su carrito sin haberlo pedido.
    //
    // fila: el <div class="cart-item"> completo (ver $el.closest() en el
    // botón). collapseClass: el nombre de la clase CSS que hace la transición
    // (ver style.css) -- parametrizado porque cart-drawer.blade.php reusa esta
    // misma función con su propia clase (.cart-drawer-item-collapsing), ya que
    // ese contexto usa otro nombre de fila. callback: recién se llama cuando
    // el colapso YA terminó de verse -- ahí es cuando el propio caller hace el
    // $wire.removeItem() real, así el Subtotal/Total nunca cambian a mitad de
    // la animación.
    window.cartAnimarEliminarFila = function (fila, collapseClass, callback) {
        if (!fila) {
            callback();
            return;
        }

        // Fija el alto ACTUAL en px (max-height: none no se puede animar)
        // antes de pedirle al navegador que colapse a 0 -- el reflow forzado
        // (fila.offsetHeight) entre poner el px fijo y agregar la clase que lo
        // lleva a 0 es necesario para que el navegador registre ese valor
        // intermedio como su propio frame, no colapse los dos cambios en uno
        // solo (sin transición visible). Mismo criterio que
        // checkoutAnimarAjusteStock() en checkout.blade.php.
        fila.style.maxHeight = fila.offsetHeight + 'px';
        fila.offsetHeight;
        requestAnimationFrame(() => fila.classList.add(collapseClass));

        // 400ms == duración real de la transición de .cart-item-row-collapsing/
        // .cart-drawer-item-collapsing en style.css.
        setTimeout(callback, 400);
    };
</script>
@endscript