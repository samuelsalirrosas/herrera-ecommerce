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

        /* padding-top:0 (primero) / padding-bottom:0 (último) SOLO en mobile --
           ver @media (max-width: 575.98px) en style.css, ".cart-item:first-child"/
           ".cart-item:last-child" -- pedido explícito de no tocar desktop. Acá
           queda nada más el border-bottom, igual en las 2 resoluciones. */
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

        /* .cart-item-shipping-badge ("Envío gratis") ya NO vive acá -- se movió
           debajo de la foto, pegado (sin hueco) y con el degradado asomando por
           detrás en sus 2 esquinas inferiores redondeadas -- ver .cart-item-media
           en el blade. Su estilo completo vive en style.css -- ver ese archivo. */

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

        /* Fila horizontal SIEMPRE (mismo shape que .cart-drawer-item del drawer,
           ver cart-drawer.blade.php -- ya no solo desde "md", antes .cart-item
           apilaba en columna en mobile). .cart-item-info toma "flex: 1 1 0"
           (basis 0, no auto) para repartirse siempre el mismo remanente entre
           la imagen (fija, .cart-img-wrap, 80px) y .cart-item-actions (ya no
           tiene ancho fijo -- ahora solo trae precio + tacho, ver más abajo,
           así que se ajusta sola a su contenido como .cart-drawer-item-side).
           min-width:0 evita que el nombre largo del producto empuje el ancho
           de la fila en vez de wrappear/recortarse contra el espacio real. */
        .cart-item-info {
            flex: 1 1 0;
            min-width: 0;
        }

        /* Columna derecha: tacho de eliminar arriba, precio abajo -- mismo
           tratamiento que .cart-drawer-item-side del drawer (ver
           cart-drawer.blade.php). align-self:stretch para ocupar el alto
           completo de la fila pese a que .cart-item centra verticalmente por
           defecto (align-items:center). El selector de cantidad YA NO vive
           acá (se movió a .cart-item-info-inner, junto al nombre -- ver el
           blade más abajo y el motivo en ese comentario), así que esta
           columna no necesita ancho fijo: con solo precio + tacho adentro,
           entra sin apretar ni en mobile ni en desktop. */
        .cart-item-actions {
            flex-shrink: 0;
            align-self: stretch;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-between;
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

        /* Web ve el texto completo ("Carrito de compras"); el corto ("Carrito")
           se activa recién dentro del @media de mobile más abajo -- ver los 2
           <span> en el blade (checkout-timeline-label--full/--short) y ese
           media query para el swap. */
        .checkout-timeline-label--short {
            display: none;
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

            /* Antes se ocultaban los 2 (display:none) por falta de espacio
               horizontal -- ahora .checkout-timeline-step pasa a columna (ver
               más abajo) y el label queda DEBAJO del círculo en vez de al lado,
               así que ya entra sin achicar el ancho disponible para las líneas
               conectoras. El sub SÍ se sigue ocultando (pedido explícito): con
               label + sub el paso se vuelve demasiado alto para el mobile.
               text-align:center: centrado contra el círculo de arriba, que es
               más angosto que el texto. font-size achicado respecto al de
               desktop (0.9rem): en columna, debajo de un círculo de 36px, el
               texto a tamaño completo se vuelve el elemento más ancho de cada
               paso -- 3 pasos + 2 líneas conectoras a ese ancho no entran en un
               viewport angosto sin desbordar. */
            .checkout-timeline-label {
                display: block;
                text-align: center;
                font-size: 0.72rem;
            }

            /* Acá se invierte el swap de la regla base (arriba, fuera de este
               @media): en mobile se apaga el texto completo y se prende el
               corto -- pedido explícito ("Carrito de compras" en web, solo
               "Carrito" en mobile). */
            .checkout-timeline-label--full {
                display: none;
            }

            .checkout-timeline-label--short {
                display: block;
            }

            .checkout-timeline-sub {
                display: none;
            }

            .checkout-timeline-step {
                flex-direction: column;
                gap: 0.35rem;
            }

            /* Tope de ancho por paso: fuerza el wrap a 2 líneas en vez de dejar que
               un label/sub largo ("Revisa tus productos") sea más ancho que el
               círculo de arriba y empuje el layout completo a desbordar. */
            .checkout-timeline-text {
                max-width: 76px;
            }

            /* align-self:center (regla base, más arriba) centraba la línea contra
               el alto TOTAL de la fila -- que ahora incluye el texto apilado
               debajo del círculo (ver .checkout-timeline-step más arriba), así que
               la línea terminaba cruzando a la altura del título en vez del
               círculo (bug reportado, visto en screenshot). align-self:flex-start
               + margin-top (mitad de los 36px del círculo, --checkout-timeline-node
               arriba, menos la mitad del propio alto de la línea, 2px) la clava
               centrada contra el círculo sin importar cuánto texto tenga el título
               debajo. */
            .checkout-timeline-line {
                flex-basis: 40px;
                margin: 0 0.4rem;
                min-width: 14px;
                align-self: flex-start;
                margin-top: 17px;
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
                    <span class="material-symbols-rounded material-symbols-filled" x-show="step > {{ $n }}" @if($step <= $n) style="display: none;" @endif>check</span>
                    <span x-show="step <= {{ $n }}" @if($step > $n) style="display: none;" @endif>{{ $n }}</span>
                </div>
                <div class="checkout-timeline-text">
                    {{-- 2 <span> (uno completo, uno corto -- ej. "Carrito de compras" /
                             "Carrito"), alternados por CSS según el ancho (ver
                             .checkout-timeline-label--full/--short en el <style> de arriba) --
                             en vez de un solo texto que a veces cabe y a veces no. "web" ve el
                             completo, "mobile" el corto (pedido explícito). label_short es
                             opcional en el lang file (ver lang/es/carrito.php) -- si un paso no
                             lo define (Entrega/Pago, ya son cortos de por sí), cae al mismo
                             label completo en los 2 <span>, sin duplicar la traducción. --}}
                    <span class="checkout-timeline-label checkout-timeline-label--full">{{ $meta['label'] }}</span>
                    <span class="checkout-timeline-label checkout-timeline-label--short">{{ $meta['label_short'] ?? $meta['label'] }}</span>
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
             al hacer clic en "Continuar") -- el propio botón ya tiene su spinner + "Cargando"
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
{{-- wire:key="cart-step-1" en este wrapper (nuevo, envuelve TODO el contenido de
     este branch -- .cart-real-content + <x-slider-recommended> de más abajo, hasta
     el @else): mismo motivo ya documentado en checkout.blade.php para
     "checkout-winstate"/"checkout-flujo" y "checkout-col7-entrega"/"checkout-col7-pago"
     -- este @if($step === 1)/@else contrastaba un árbol de DOM enorme (toda la lista
     de productos + resumen + timer de reserva + slider de recomendados) contra uno
     minúsculo (<livewire:checkout wire:key="checkout-flow">, ya tenía su propia key)
     SIN ninguna key en ESTE lado -- sin eso, morphdom intenta parchear un árbol
     sobre el otro nodo por nodo en vez de reemplazar el subárbol entero al pasar de
     Step 1 a Entrega/Pago, y revienta a mitad de camino (mismo síntoma ya
     documentado en este archivo). Bug real confirmado en vivo (reportado por el
     cliente): quedaban DOS cronómetros de reserva de stock visibles a la vez (el de
     acá, congelado con su valor viejo porque nunca se desmontó de verdad, y el de
     Checkout recién montado) -- el widget de esa reserva "vieja" seguía vivo en el
     DOM aunque el servidor ya había mandado el HTML de Checkout, y probablemente la
     misma causa detrás del error 500 intermitente "Public method [irAPago] not
     found on component" (Livewire resolviendo el click contra el wire:id equivocado
     tras un morph a medio corromper). --}}
<div wire:key="cart-step-1">
<div wire:loading.remove wire:target="clearCart, loadCart" class="cart-real-content">
    @if($orphanNotice)
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-warning">{{ $orphanNotice }}</div>
        </div>
    </div>
    @endif

    {{-- Títulos fuera de los recuadros, mismo tratamiento que "Mi dirección" /
             "Resumen de compra" en el checkout (Step 2) -- ver checkout.blade.php.

             cart-titles-row / cart-col-title-items / cart-col-title-summary: clases
             SOLO de referencia CSS (no aportan estilo acá), usadas por el bloque de
             mobile en style.css (buscar "cart-titles-row") para reordenar estos
             títulos contra los recuadros de la fila de abajo sin tocar este markup
             ni el layout desktop -- ver ese comentario largo para el motivo completo. --}}
    <div class="row g-5 mb-4 cart-titles-row">
        <div class="cart-col-title-items {{ count($cartItems) > 0 ? 'col-lg-7' : 'col-12' }}">
            <h3 class="fw-bold" style="color: #2b170f;">{{ __('carrito.title') }}</h3>
        </div>
        @if(count($cartItems) > 0)
        <div class="cart-col-title-summary col-lg-5 d-flex align-items-center justify-content-between"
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

    {{-- cart-content-row / cart-col-items / cart-col-summary: mismo mecanismo de
             referencia CSS que cart-titles-row de arriba -- ver ese comentario. --}}
    <div class="row g-5 cart-content-row">
        <div class="cart-col-items {{ count($cartItems) > 0 ? 'col-lg-7' : 'col-12' }}">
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
                         documentó checkout.blade.php para su propio acordeón "Productos (N)".

                         cart-swipe-row + x-data="cartSwipeToDelete(...)": arrastrar de derecha a
                         izquierda revela el panel rojo de eliminar de abajo (mobile, gana el
                         espacio que antes ocupaba el tacho fijo -- ver .btn-remove d-none d-md-flex
                         más abajo). Alpine.data global, registrado una sola vez en
                         layouts/app.blade.php -- ver ese archivo para el detalle de
                         dx/axis/snapTo/playDemo. Soltar con el botón mostrado del todo (swipe
                         completo) elimina directo -- ver el callback que se le pasa a onTouchEnd más
                         abajo; soltar a medio camino (el botón todavía tapado en parte por la
                         tarjeta) SIEMPRE rebota cerrado sin eliminar nada, igual que el resto de apps.
                         autoDemo=true SOLO para 'out' (sin stock real, ver $isOutOfStock arriba): esas
                         filas repiten la animación de arrastre sola cada 4s hasta que el cliente
                         arrastre una vez de verdad, para enseñarle que así se elimina. x-on:alpine:destroy
                         (sin ".window" -- ver la nota de ese modificador en checkout-timeline más
                         arriba, acá se evita a propósito porque dispararía stopDemo() de CUALQUIER fila
                         cada vez que se destruye CUALQUIER componente Alpine de la página, no solo
                         esta) limpia el setInterval de la demo si la fila se elimina/remonta antes de
                         que termine sola. --}}
                <div class="cart-item cart-swipe-row {{ $isOutOfStock ? 'cart-item-out-of-stock' : '' }}"
                    wire:key="cart-item-{{ $item['cart_id'] }}"
                    x-data="cartSwipeToDelete({{ $isOutOfStock ? 'true' : 'false' }})"
                    x-on:alpine:destroy="stopDemo()">
                    {{-- d-md-none: SOLO mobile -- en desktop el tacho sigue siendo el botón
                             estático de siempre (.btn-remove, ver más abajo), este panel nunca se
                             pinta ahí. Toque directo sobre el panel (accesibilidad -- lector de
                             pantalla, teclado -- en vez de arrastrar) siempre elimina, sin pasar por
                             la regla de onTouchEnd; close() antes del callback deja "dx" en 0 por si
                             la fila tarda en desmontarse (ej. conexión lenta) y alcanza a verse un
                             instante. --}}
                    <button type="button" class="cart-swipe-delete-bg d-md-none"
                        @click.stop="close(); window.cartAnimarEliminarFila($el.closest('.cart-item'), 'cart-item-row-collapsing', () => $wire.removeItem('{{ $item['cart_id'] }}'))"
                        title="{{ __('carrito.remove_item') }}">
                        <x-icon-trash />
                    </button>

                    <div class="cart-swipe-surface d-flex align-items-center gap-2"
                        :class="{ 'is-snapping': snapping }"
                        :style="'transform: translateX(' + dx + 'px)'"
                        x-on:touchstart="onTouchStart($event)"
                        x-on:touchmove="onTouchMove($event)"
                        x-on:touchend="onTouchEnd($event, () => window.cartAnimarEliminarFila($el.closest('.cart-item'), 'cart-item-row-collapsing', () => $wire.removeItem('{{ $item['cart_id'] }}')))"
                        x-on:touchcancel="onTouchCancel()">
                    {{-- cart-item-media: envuelve la foto (.cart-img-wrap, sin tocar su tamaño ni
                             bordes redondeados) + el badge "Envío gratis" -- pedido explícito: el
                             badge NO va superpuesto ENCIMA de la foto (no debe tapar sus píxeles),
                             pero tampoco separado de ella con un hueco -- vive JUSTO debajo, pegado,
                             y el degradado "sube" por detrás de la foto para asomar en sus 2 esquinas
                             inferiores redondeadas. Por eso el badge es hijo de .cart-item-media (no
                             de .cart-img-wrap): así puede ocupar MÁS alto que la propia foto (foto +
                             la "cola" visible de abajo) sin que el overflow:hidden de .cart-img-wrap
                             lo recorte. El orden en el DOM (foto primero) + z-index en style.css
                             ponen la foto ENCIMA del badge en las zonas donde se superponen -- el
                             degradado solo se ve donde la foto no lo tapa (las esquinas redondeadas
                             y la franja de abajo). --}}
                    {{-- cart-item-media--with-badge: SOLO cuando el badge realmente se pinta --
                             ese modifier es el que trae el alto fijo extra (98px = foto + cola del
                             badge, ver style.css) para reservarle su espacio en la fila. Sin él (el
                             resto de los productos, sin envío gratis), .cart-item-media se queda en
                             auto -- los 80px de la foto nomás, sin sumar 18px de hueco vacío que
                             nadie pidió para esas filas. --}}
                    <div class="cart-item-media {{ ($envioGratisBadge && !$isOutOfStock) ? 'cart-item-media--with-badge' : '' }}">
                        <div class="cart-img-wrap">
                            <img src="{{ asset($item['image'] ?? 'images/placeholder.png') }}" alt="{{ $item['name'] }}"
                                onerror="this.onerror=null; this.removeAttribute('src');">

                            {{-- Badge de descuento: superpuesto en la esquina superior izquierda de la
                                     foto (pedido explícito) -- ya NO vive junto al precio (ver los 2
                                     bloques .cart-item-price-block más abajo, mobile y desktop, que
                                     antes tenían su propia copia condicional). Un solo badge acá cubre
                                     los 2 breakpoints -- se sacó de adentro de cada columna de precio
                                     en vez de duplicarlo también acá. .cart-img-wrap ya es
                                     position:relative (ver style.css), así que ancla directo contra
                                     ELLA. --}}
                            @if($item['price_info']['original'])
                            <div class="cart-item-discount-badge">
                                <x-discount-badge size="s" :percentage="\App\Models\Product::discountPercent($item['price_info']['original'], $item['price_info']['price'])" />
                            </div>
                            @endif
                        </div>

                        @if($envioGratisBadge && !$isOutOfStock)
                        <div class="cart-item-shipping-badge">
                            <span class="cart-item-shipping-badge-text">{{ $envioGratisBadge->name }}</span>
                        </div>
                        @endif
                    </div>

                    <div class="flex-grow-1 cart-item-info">
                        {{-- Envuelve TODO el contenido de texto de la fila (título, alerta de
                                 stock, "Avisarme") en un único contenedor que es el dueño exclusivo
                                 del padding-left que los alinea con el borde izquierdo real del
                                 título -- antes ese padding-left vivía dentro del componente
                                 product-info-block (.cart-item-info .product-card-body, ver el
                                 bloque style inline de arriba) y cada bloque HERMANO de ese
                                 componente tenía que copiar el mismo "1rem" a mano en su propia
                                 regla. La alerta de stock y "Avisarme" nunca tuvieron esa copia --
                                 nacían pegadas al borde izquierdo de .cart-item-info, corridas
                                 respecto al título. Con este wrapper como única fuente del
                                 padding-left (ver .cart-item-info-inner en style.css) y
                                 .product-card-body ya sin el suyo (ver arriba), el título y sus
                                 hermanos quedan alineados sin duplicar el valor en cada selector
                                 nuevo. "Envío gratis" ya NO vive acá adentro -- se movió debajo de la
                                 foto, ver .cart-item-media más arriba. --}}
                        <div class="cart-item-info-inner">
                            <x-product-info-block
                                :product="$productSinBadgesSecundarios"
                                :price-info="$item['price_info']"
                                :compact="true"
                                :hide-price="true"
                                :variant="$item['variant']"
                                :truncate-name="false"
                                :reserve-variant-row="false" />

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
                                    <span class="cart-stock-alert-icon"><span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">priority_high</span></span>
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
                                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">notifications</span> {{ __('carrito.notify_stock') }}
                                    </button>
                                    <span class="cart-notify-stock-confirm" x-show="solicitado" x-cloak>
                                        <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">check_circle</span> {{ __('carrito.notify_stock_confirmed') }}
                                    </span>
                                </div>
                                @endif
                            </div>
                            @endif

                            {{-- Selector de cantidad: se movió acá adentro (antes vivía en
                                     .cart-item-actions, a la derecha) para que la fila completa
                                     tenga el mismo shape que .cart-drawer-item del drawer -- imagen /
                                     nombre+variante+qty / tacho+precio -- ver ese archivo. Ya NO se
                                     renderiza (ni siquiera oculto) para 'out' -- no tiene sentido pedir
                                     unidades de algo que no existe. Para 'partial' se mantiene
                                     visible/activo como siempre, solo con "+" deshabilitado -- ya está
                                     en el máximo real.

                                     cart-item-mobile-price-row: wrapper SIEMPRE presente (incluso
                                     'out', que se queda sin pill adentro) -- en desktop no hace nada
                                     visible (el precio real sigue viviendo en .cart-item-actions, ver
                                     más abajo; esta copia trae d-md-none) así que el pill queda solo,
                                     idéntico a como se veía antes de este wrapper. En mobile, en
                                     cambio, esta copia SÍ se pinta y "ms-auto" la empuja al extremo
                                     derecho de la fila -- así el precio queda en la MISMA fila que el
                                     pill (pedido explícito), en vez de en su propia columna aparte
                                     (.cart-item-actions, oculta del todo en mobile, ver más abajo).
                                     "ms-auto" (no justify-content:space-between en el wrapper) porque
                                     tiene que funcionar igual cuando el pill NO está (out): con
                                     space-between y un solo hijo, ese hijo cae al INICIO de la fila,
                                     no al final -- ms-auto en el precio lo pega a la derecha sin
                                     importar si el pill está presente o no. --}}
                            <div class="d-flex align-items-center cart-item-mobile-price-row">
                                @unless($isOutOfStock)
                                <x-cart-qty-pill :cart-id="$item['cart_id']" :qty="$item['qty']" :disable-increase="$isPartialStock" />
                                @endunless
                                <div class="text-end cart-item-price-block ms-auto d-md-none">
                                    {{-- Badge de descuento: YA NO va acá -- se movió superpuesto sobre
                                             la foto (.cart-img-wrap, ver más arriba), pedido explícito. --}}
                                    <div class="d-flex align-items-center justify-content-end gap-1">
                                        <span class="cart-item-price">S/ {{ number_format($item['subtotal'], 2) }}</span>
                                    </div>
                                    @if($item['price_info']['original'])
                                    <div class="product-card-row-oldprice d-flex align-items-center justify-content-end gap-1">
                                        <span class="product-card-old-price">S/ {{ number_format($item['price_info']['original'] * $item['qty'], 2) }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Columna derecha: tacho de eliminar arriba, precio abajo -- mismo
                             shape que .cart-drawer-item-side del drawer (ver ese archivo). Ya
                             no tiene el selector de cantidad adentro (ver arriba) ni el wrapper
                             .cart-item-price-actions que antes agrupaba precio+tacho -- con solo
                             estos 2 hijos, .cart-item-actions (ver el <style> de arriba,
                             flex-direction:column + justify-content:space-between) ya los separa
                             a los extremos sin necesitar un contenedor intermedio.

                             d-none d-md-flex: columna entera apagada en mobile -- el tacho ya lo
                             reemplaza el panel revelado por swipe (.cart-swipe-delete-bg, ver más
                             arriba) y el precio ya lo reemplaza la copia de arriba (misma fila que
                             el pill, pedido explícito). En desktop se mantiene exactamente igual
                             que antes: tacho estático arriba, precio abajo. --}}
                    <div class="cart-item-actions d-none d-md-flex">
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
                            {{-- style="font-size: 18px;" pisa el "inherit" default del componente
                                 (ver icon-trash.blade.php, mismo mecanismo ya usado en
                                 product-add-circle.blade.php) -- sin esto hereda el font-size
                                 ambiente de .btn-remove (35x35px el botón, pero SIN font-size
                                 propio declarado), que en este contexto queda chico. --}}
                            <x-icon-trash style="font-size: 18px;" />
                        </button>

                        <div class="text-end cart-item-price-block">
                            {{-- Badge de descuento: YA NO va acá -- se movió superpuesto sobre la
                                     foto (.cart-img-wrap, ver más arriba), pedido explícito. --}}
                            <div class="d-flex align-items-center justify-content-end gap-1">
                                <span class="cart-item-price">S/ {{ number_format($item['subtotal'], 2) }}</span>
                            </div>
                            @if($item['price_info']['original'])
                            <div class="product-card-row-oldprice d-flex align-items-center justify-content-end gap-1">
                                <span class="product-card-old-price">S/ {{ number_format($item['price_info']['original'] * $item['qty'], 2) }}</span>
                            </div>
                            @endif
                        </div>
                    </div>
                    {{-- Cierra .cart-swipe-surface (abierto antes de .cart-img-wrap, más arriba) --}}
                    </div>
                </div>
                @empty
                <div class="text-center py-5">
                    <span class="material-symbols-rounded material-symbols-filled mb-3" style="font-size: 3em; color: #e0d5c1;">shopping_basket</span>
                    <h5 class="fw-semibold" style="color: #2b170f;">{{ __('carrito.empty_title') }}</h5>
                    <p class="text-muted">{{ __('carrito.empty_desc') }}</p>
                    <a href="{{ route('tienda') }}" class="btn btn-step-advance mt-3 px-4 d-inline-flex align-items-center justify-content-center">{{ __('carrito.discover_products') }}</a>
                </div>
                @endforelse

            </div>
        </div>

        @if(count($cartItems) > 0)
        <div class="cart-col-summary col-lg-5">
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
                    <span class="material-symbols-rounded material-symbols-filled">local_shipping</span>
                    <span>{!! __('carrito.free_shipping_alert') !!}</span>
                </div>
                @else
                <div class="shipping-upsell-alert d-flex align-items-center gap-2 mb-3">
                    <span class="material-symbols-rounded material-symbols-filled">info</span>
                    <span>{!! __('carrito.not_free_shipping_alert') !!}</span>
                </div>
                @endif

                {{-- wire:loading.attr="disabled" lleva updateQuantity/removeItem además de
                         irAlCheckout -- así "Continuar" queda bloqueado también mientras el
                         +/- de cantidad de <x-cart-qty-pill> está en vuelo, no solo durante su
                         propia acción (evita avanzar a Entrega con un total que está a punto de
                         cambiar). Los dos <span> de abajo (texto <-> spinner) siguen scoped SOLO
                         a irAlCheckout -- no se quiere el spinner "Cargando" cuando lo que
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
    </div>
    {{-- Cierra el wire:key="cart-step-1" abierto arriba, justo después de
         "@if($step === 1)". --}}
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