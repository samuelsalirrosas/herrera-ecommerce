@props(['product', 'compact' => false])

@php
    // Stock automático (ver Product::isOutOfStock()/hasLowStock()): resuelve el
    // badge principal, el grayscale de la foto y el bloqueo del botón circular
    // "+" de toda la card -- una sola vez acá arriba, reusado por el wrap de
    // imagen, los badges y <x-product-add-circle> más abajo.
    $isOutOfStock = $product->isOutOfStock();
    $hasLowStock = !$isOutOfStock && $product->hasLowStock();

    $cardImages = [];
    if (!empty($product->image)) {
        $cardImages[] = asset('storage/' . $product->image);
    }
    if (!empty($product->images) && is_array($product->images)) {
        foreach ($product->images as $galleryImg) {
            $cardImages[] = asset('storage/' . $galleryImg);
        }
    }
    if (empty($cardImages)) {
        $cardImages[] = asset('images/producto-cafe.png');
    }
@endphp

{{-- dragMoved (x-data de abajo) se declara SIEMPRE, fuera del bloque
     condicional del carrusel -- el manejador de clic de este mismo div (ver
     el atributo click más abajo, gateado a "si no hubo arrastre") lo
     referencia sin importar cuántas fotos tenga el producto. BUG real
     encontrado y confirmado en vivo (Playwright: Alpine Expression Error,
     variable no definida; el manejador entero abortaba sin navegar): con
     una sola foto (sin carrusel, mismo condicional PHP de más abajo) esa
     variable nunca se declaraba, y Alpine tira ReferenceError al evaluarla
     en vez de tratarla como undefined -- el clic quedaba sin efecto en toda
     la card, no solo en el carrusel.

     ADVERTENCIA para quien edite este archivo: TODO comentario/texto que
     viva DENTRO del atributo x-data (comillas dobles) de abajo es carne de
     cañón para dos bugs reales ya encontrados acá mismo, dos veces:
     1) una comilla doble literal cierra el atributo x-data antes de tiempo
        para el navegador -- el resto del objeto se pinta como texto suelto
        encima de la card (exactamente lo que causó este mismo bug al
        arreglarlo la primera vez, y de nuevo la segunda).
     2) el símbolo arroba seguido de una palabra (una directiva de Alpine
        escrita sin querer, ej. el manejador de clic o el condicional de
        PHP) se compila como una directiva real de Blade -- Blade escanea
        el archivo entero como texto plano, sin importar que viva dentro de
        un comentario o de un atributo HTML, y tira un error de sintaxis en
        el servidor.
     La explicación larga va ACÁ (comentario Blade, se borra en compilación,
     nunca llega al navegador) -- dentro del atributo x-data solo debe vivir
     JS real, sin comillas dobles ni arrobas, ni siquiera en un comentario. --}}
<div class="card h-100 product-card-ui"
    style="cursor: pointer;"
    x-data="{
            addExpanded: false,
            dragMoved: false,
            @if(count($cardImages) > 1)
            images: {{ json_encode($cardImages) }},
            current: 0,
            dragging: false,
            dragStartX: 0,
            dragOffsetPx: 0,
            velocityLog: [],
            trackWidth: 0,
            rafId: null,
            autoplayDuration: 3500,
            autoplayTimer: null,

            initCarousel() {
                this.trackWidth = this.$refs.viewport.offsetWidth;
                window.addEventListener('resize', () => { this.trackWidth = this.$refs.viewport.offsetWidth; });
                this.playProgress();
            },

            setTrackX(px) {
                if (this.$refs.track) this.$refs.track.style.transform = 'translateX(' + px + 'px)';
            },

            playProgress() {
                clearTimeout(this.autoplayTimer);
                const fills = this.$el.querySelectorAll('.product-card-carousel-dot-fill');
                fills.forEach((fill) => {
                    fill.style.transition = 'none';
                    fill.style.width = '0%';
                });
                const activeFill = fills[this.current];
                if (activeFill) {
                    void activeFill.offsetWidth;
                    activeFill.style.transition = 'width ' + this.autoplayDuration + 'ms linear';
                    activeFill.style.width = '100%';
                }
                // Timer de auto-avance comentado a propósito -- por ahora el carrusel es
                // manual en todos lados (mouse/touch), la barra de progreso solo se
                // rellena visualmente pero no dispara el paso a la siguiente foto sola.
                // this.autoplayTimer = setTimeout(() => { this.goToWrapped(this.current + 1); }, this.autoplayDuration);
            },

            pauseProgress() {
                clearTimeout(this.autoplayTimer);
                const fills = this.$el.querySelectorAll('.product-card-carousel-dot-fill');
                const activeFill = fills[this.current];
                if (activeFill) {
                    const frozenWidth = getComputedStyle(activeFill).width;
                    activeFill.style.transition = 'none';
                    activeFill.style.width = frozenWidth;
                }
            },

            onPointerDown(e) {
                if (e.pointerType === 'mouse' && e.button !== 0) return;
                // Corta la propagación acá: si la card vive dentro de un tiny-slider
                // (slider del home / recomendados), su propio mouseDrag:true también
                // escucha en el contenedor y de lo contrario interpretaría este mismo
                // gesto como un swipe del carrusel de PRODUCTOS, no de fotos.
                e.stopPropagation();
                cancelAnimationFrame(this.rafId);
                this.pauseProgress();
                this.trackWidth = this.$refs.viewport.offsetWidth;
                this.dragging = true;
                this.dragMoved = false;
                this.dragStartX = e.clientX;
                this.dragOffsetPx = 0;
                this.velocityLog = [{ x: e.clientX, t: performance.now() }];
            },

            onPointerMove(e) {
                if (!this.dragging) return;
                e.stopPropagation();
                const dx = e.clientX - this.dragStartX;
                if (Math.abs(dx) > 4) this.dragMoved = true;
                this.dragOffsetPx = dx;
                this.velocityLog.push({ x: e.clientX, t: performance.now() });
                if (this.velocityLog.length > 3) this.velocityLog.shift();
                this.setTrackX(-this.current * this.trackWidth + this.dragOffsetPx);
            },

            onPointerUp(e) {
                if (!this.dragging) return;
                e.stopPropagation();
                this.dragging = false;

                let velocity = 0;
                if (this.velocityLog.length >= 2) {
                    const a = this.velocityLog[0];
                    const b = this.velocityLog[this.velocityLog.length - 1];
                    const dt = b.t - a.t;
                    if (dt > 0) velocity = (b.x - a.x) / dt;
                }

                const distanceThreshold = this.trackWidth * 0.2;
                const velocityThreshold = 0.4;

                let target = this.current;
                if (this.dragOffsetPx < -distanceThreshold || velocity < -velocityThreshold) {
                    target = Math.min(this.current + 1, this.images.length - 1);
                } else if (this.dragOffsetPx > distanceThreshold || velocity > velocityThreshold) {
                    target = Math.max(this.current - 1, 0);
                }

                this.goTo(target);
            },

            goToWrapped(i) {
                this.goTo((i + this.images.length) % this.images.length);
            },

            goTo(target) {
                cancelAnimationFrame(this.rafId);
                this.trackWidth = this.$refs.viewport.offsetWidth;
                const startOffset = this.dragOffsetPx + (target - this.current) * this.trackWidth;
                this.current = target;
                this.dragOffsetPx = 0;
                this.playProgress();

                const duration = 480;
                const startTime = performance.now();
                const ease = window.herreraEaseOutSoft || (function (t) { return t; });
                const base = -this.current * this.trackWidth;

                const step = (now) => {
                    const t = Math.min((now - startTime) / duration, 1);
                    const eased = ease(t);
                    this.setTrackX(base + startOffset * (1 - eased));
                    if (t < 1) {
                        this.rafId = requestAnimationFrame(step);
                    } else {
                        this.setTrackX(base);
                    }
                };
                this.rafId = requestAnimationFrame(step);
            }
            @endif
        }"
    @cart-pill-toggle="addExpanded = $event.detail.show"
    @if(count($cardImages) > 1) x-init="initCarousel()" @endif
    @click="if (!dragMoved) { window.location.href = @js(route('product.show', $product->slug ?? '#')); }">

    {{-- Toda la card es clicable hacia el detalle del producto -- los botones de
         acción (círculo +/cantidad, flechas del carrusel) usan @click.stop/.prevent.stop
         para no disparar esta navegación. dragMoved solo existe cuando hay carrusel
         (2+ fotos); en el resto de los casos es undefined -> !dragMoved siempre true. --}}
    <div class="product-card-image-wrap {{ $isOutOfStock ? 'product-card-image-out-of-stock' : '' }}">

        {{-- Oscurece la foto cuando la pill está expandida O cuando el mouse está sobre
             el círculo "+" (aunque todavía no haya cantidad). addExpanded vive acá (en
             el wrap) porque el overlay necesita cubrir TODA la imagen -- .product-card-add
             es una cajita chica anclada a la esquina, no un ancestro útil para un
             inset:0 a pantalla completa. Se sincroniza vía evento (cart-pill-toggle)
             disparado por un $watch en .product-card-add, sin tocar su lógica interna. --}}
        <div x-show="addExpanded" x-transition.opacity.duration.250ms
            class="product-card-image-overlay" style="display: none;"></div>

        {{-- principalBadgesParaListado() ya resuelve "Agotado"/"Últimas unidades" contra
             el stock real -- ver Product::principalBadgesParaListado(). Nunca vacío para
             un producto sin stock (siempre trae al menos "Agotado"), así que el @if
             de arriba (antes comparaba $product->principalBadges directo) ya no aplica:
             isNotEmpty() sigue siendo la guarda correcta, solo cambia la fuente. --}}
        @if($product->principalBadgesParaListado()->isNotEmpty())
        <x-badge-row class="product-card-badges">
            @foreach($product->principalBadgesParaListado() as $badge)
            <x-badge :badge="$badge" />
            @endforeach
        </x-badge-row>
        @endif

        <x-product-add-circle :product="$product" :compact="$compact" :disabled="$isOutOfStock" />

        @if(count($cardImages) > 1)
        <div class="d-block h-100" draggable="false" @dragstart.prevent>
            <div class="product-card-carousel-viewport" x-ref="viewport" draggable="false"
                @pointerdown="onPointerDown($event)"
                @pointermove.window="onPointerMove($event)"
                @pointerup.window="onPointerUp($event)"
                @pointercancel.window="onPointerUp($event)"
                @dragstart.prevent
                @mousedown.stop
                @touchstart.stop>
                <div class="product-card-carousel-track" x-ref="track">
                    @foreach($cardImages as $img)
                    <img src="{{ $img }}" alt="{{ $product->name }}" class="product-card-carousel-slide" draggable="false">
                    @endforeach
                </div>
            </div>
        </div>

        <button type="button" class="card-carousel-arrow card-carousel-prev" aria-label="{{ __('producto.prev_photo') }}"
            @click.prevent.stop="goToWrapped(current - 1)">
            <span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">chevron_left</span>
        </button>
        <button type="button" class="card-carousel-arrow card-carousel-next" aria-label="{{ __('producto.next_photo') }}"
            @click.prevent.stop="goToWrapped(current + 1)">
            <span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">chevron_right</span>
        </button>

        {{-- Dots -- SOLO mobile (ver .product-card-carousel-dots en style.css: oculto por
             defecto, display:flex recién dentro de @media max-width:575.98px). En ese
             breakpoint las flechas de arriba se ocultan del todo (mismo media query) y el
             cambio de foto queda solo por swipe -- estos dots son la señal pasiva de "hay
             más de 1 foto", no un control: sin @click, no roban gestos al drag del
             viewport de arriba.

             Cada segmento ahora es una barra de progreso (product-card-carousel-dot-fill
             adentro), no un círculo estático -- pedido explícito: el segmento activo se
             rellena solo con el tiempo (ver playProgress() en el x-data de arriba) y, al
             completarse, avanza sola a la siguiente foto (goToWrapped), en loop -- igual
             que las Stories de Instagram. Arrastrar (mouse o touch, ver
             onPointerDown/Move/Up) pausa el relleno del segmento activo
             (pauseProgress()) y, al soltar, goTo() SIEMPRE termina en un múltiplo exacto
             del ancho del viewport -- la foto nunca queda a mitad de camino entre 2
             slides -- y ahí mismo reinicia el relleno para la foto en la que quedó. --}}
        <div class="product-card-carousel-dots" aria-hidden="true">
            @foreach($cardImages as $i => $img)
            <span class="product-card-carousel-dot" :class="{ 'is-active': current === {{ $i }} }">
                <span class="product-card-carousel-dot-fill"></span>
            </span>
            @endforeach
        </div>
        @else
        <div class="d-block h-100">
            <img src="{{ $cardImages[0] }}" alt="{{ $product->name }}">
        </div>
        @endif
    </div>

    <x-product-info-block :product="$product" :compact="$compact" :hide-secundario-badges="$isOutOfStock" />
</div>
