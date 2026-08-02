<div
    x-data
    x-init="$watch('$wire.show', (value) => document.body.classList.toggle('modal-scroll-lock', value))"
>
<style>
    /* Overlay compartido por el bottom sheet (mobile) y el modal (desktop). Se
       mantiene siempre presente en el DOM (nunca se retira condicionalmente)
       para que opacity/transform puedan animar en vez de aparecer/desaparecer
       de golpe -- mismo criterio que .auth-modal-overlay, pero con transición
       explícita en vez de x-transition porque acá quien manda es Livewire
       ($show), no Alpine. */
    .variant-picker-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .6);
        z-index: 1060;
        opacity: 0;
        pointer-events: none;
        transition: opacity .25s ease;
    }

    .variant-picker-overlay.is-open {
        opacity: 1;
        pointer-events: auto;
    }

    /* --- Bottom sheet (mobile) --- */
    .variant-picker-sheet {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1061;
        background-color: var(--color-modal-bg);
        border-radius: var(--radius-xl) var(--radius-xl) 0 0;
        max-height: 85vh;
        overflow-y: auto;
        padding: 1.5rem;
        transform: translateY(100%);
        transition: transform .3s ease;
    }

    .variant-picker-sheet.is-open {
        transform: translateY(0);
    }

    .variant-picker-handle {
        width: 42px;
        height: 4px;
        border-radius: 2px;
        background-color: #e0d5c1;
        margin: 0 auto 1rem;
    }

    .variant-picker-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 0.85rem 1rem;
        border: 1.5px solid #e5ded4;
        border-radius: var(--radius-md);
        background: #fff;
        text-align: left;
        margin-bottom: 0.6rem;
        transition: border-color .15s ease, background-color .15s ease;
    }

    .variant-picker-row:hover {
        border-color: var(--color-primary-hover);
    }

    .variant-picker-row.is-selected {
        border-color: var(--color-primary);
        background-color: rgba(var(--color-primary-rgb), 0.06);
    }

    .variant-picker-row-name {
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--color-text-main);
    }

    .variant-picker-row-price {
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--color-primary);
    }

    .variant-picker-row-oldprice {
        font-size: 0.75rem;
        color: var(--color-text-muted);
        text-decoration: line-through;
        margin-right: 0.4rem;
    }

    /* --- Modal (desktop) --- */
    .variant-picker-modal {
        position: fixed;
        inset: 0;
        z-index: 1061;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        opacity: 0;
        pointer-events: none;
        transition: opacity .2s ease;
    }

    .variant-picker-modal.is-open {
        opacity: 1;
        pointer-events: auto;
    }

    /* overflow: hidden (NO auto) a propósito -- regla estricta de UX: el modal
       de vista rápida nunca debe mostrar scrollbar, ni interna ni de la página
       detrás (ver ".modal-scroll-lock" en public/css/style.css). El contenido
       se diseña compacto (".pd-variant-card--compact", prop "compact" del
       componente product-buybox-core.blade.php) para entrar en el max-height
       de abajo en pantallas de escritorio estándar; max-height queda como red
       de seguridad, no como scroll esperado. */
    .variant-picker-modal-box {
        position: relative;
        background-color: var(--color-modal-bg);
        border-radius: var(--radius-xl);
        max-width: 760px;
        width: 100%;
        max-height: 90vh;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .25);
        /* Padding propio de la caja, además del p-3 que ya tiene cada columna --
           empuja el contenido hacia adentro en los 4 lados sin mover el botón
           de cerrar (es position:absolute dentro de esta misma caja, así que su
           top/right se miden desde el borde de la caja, no desde este padding). */
        padding: 2rem 1.75rem 1.75rem;
    }

    /* Imagen principal + miniaturas del modal (desktop) -- mismo radio de borde
       que ".product-gallery-main" del PDP, pero cuadrada (aspect-ratio) en vez
       de altura fija: la columna del modal es angosta (col-5 de un modal de
       760px), un alto fijo de 550px como en el PDP se vería desproporcionado. */
    .variant-picker-gallery-main {
        aspect-ratio: 1 / 1;
        width: 100%;
        object-fit: cover;
        border-radius: var(--radius-md);
        background-color: #f4f1ea;
        transition: opacity 0.2s ease;
    }

    /* Miniaturas: mismo principio de "vista parcial" que ".pd-variant-grid--carousel"
       (public/css/style.css) -- el ancho de cada miniatura se calcula para que,
       sin importar cuántas fotos tenga el producto, siempre se vean 3 completas
       + la mitad de la 4ta cortada al borde derecho de la columna, como pista de
       que hay más para deslizar (antes tenían un ancho fijo de 64px que dejaba a
       la 5ta foto y siguientes completamente ocultas, sin ninguna señal de que
       existían). scroll-snap-type se desactiva mientras se arrastra con el mouse
       (ver ".is-dragging" y "pdDragScroll" más abajo) por la misma razón que en
       el carrusel de presentaciones: si no, el navegador pelea con el scrollLeft
       que fijamos a mano en cada mousemove. */
    .variant-picker-thumbs {
        display: flex;
        flex-direction: row;
        gap: 0.625rem;
        margin-top: 0.6rem;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        cursor: grab;
    }

    .variant-picker-thumbs.is-dragging {
        scroll-snap-type: none;
        cursor: grabbing;
        user-select: none;
    }

    /* El ancho/cuadrado vive en este wrapper <div> y NO directo en el <img>
       -- un <img> es un elemento reemplazado con su propio tamaño intrínseco
       (el de la foto real), y combinarlo con "aspect-ratio" + "flex-basis"
       (flex:0 0, sin grow/shrink) hace que Chromium calcule mal el tamaño
       usado, dejando que el intrínseco de CADA foto se filtre en vez del
       ancho calculado -- confirmado con Playwright: cada miniatura salía con
       un ancho/alto distinto (cientos de px, el tamaño real de cada archivo)
       en vez de los ~73px esperados. El wrapper no tiene tamaño intrínseco
       propio, así que no sufre ese problema; el <img> adentro solo llena el
       100%/100% que el wrapper ya le da. */
    .variant-picker-thumb-wrap {
        flex: 0 0 calc((100% - (3 * 0.625rem)) / 3.5);
        aspect-ratio: 1;
        scroll-snap-align: start;
    }

    .variant-picker-thumb-wrap .thumb-img {
        width: 100%;
        height: 100%;
    }
</style>

<script>
    // Arrastrar con el mouse (drag-to-scroll) para los carruseles del modal de
    // vista rápida Y del detalle de producto completo: las miniaturas (acá
    // abajo, horizontal en el modal / vertical en el PDP en desktop -- ver
    // ".product-thumbnails" en product-detail.blade.php) y la grilla de
    // presentaciones de product-buybox-core.blade.php (prop "drag-scroll"),
    // que ambos usan. Un solo Alpine.data registrado acá porque este
    // componente vive montado UNA sola vez en el layout (ver la nota de
    // VariantPicker.php), así que "pdDragScroll" queda disponible en
    // cualquier página -- evita duplicar la misma lógica de arrastre varias
    // veces. Acepta un eje opcional ("x" default, o "y" para el scroll
    // vertical de las miniaturas del PDP): x-data="pdDragScroll" (bare) usa
    // "x"; x-data="pdDragScroll('y')" usa "y".
    //
    // El scroll táctil (dedo en mobile/tablet) NO pasa por acá -- ya funciona
    // solo con "overflow: auto" + "scroll-snap-type", que el navegador maneja
    // nativamente; agregar handlers de touch encima pelearía con eso.
    document.addEventListener('alpine:init', () => {
        Alpine.data('pdDragScroll', (axis = 'x') => ({
            dragging: false,
            startPos: 0,
            startScroll: 0,
            moved: false,
            dragStart(e) {
                this.dragging = true;
                this.moved = false;
                this.startPos = axis === 'y' ? e.pageY : e.pageX;
                this.startScroll = axis === 'y' ? this.$el.scrollTop : this.$el.scrollLeft;
            },
            dragMove(e) {
                if (!this.dragging) return;
                const pos = axis === 'y' ? e.pageY : e.pageX;
                const delta = pos - this.startPos;
                if (Math.abs(delta) > 3) this.moved = true;
                if (this.moved) e.preventDefault();
                if (axis === 'y') {
                    this.$el.scrollTop = this.startScroll - delta;
                } else {
                    this.$el.scrollLeft = this.startScroll - delta;
                }
            },
            dragEnd() {
                this.dragging = false;
            },
        }));
    });
</script>

    <div class="variant-picker-overlay {{ $show ? 'is-open' : '' }}" wire:click="close"></div>

    {{-- MOBILE: bottom sheet --}}
    <div class="variant-picker-sheet d-md-none {{ $show ? 'is-open' : '' }}">
        @if($product)
        <div class="variant-picker-handle"></div>

        <p class="mb-1 text-uppercase fw-medium" style="font-size:0.68rem;letter-spacing:2px;color:var(--color-primary);">{{ $product->brand }}</p>
        <h6 class="fw-semibold mb-3" style="color: #2b170f;">{{ $product->name }}</h6>

        <span class="d-block mb-2 text-muted" style="font-size: 0.8rem;">{{ __('producto.variant_section_title') }}</span>

        @foreach($product->variants ?? [] as $variant)
        @php $info = $product->variantPriceInfo($variant); @endphp
        <button type="button" wire:click="selectVariant('{{ $variant['name'] }}')"
            class="variant-picker-row {{ $selectedVariant === $variant['name'] ? 'is-selected' : '' }}">
            <span class="variant-picker-row-name">{{ $variant['name'] }}</span>
            <span>
                @if($info['has_discount'])
                <span class="variant-picker-row-oldprice">S/ {{ number_format($info['original'], 2) }}</span>
                @endif
                <span class="variant-picker-row-price">S/ {{ number_format($info['effective'], 2) }}</span>
            </span>
        </button>
        @endforeach

        <button type="button" wire:click="addToCart" @disabled(!$selectedVariant)
            class="btn btn-secondary rounded-pill w-100 mt-2 d-flex align-items-center justify-content-center gap-2">
            <i class="fas fa-plus"></i> Agregar
        </button>
        @endif
    </div>

    {{-- DESKTOP: modal centrado, estilo Ripley --}}
    <div class="variant-picker-modal d-none d-md-flex {{ $show ? 'is-open' : '' }}">
        @if($product)
        @php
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
        <div class="variant-picker-modal-box">
            <button type="button" class="icon-close-btn position-absolute"
                style="top: 1rem; right: 1rem; z-index: 2;"
                wire:click="close" aria-label="Cerrar">
                <x-icon-close aria-hidden="true" />
            </button>

            <div class="row g-0">
                <div class="col-5 p-3">
                    {{-- Badges Principales superpuestos sobre la imagen -- misma posición
                         y clase (".product-card-badges") que en /tienda y el detalle de
                         producto completo, para que se vean igual en los tres lugares. --}}
                    <div class="position-relative">
                        @if($product->principalBadges->isNotEmpty())
                        <x-badge-row class="product-card-badges">
                            @foreach(\App\Models\Badge::sortForDisplay($product->principalBadges)->take(2) as $badge)
                            <span class="pd-badge pd-badge-lg {{ $badge->cssClass() }}">{{ $badge->name }}</span>
                            @endforeach
                        </x-badge-row>
                        @endif
                        <img id="variantPickerMainImage" src="{{ $cardImages[0] }}" alt="{{ $product->name }}" class="variant-picker-gallery-main">
                    </div>

                    @if(count($cardImages) > 1)
                    <div
                        class="variant-picker-thumbs custom-scrollbar"
                        x-data="pdDragScroll"
                        x-on:mousedown="dragStart($event)"
                        x-on:mousemove.window="dragMove($event)"
                        x-on:mouseup.window="dragEnd()"
                        x-on:mouseleave="dragEnd()"
                        x-on:dragstart.prevent
                        x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
                        :class="{ 'is-dragging': dragging }"
                    >
                        @foreach($cardImages as $i => $img)
                        <div class="variant-picker-thumb-wrap">
                            <img src="{{ $img }}" class="thumb-img {{ $i === 0 ? 'active' : '' }}" alt="{{ __('producto.thumbnail_alt') }}" onclick="changeMainImage(this, 'variantPickerMainImage')">
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="col-7 p-3 d-flex flex-column justify-content-start">
                    {{-- Núcleo del buy box (marca+nombre, presentaciones, precio) --
                         mismo componente y mismas clases ".pd-*" que el detalle de
                         producto completo, ver product-buybox-core.blade.php. "compact"
                         y las clases --carousel/--compact son SOLO de acá: el modal no
                         puede crecer en alto (ver ".variant-picker-modal-box"), así que
                         el panel de presentaciones queda a 2 filas fijas y desliza
                         horizontalmente en vez de vertical -- ver ".pd-variant-grid--carousel"
                         en public/css/style.css. "custom-scrollbar" oculta la barra nativa
                         (mismo utilitario que usan las miniaturas de la galería), el
                         scroll-snap de abajo es la única señal de scroll que necesita. --}}
                    <x-product-buybox-core
                        :product="$product"
                        :selected-variant="$selectedVariant"
                        :current-price="$currentPrice"
                        :current-original-price="$currentOriginalPrice"
                        :current-has-discount="$currentHasDiscount"
                        :compact="true"
                        :show-description="true"
                        :drag-scroll="true"
                        variant-grid-class="pd-variant-grid--carousel custom-scrollbar"
                        variant-card-class="pd-variant-card--compact"
                    />

                    {{-- Selector de cantidad -- idéntico al del detalle de producto
                         completo (".herrera-qty.qty-detail"), ver product-detail.blade.php.
                         mt-4 (no mt-2) a propósito: el carrusel de arriba ahora tiene alto
                         FIJO (2 filas, sin importar cuántas presentaciones tenga el
                         producto -- ver ".pd-variant-grid--carousel"), lo que dejó margen
                         de sobra para separar el selector de cantidad de las presentaciones
                         y de los botones de abajo sin arriesgar el scroll vertical que el
                         modal no puede tener (ver ".variant-picker-modal-box"). --}}
                    <div class="herrera-qty qty-detail flex-shrink-0 mt-4" x-data="{ qty: @entangle('quantity') }">
                        <button type="button" class="qty-btn" @click="if(qty > 1) qty--" :disabled="qty <= 1">
                            <span class="material-symbols-outlined fs-5">remove</span>
                        </button>
                        <input type="number" x-model="qty" class="qty-input" min="1" step="1" readonly>
                        <button type="button" class="qty-btn" @click="qty++">
                            <span class="material-symbols-outlined fs-5">add</span>
                        </button>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <button type="button" wire:click="buyNow" @disabled(!$selectedVariant)
                            class="btn pd-btn-add-to-cart flex-grow-1 m-0">{{ __('producto.buy_now') }}</button>
                        <button type="button" wire:click="addToCart" @disabled(!$selectedVariant)
                            class="btn pd-btn-outline flex-grow-1 m-0">{{ __('producto.add_to_cart') }}</button>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
