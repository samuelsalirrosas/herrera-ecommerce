<div
    x-data="{
        show: false,
        // Payload completo de Product::quickViewPayload() -- null hasta el
        // primer open(). Ver el listener 'open-variant-picker.window' más abajo:
        // lo manda product-add-circle.blade.php via window.dispatchEvent (NO
        // Livewire.dispatch), así que abrir el modal NUNCA implica un
        // roundtrip al servidor -- todo lo que se muestra acá ya viajó en ese
        // evento.
        product: null,
        selectedVariant: null,
        quantity: 1,
        // SOLO se activa durante el roundtrip real de agregar/comprar --ESE
        // sí es Livewire de verdad (mutar session('cart') es server-side por
        // definición, ver VariantPicker::addToCart()/buyNow()) -- nunca
        // durante abrir el modal o elegir presentación, que son 100% locales.
        adding: false,

        get selectedInfo() {
            if (!this.product || !this.selectedVariant) return null;
            return this.product.variants.find((v) => v.name === this.selectedVariant) || null;
        },

        money(amount) {
            return 'S/ ' + Number(amount).toFixed(2);
        },

        open(product) {
            this.product = product;
            this.selectedVariant = null;
            this.quantity = 1;
            this.show = true;
        },

        close() {
            this.show = false;
        },

        selectVariant(name) {
            this.selectedVariant = name;
            // Tope real de ESTA presentación (ver variant.available,
            // Product::quickViewPayload()) -- si el cliente ya había subido la
            // cantidad con otra presentación de más stock, se recorta acá al
            // cambiar a una con menos, mismo criterio que
            // ProductDetail::refreshStock().
            const info = this.selectedInfo;
            if (info && info.available > 0 && this.quantity > info.available) {
                this.quantity = info.available;
            }
        },

        async addToCart() {
            if (!this.selectedVariant || this.adding || (this.selectedInfo && this.selectedInfo.outOfStock)) return;
            this.adding = true;
            const qty = this.selectedInfo ? Math.min(this.quantity, this.selectedInfo.available) : this.quantity;
            const result = await this.$wire.addToCart(this.product.id, this.selectedVariant, qty);
            this.adding = false;
            if (result && result.ok) {
                this.close();
            }
        },

        async buyNow() {
            if (!this.selectedVariant || this.adding || (this.selectedInfo && this.selectedInfo.outOfStock)) return;
            this.adding = true;
            const qty = this.selectedInfo ? Math.min(this.quantity, this.selectedInfo.available) : this.quantity;
            // buyNow() termina en un redirect() del lado del servidor -- Livewire
            // lo aplica solo apenas resuelve esta llamada, no hace falta hacer
            // nada más acá (ni resetear 'adding': la página va a cambiar).
            await this.$wire.buyNow(this.product.id, this.selectedVariant, qty);
        },
    }"
    x-init="$watch('show', (value) => document.body.classList.toggle('modal-scroll-lock', value))"
    x-on:open-variant-picker.window="open($event.detail)"
>
<style>
    /* Overlay compartido por el bottom sheet (mobile) y el modal (desktop). Se
       mantiene siempre presente en el DOM (nunca se retira condicionalmente)
       para que opacity/transform puedan animar en vez de aparecer/desaparecer
       de golpe -- mismo criterio que .auth-modal-overlay. */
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

    /* box-sizing: content-box + background-clip: content-box, mismo motivo que
       .checkout-payment-sheet-handle en checkout.blade.php: agranda el área real de
       arrastre (mouse y touch) sin cambiar el tamaño visual de la barra -- si se
       dejara el box-sizing:border-box global de Bootstrap, el padding de abajo se
       comería el width/height fijos en vez de agrandar la caja hacia afuera.
       touch-action:none evita que el navegador interprete el primer touchmove como
       scroll de la página (ver bottomSheetDragHandle en layouts/app.blade.php). */
    .variant-picker-handle {
        box-sizing: content-box;
        width: 42px;
        height: 4px;
        padding: 10px 40px;
        background-clip: content-box;
        cursor: grab;
        touch-action: none;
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

    /* "Ya tienes X" -- cuánto de ESTA presentación puntual ya hay en el
       carrito (ver Product::quickViewPayload(), "qtyInCart"). Mismo verde de
       éxito que ".coupon-applied-card" (checkout.blade.php) para que el
       cliente lo lea como "ya tienes esto" y no como una alerta/error. */
    .variant-picker-row-in-cart {
        font-size: 0.7rem;
        font-weight: 600;
        color: #28a745;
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
       se diseña compacto (".pd-variant-card--compact") para entrar en el
       max-height de abajo en pantallas de escritorio estándar; max-height
       queda como red de seguridad, no como scroll esperado.

       960px, no 760px -- la columna de imagen (.col-5, 41.67% de ese ancho) se
       veía angosta/recortada. min(960px, 92vw) para no desbordar en pantallas
       medianas (ej. laptops de 1024px con la barra del navegador/devtools
       restando ancho real de viewport). */
    .variant-picker-modal-box {
        position: relative;
        background-color: var(--color-modal-bg);
        border-radius: var(--radius-xl);
        width: min(960px, 92vw);
        max-height: 90vh;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .25);
        /* Padding propio de la caja, además del p-3 que ya tiene cada columna --
           empuja el contenido hacia adentro en los 4 lados sin mover el botón
           de cerrar (es position:absolute dentro de esta misma caja, así que su
           top/right se miden desde el borde de la caja, no desde este padding). */
        padding: 2rem 1.75rem 1.75rem;
    }

    /* Alto FIJO (420px) -- las fotos reales del producto tienen dimensiones
       distintas entre sí (una puede ser cuadrada, otra un rectángulo vertical
       con texto, etc.), así que dejar que el contenedor creciera/encogiera
       según CADA foto hacía que el recuadro entero "saltara" de tamaño al
       cambiar de miniatura (ver changeMainImage() más abajo, cambia el "src"
       del mismo <img>, no crea uno nuevo). Con alto fijo + display:flex
       centrado, el recuadro nunca cambia de tamaño -- solo la foto de adentro
       cambia. */
    .variant-picker-gallery-main-wrap {
        width: 100%;
        height: 420px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        border-radius: var(--radius-md);
        background-color: #f4f1ea;
    }

    /* object-fit:contain (NO cover) -- con alto fijo, "cover" recortaría
       fotos que no calcen exacto en la proporción del recuadro; "contain"
       muestra la foto completa siempre, con aire alrededor si su proporción
       no coincide con la del recuadro, en vez de cortar parte de la imagen. */
    .variant-picker-gallery-main {
        width: 100%;
        height: 100%;
        object-fit: contain;
        transition: opacity 0.2s ease;
    }

    /* Miniaturas: mismo principio de "vista parcial" que ".pd-variant-grid--carousel"
       (public/css/style.css) -- el ancho de cada miniatura se calcula para que,
       sin importar cuántas fotos tenga el producto, siempre se vean 3 completas
       + la mitad de la 4ta cortada al borde derecho de la columna, como pista de
       que hay más para deslizar. scroll-snap-type se desactiva mientras se
       arrastra con el mouse (ver ".is-dragging" y "pdDragScroll" más abajo) --
       si no, el navegador pelea con el scrollLeft que fijamos a mano en cada
       mousemove. */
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
       ancho calculado. El wrapper no tiene tamaño intrínseco propio, así que
       no sufre ese problema; el <img> adentro solo llena el 100%/100% que el
       wrapper ya le da. */
    .variant-picker-thumb-wrap {
        flex: 0 0 calc((100% - (3 * 0.625rem)) / 3.5);
        aspect-ratio: 1;
        scroll-snap-align: start;
    }

    .variant-picker-thumb-wrap .thumb-img {
        width: 100%;
        height: 100%;
    }

    /* Fila de badges simple (principales sobre la imagen, secundarios debajo
       del precio) -- SIN el auto-hide-si-no-entra de ".badge-row"
       (components/badge-row.blade.php): ese componente mide con
       ResizeObserver en su propio x-init, que corre ANTES de que Alpine
       expanda los x-for hijos con los badges reales (el x-init de un elemento
       se procesa antes de que Alpine descienda a sus hijos), así que la
       medición siempre veía 0 badges. Server ya manda como mucho 2 badges por
       grupo (ver Product::quickViewPayload()) con nombres cortos, así que el
       caso "no entran los 2" es infrecuente -- se acepta esa diferencia
       puntual en vez de duplicar la lógica de medición acá. */
    .variant-picker-badge-row {
        display: flex;
        align-items: center;
        gap: var(--spacing-xs);
    }
</style>

<script>
    // Arrastrar con el mouse (drag-to-scroll) para los carruseles del modal de
    // vista rápida Y del detalle de producto completo: las miniaturas (acá
    // abajo) y la grilla de presentaciones. Un solo Alpine.data registrado acá
    // porque este componente vive montado UNA sola vez en el layout, así que
    // "pdDragScroll" queda disponible en cualquier página. Acepta un eje
    // opcional ("x" default, o "y" para el scroll vertical de las miniaturas
    // del PDP): x-data="pdDragScroll" (bare) usa "x"; x-data="pdDragScroll('y')"
    // usa "y".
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

    <div class="variant-picker-overlay" :class="{ 'is-open': show }" @click="close()"></div>

    {{-- MOBILE: bottom sheet -- bottom-sheet-panel: ver bottomSheetDragHandle en
         layouts/app.blade.php, misma clase que .checkout-payment-info (checkout.blade.php)
         para que el handle de abajo pueda ubicar este panel vía closest() sin acoplarse al
         nombre concreto de cada sheet. --}}
    <div class="variant-picker-sheet bottom-sheet-panel d-md-none" :class="{ 'is-open': show }">
        <template x-if="product">
            <div>
                {{-- Handle arrastrable (mouse y touch, ver bottomSheetDragHandle en
                         layouts/app.blade.php): un arrastre hacia abajo que supere el umbral
                         cierra el sheet (close(), definido en el x-data raíz de este
                         componente, arriba), uno corto rebota de vuelta. --}}
                <div class="variant-picker-handle" x-data="bottomSheetDragHandle" x-init="dragInit()"
                    @mousedown="dragStart($event)" @touchstart="dragStart($event)"
                    @mousemove.window="dragMove($event)" @touchmove.window="dragMove($event)"
                    @mouseup.window="dragEnd()" @touchend.window="dragEnd()" @touchcancel.window="dragEnd()"
                    @bottom-sheet-dismiss="close()"></div>

                <p class="mb-1 text-uppercase fw-medium" style="font-size:0.68rem;letter-spacing:2px;color:var(--color-primary);" x-text="product.brand"></p>
                <h6 class="fw-semibold mb-3" style="color: #2b170f;" x-text="product.name"></h6>

                <span class="d-block mb-2 text-muted" style="font-size: 0.8rem;">{{ __('producto.variant_section_title') }}</span>

                <template x-for="variant in product.variants" :key="variant.name">
                    <button type="button" @click="selectVariant(variant.name)" :disabled="variant.outOfStock"
                        class="variant-picker-row" :class="{ 'is-selected': selectedVariant === variant.name, 'pd-variant-card--out-of-stock': variant.outOfStock }">
                        <span class="d-flex flex-column align-items-start">
                            <span class="variant-picker-row-name" x-text="variant.name"></span>
                            <span x-show="!variant.outOfStock && variant.qtyInCart > 0" class="variant-picker-row-in-cart" x-text="'{{ __('producto.already_in_cart') }}'.replace(':qty', variant.qtyInCart)"></span>
                        </span>
                        <span x-show="variant.outOfStock" class="pd-variant-discount-badge pd-variant-discount-badge--agotado" style="position: static;">{{ __('producto.out_of_stock_badge') }}</span>
                        <span x-show="!variant.outOfStock">
                            <span x-show="variant.hasDiscount" class="variant-picker-row-oldprice" x-text="money(variant.original)"></span>
                            <span class="variant-picker-row-price" x-text="money(variant.effective)"></span>
                        </span>
                    </button>
                </template>

                <button type="button" @click="addToCart()" :disabled="!selectedVariant || adding || (selectedInfo && selectedInfo.outOfStock)"
                    class="btn btn-secondary rounded-pill w-100 mt-2 d-flex align-items-center justify-content-center gap-2">
                    <span class="material-symbols-rounded material-symbols-filled">add</span> Agregar
                </button>
            </div>
        </template>
    </div>

    {{-- DESKTOP: modal centrado, estilo Ripley --}}
    <div class="variant-picker-modal d-none d-md-flex" :class="{ 'is-open': show }">
        <template x-if="product">
            <div class="variant-picker-modal-box">
                <button type="button" class="icon-close-btn position-absolute"
                    style="top: 1rem; right: 1rem; z-index: 2;"
                    @click="close()" aria-label="Cerrar">
                    <x-icon-close aria-hidden="true" />
                </button>

                <div class="row g-0">
                    <div class="col-5 p-3">
                        {{-- Badges Principales superpuestos sobre la imagen -- misma posición
                             y clase (".product-card-badges") que en /tienda y el detalle de
                             producto completo, para que se vean igual en los tres lugares.
                             No usa <x-badge> (resources/views/components/badge.blade.php):
                             ese componente resuelve color/nombre server-side desde un $badge
                             Eloquent, pero acá el listado sale 100% de Alpine/JS
                             (product.principalBadges, ver Product::quickViewPayload()) porque
                             este modal no tiene un $product del lado del servidor sobre el que
                             iterar (mismo motivo documentado más abajo para el buy box). Mismas
                             clases CSS que <x-badge size="l"> emite (pd-badge pd-badge-l), para
                             que el tamaño quede idéntico. --}}
                        {{-- Badges sobre la imagen: si hay presentación elegida, usa
                             selectedInfo.badges (ya resuelto server-side contra el stock
                             de ESA variante -- Agotado/Últimas unidades, ver
                             Product::quickViewPayload()/principalBadgesParaListado()); si
                             no hay nada elegido todavía, product.principalBadges (los
                             reales, sin resolver contra stock -- mismo criterio que
                             ProductDetail cuando hasVariants() && !selectedVariant). --}}
                        <div class="position-relative variant-picker-gallery-main-wrap">
                            <div class="product-card-badges variant-picker-badge-row" style="position: absolute; top: 10px; left: 10px; right: 10px; z-index: 2;">
                                <template x-for="badge in (selectedInfo ? selectedInfo.badges : product.principalBadges)" :key="badge.name">
                                    <span class="pd-badge pd-badge-l" :class="badge.cssClass" x-text="badge.name"></span>
                                </template>
                            </div>
                            <img id="variantPickerMainImage" :src="product.images[0]" :alt="product.name" class="variant-picker-gallery-main" :class="{ 'product-gallery-main--out-of-stock': selectedInfo && selectedInfo.outOfStock }">
                        </div>

                        <template x-if="product.images.length > 1">
                            <div
                                class="variant-picker-thumbs custom-scrollbar"
                                x-data="pdDragScroll"
                                x-on:mousedown="dragStart($event)"
                                x-on:mousemove.window="dragMove($event)"
                                x-on:mouseup.window="dragEnd()"
                                x-on:mouseleave="dragEnd()"
                                x-on:dragstart.prevent
                                x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
                                :class="{ 'is-dragging': dragging, 'variant-picker-thumbs--out-of-stock': selectedInfo && selectedInfo.outOfStock }"
                            >
                                <template x-for="(img, i) in product.images" :key="i">
                                    <div class="variant-picker-thumb-wrap">
                                        <img :src="img" class="thumb-img" :class="{ active: i === 0 }" alt="{{ __('producto.thumbnail_alt') }}" @click="changeMainImage($event.target, 'variantPickerMainImage')">
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="col-7 p-3 d-flex flex-column justify-content-start">
                        {{-- Núcleo del buy box (marca+nombre, presentaciones, precio) --
                             réplica en Alpine de product-buybox-core.blade.php (mismas
                             clases ".pd-*", CSS en public/css/style.css) -- ese componente
                             es Blade/Livewire puro (@foreach, wire:click), no se reusa
                             directo acá porque este modal ya no tiene un $product del
                             lado del servidor sobre el que iterar. product-detail.blade.php
                             (detalle de producto completo) sigue usando el componente
                             Blade original, sin cambios. --}}
                        <div>
                            <p x-show="product.brand" class="mb-1 text-uppercase fw-medium" style="font-size:0.72rem;letter-spacing:2px;color:var(--color-primary);" x-text="product.brand"></p>
                            <h2 class="mb-1" style="color: var(--color-text-main);font-size:1.3rem;line-height:1.2;" x-text="product.name"></h2>

                            <p x-show="product.descriptionShort" class="pd-buybox-description mb-2" x-text="product.descriptionShort"></p>

                            <div class="mt-2">
                                <span class="pd-variant-title d-block" style="margin-bottom:8px;font-size:0.9rem;font-weight:700;">
                                    {{ __('producto.variant_section_title') }}
                                    <template x-if="!selectedVariant">
                                        <span>: <span class="pd-variant-title-hint">{{ __('producto.variant_select_hint') }}</span></span>
                                    </template>
                                </span>
                                <div
                                    class="pd-variant-grid pd-variant-grid--carousel custom-scrollbar mb-2"
                                    x-data="pdDragScroll"
                                    x-on:mousedown="dragStart($event)"
                                    x-on:mousemove.window="dragMove($event)"
                                    x-on:mouseup.window="dragEnd()"
                                    x-on:mouseleave="dragEnd()"
                                    x-on:dragstart.prevent
                                    x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
                                    :class="{ 'is-dragging': dragging }"
                                >
                                    <template x-for="variant in product.variants" :key="variant.name">
                                        <button
                                            type="button"
                                            @click="selectVariant(variant.name)"
                                            :disabled="variant.outOfStock"
                                            class="pd-variant-card pd-variant-card--compact"
                                            :class="{ 'is-selected': selectedVariant === variant.name, 'pd-variant-card--out-of-stock': variant.outOfStock }">
                                            <span x-show="variant.outOfStock" class="pd-variant-discount-badge pd-variant-discount-badge--agotado">{{ __('producto.out_of_stock_badge') }}</span>
                                            <span x-show="!variant.outOfStock && variant.hasDiscount" class="pd-variant-discount-badge" x-text="'-' + variant.discountPercent + '%'"></span>
                                            {{-- Cuánto de ESTA presentación puntual ya tiene el cliente en el
                                                 carrito -- viene resuelto server-side en Product::quickViewPayload()
                                                 (lee session('cart') directo, no duplica esa fuente de verdad).
                                                 Ocupa el mismo rincón que antes tenía el check de "seleccionado"
                                                 (ahora es el radio de abajo, dentro del bloque de precio) --
                                                 absolute, no empuja el alto de la tarjeta. Solo se muestra si ya
                                                 agregó algo. --}}
                                            <span x-show="variant.qtyInCart > 0" class="pd-variant-qty-badge" x-text="variant.qtyInCart"></span>
                                            {{-- Fila [nombre+precio | radio] -- el radio vive como HERMANO del
                                                 bloque de texto (no adentro de ".pd-variant-price-wrap") para que
                                                 el "align-items: center" de ".pd-variant-card-content" lo centre
                                                 verticalmente contra TODO el bloque (nombre + precio), no solo
                                                 contra la línea de precio -- si viviera dentro de price-wrap,
                                                 quedaba centrado más abajo que el recuadro completo. El "gap" de
                                                 ".pd-variant-card-content" (no "ms-auto" en el radio) le reserva
                                                 aire fijo del precio aunque el precio con descuento (tachado +
                                                 final, más ancho) casi llene la tarjeta. El click sigue
                                                 burbujeando al botón (selectVariant ya maneja la selección), el
                                                 radio es solo la representación visual. --}}
                                            <span class="pd-variant-card-content">
                                                <span class="pd-variant-text-col d-flex flex-column align-items-start">
                                                    <span class="pd-variant-name" x-text="variant.name"></span>
                                                    <span class="pd-variant-price-wrap">
                                                        <span x-show="variant.hasDiscount" class="pd-variant-price-old" x-text="money(variant.original)"></span>
                                                        <span class="pd-variant-price" x-text="money(variant.effective)"></span>
                                                    </span>
                                                </span>
                                                <input type="radio" class="form-check-input pd-variant-radio"
                                                    :name="'pd-variant-' + product.id" :checked="selectedVariant === variant.name"
                                                    :aria-label="variant.name" tabindex="-1">
                                            </span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="mt-2 pd-price-block" style="min-height:40px;">
                                {{-- Línea superior (etiqueta "Desde" / precio tachado) -- se mantiene
                                     siempre en el DOM y reserva su alto con visibility:hidden cuando
                                     no aplica, para que el bloque de precio no cambie de altura al
                                     cambiar de presentación (evita CLS). --}}
                                <span class="pd-price-top-line"
                                    :class="{
                                        'pd-from-label': !selectedVariant,
                                        'pd-old-price': !!selectedVariant,
                                        'pd-price-top-line--hidden': selectedVariant && !(selectedInfo && selectedInfo.hasDiscount),
                                    }"
                                    x-text="!selectedVariant ? '{{ __('producto.price_from') }}' : (selectedInfo && selectedInfo.hasDiscount ? money(selectedInfo.original) : ' ')"
                                ></span>

                                <div class="d-flex align-items-center flex-wrap gap-3 mb-1">
                                    <span class="pd-price" x-text="!selectedVariant ? money(product.catalogPrice) : money(selectedInfo.effective)"></span>

                                    {{-- No usa <x-discount-badge>: mismo motivo que los badges
                                         Principales de arriba (Alpine puro, sin $percentage
                                         server-side). Mismas clases que <x-discount-badge size="l">
                                         emite (pd-discount-badge pd-discount-badge-l). --}}
                                    <span x-show="selectedVariant && selectedInfo && selectedInfo.hasDiscount" class="pd-discount-badge pd-discount-badge-l" x-text="selectedInfo ? ('-' + selectedInfo.discountPercent + '%') : ''"></span>
                                </div>

                                {{-- Badges Secundarios — mismo estilo que en la tarjeta de listado,
                                     independientes de los badges Principales (superpuestos sobre la
                                     imagen, fuera de este bloque). No usa <x-badge>, mismo motivo
                                     que los Principales de arriba. --}}
                                <template x-if="product.secundarioBadges.length > 0 && !(selectedInfo && selectedInfo.outOfStock)">
                                    <div class="variant-picker-badge-row mt-2">
                                        <template x-for="badge in product.secundarioBadges" :key="badge.name">
                                            <span class="pd-badge pd-badge-l" :class="badge.cssClass" x-text="badge.name"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Selector de cantidad -- idéntico al del detalle de producto
                             completo (".herrera-qty.qty-detail"), ver product-detail.blade.php.
                             mt-4 (no mt-2) a propósito: el carrusel de arriba tiene alto FIJO
                             (2 filas, sin importar cuántas presentaciones tenga el producto),
                             lo que dejó margen de sobra para separar el selector de cantidad de
                             las presentaciones y de los botones de abajo sin arriesgar el
                             scroll vertical que el modal no puede tener. --}}
                        {{-- maxQty/outOfStock: mismo criterio que product-detail.blade.php --
                             selectedInfo.available topa el "+", selectedInfo.outOfStock
                             bloquea todo el selector. Sin presentación elegida todavía
                             (selectedInfo null), se deja libre -- "Agregar al carrito" ya
                             está bloqueado por !selectedVariant en ese caso. --}}
                        <div class="herrera-qty qty-detail flex-shrink-0 mt-4" :class="{ 'herrera-qty--out-of-stock': selectedInfo && selectedInfo.outOfStock }">
                            <button type="button" class="qty-btn" @click="if (quantity > 1) quantity--" :disabled="(selectedInfo && selectedInfo.outOfStock) || quantity <= 1">
                                <span class="material-symbols-rounded fs-5">remove</span>
                            </button>
                            <input type="number" x-model="quantity" class="qty-input" min="1" step="1" readonly :disabled="selectedInfo && selectedInfo.outOfStock">
                            <button type="button" class="qty-btn" @click="if (!selectedInfo || quantity < selectedInfo.available) quantity++" :disabled="(selectedInfo && selectedInfo.outOfStock) || (selectedInfo && quantity >= selectedInfo.available)">
                                <span class="material-symbols-rounded fs-5">add</span>
                            </button>
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button" @click="addToCart()" :disabled="!selectedVariant || adding || (selectedInfo && selectedInfo.outOfStock)"
                                class="btn pd-btn-add-to-cart flex-grow-1 m-0">{{ __('producto.add_to_cart') }}</button>
                            <button type="button" @click="buyNow()" :disabled="!selectedVariant || adding || (selectedInfo && selectedInfo.outOfStock)"
                                class="btn pd-btn-outline flex-grow-1 m-0">{{ __('producto.buy_now') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
