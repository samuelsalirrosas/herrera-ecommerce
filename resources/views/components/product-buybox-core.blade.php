@props([
    'product',
    'selectedVariant' => null,
    'currentPrice' => null,
    'currentOriginalPrice' => null,
    'currentHasDiscount' => false,
    // Modificadores de la grilla/tarjeta de presentaciones -- tanto el modal
    // de vista rápida como el detalle de producto completo pasan
    // ".pd-variant-grid--carousel" (mismo carrusel de 2 filas + drag-scroll
    // en ambos) y ".pd-variant-card--compact" (misma tarjeta apilada,
    // nombre arriba/precio abajo, en ambos). Quedan como props en vez de
    // hardcodeadas porque en teoría un tercer contexto (ej. una vista sin
    // scroll horizontal) podría no pasarlas y quedarse con el layout base.
    'variantGridClass' => '',
    'variantCardClass' => '',
    // Ritmo vertical compacto -- SOLO el modal de vista rápida lo activa,
    // porque no puede scrollear verticalmente (ver ".variant-picker-modal-box"):
    // título más chico, menos margen entre bloques y el bloque de precio con
    // menos alto reservado. El detalle de producto completo NO lo pasa (tiene
    // scroll de página normal) y mantiene el espaciado/tipografía del título
    // normal -- aunque sí comparte la tarjeta apilada de arriba.
    'compact' => false,
    // Descripción corta debajo del título -- la pasan ambos lados. En el
    // detalle de producto completo esto SÍ duplica la descripción (la
    // completa sigue más abajo en ".pd-grid-techsheet"/".pd-grid-description"),
    // a propósito: un teaser corto arriba, junto al precio, más el detalle
    // completo más abajo en la ficha técnica.
    'showDescription' => false,
    // Arrastrar con el mouse para deslizar la grilla de presentaciones --
    // la pasan ambos lados, porque ambos usan ".pd-variant-grid--carousel"
    // (que sí scrollea horizontalmente en los 2 contextos).
    'dragScroll' => false,
    // Cuánto de CADA presentación ya hay en el carrito -- keyed por cart_id
    // ("{id}-{variante sin espacios}"), ver ProductDetail::$cartQuantities.
    // El modal de vista rápida no pasa esta prop (usa su propio "qtyInCart" ya
    // resuelto en Product::quickViewPayload(), leído directo en Alpine, no vía
    // este componente Blade) -- default [] así el badge simplemente no aparece
    // en cualquier otro contexto que no la pase.
    'cartQuantities' => [],
    // Stock disponible de CADA presentación (name => unidades), ver
    // ProductDetail::$stockPorVariante -- gatea el estado "Agotado" de cada
    // tarjeta de la grilla (deshabilitada, badge de descuento reemplazado).
    // Default [] (el modal de vista rápida todavía no lo pasa, ver
    // VariantPicker -- quickViewPayload() no trae stock): sin esto, ninguna
    // tarjeta se marca agotada, mismo comportamiento que tenía antes.
    'stockPorVariante' => [],
    // Producto/presentación ACTUAL sin stock (ver ProductDetail::$isOutOfStock)
    // -- oculta los badges Secundarios de abajo, mismo criterio que ya usa
    // /tienda ($hideSecundarioBadges en product-info-block.blade.php): "Agotado"
    // ya es el único mensaje que importa, no debe competir con "Envío gratis"
    // u otro badge. Default false: el modal de vista rápida no se ve afectado.
    'outOfStock' => false,
])

{{-- Núcleo del buy box: marca+nombre, grilla de presentaciones y bloque de
     precio. Compartido entre el detalle de producto completo
     (product-detail.blade.php, dentro de ".pd-grid-buybox") y el modal de
     vista rápida (variant-picker.blade.php) -- el CSS (.pd-variant-*,
     .pd-price-*, .pd-badge-l) vive en public/css/style.css, no en un
     <style> de una sola vista, justamente porque ambos lo usan. El método
     Livewire "selectVariant($name)" al que apunta el wire:click de abajo
     existe con la misma firma en ambos componentes (ProductDetail y
     VariantPicker). --}}
<div {{ $attributes }}>
    @if($product->brand)
    <p class="mb-1 text-uppercase fw-medium" style="font-size:0.72rem;letter-spacing:2px;color:var(--color-primary);">{{ $product->brand }}</p>
    @endif
    <h2 class="{{ $compact ? 'mb-1' : 'mb-3' }}" style="color: var(--color-text-main); {{ $compact ? 'font-size:1.3rem;line-height:1.2;' : '' }}">{{ $product->name }}</h2>

    @if($showDescription && $product->description)
    {{-- strip_tags: la descripción se guarda como HTML (ver el "{!! !!}" de
         la Ficha Técnica en product-detail.blade.php) -- acá es solo texto
         plano recortado, el ".pd-buybox-description" de abajo la limita
         visualmente a 2 líneas como red de seguridad adicional. --}}
    <p class="pd-buybox-description {{ $compact ? 'mb-2' : 'mb-3' }}">{{ \Illuminate\Support\Str::limit(strip_tags($product->description), 160) }}</p>
    @endif

    @if($product->hasVariants())
    <div class="{{ $compact ? 'mt-2' : 'mt-3' }}">
        <span class="pd-variant-title d-block" style="{{ $compact ? 'margin-bottom:8px;font-size:0.9rem;font-weight:700;' : '' }}">{{ __('producto.variant_section_title') }}@if(!$selectedVariant): <span class="pd-variant-title-hint">{{ __('producto.variant_select_hint') }}</span>@endif</span>
        <div
            class="pd-variant-grid {{ $variantGridClass }} mb-2"
            @if($dragScroll)
            {{-- Arrastrar con el mouse -- "pdDragScroll" es un Alpine.data
                 registrado globalmente en variant-picker.blade.php (montado una
                 sola vez en el layout, en toda página), reusado acá para no
                 duplicar la misma lógica de arrastre 2 veces. "moved" distingue
                 un drag real de un simple click: si el cursor se movió más de
                 unos pocos px entre mousedown y mouseup, el click.capture de
                 abajo cancela el click que llegaría al <button> de la tarjeta,
                 para que soltar después de arrastrar no dispare "selectVariant"
                 por accidente. mousemove y mouseup escuchan en ".window" (no
                 solo en el elemento) para seguir arrastrando aunque el cursor
                 salga de la grilla mientras el botón sigue presionado. --}}
            x-data="pdDragScroll"
            x-on:mousedown="dragStart($event)"
            x-on:mousemove.window="dragMove($event)"
            x-on:mouseup.window="dragEnd()"
            x-on:mouseleave="dragEnd()"
            x-on:dragstart.prevent
            x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
            :class="{ 'is-dragging': dragging }"
            @endif
        >
            @foreach($product->variants as $variant)
            @php
                $variantInfo = $product->variantPriceInfo($variant);
                // Mismo cart_id "{id}-{variante sin espacios}" que arma
                // ProductDetail::addToCart()/VariantPicker::cartId() -- ver
                // ProductDetail::$cartQuantities.
                $variantCartId = $product->id . '-' . str_replace(' ', '', $variant['name']);
                $variantQtyInCart = (int) ($cartQuantities[$variantCartId] ?? 0);
                // null (no [] vacío) cuando $stockPorVariante no trae esta
                // variante -- distingue "no tengo el dato" (modal de vista
                // rápida, prop sin pasar) de "el dato dice 0" (sí sin stock).
                $variantAvailable = array_key_exists($variant['name'], $stockPorVariante) ? $stockPorVariante[$variant['name']] : null;
                $variantOutOfStock = $variantAvailable !== null && $variantAvailable <= 0;
            @endphp
            {{-- $variantOutOfStock (ver Requerimiento: "Variantes Agotadas"):
                 recuadro bloqueado para selección -- disabled nativo, no solo
                 visual, así wire:click ni siquiera dispara (el navegador nunca
                 emite el evento click de un botón disabled). El badge de
                 descuento (si tuviera) se OCULTA y se reemplaza por "Agotado"
                 sobre el mismo recuadro -- mismo texto/color que el badge
                 automático de /tienda (.badge-agotado), reusando la posición
                 ya definida por .pd-variant-discount-badge (arriba a la
                 izquierda) en vez de inventar una nueva. --}}
            <button
                type="button"
                wire:click="selectVariant('{{ $variant['name'] }}')"
                @disabled($variantOutOfStock)
                class="pd-variant-card {{ $variantCardClass }} {{ $selectedVariant === $variant['name'] ? 'is-selected' : '' }} {{ $variantOutOfStock ? 'pd-variant-card--out-of-stock' : '' }}">
                @if($variantOutOfStock)
                <span class="pd-variant-discount-badge pd-variant-discount-badge--agotado">{{ __('producto.out_of_stock_badge') }}</span>
                @elseif($variantInfo['has_discount'])
                <span class="pd-variant-discount-badge">-{{ \App\Models\Product::discountPercent($variantInfo['original'], $variantInfo['effective']) }}%</span>
                @endif
                {{-- Cuánto de ESTA presentación puntual ya tiene el cliente en el
                     carrito -- mismo indicador/rincón que usa el modal de vista
                     rápida (ver ".pd-variant-qty-badge" en public/css/style.css),
                     acá resuelto vía ProductDetail::$cartQuantities en vez de
                     Product::quickViewPayload() (este componente ya vive en una
                     request Livewire normal). Solo se muestra si ya agregó algo. --}}
                @if($variantQtyInCart > 0)
                @php
                    $variantQtyTooltip = $variantQtyInCart === 1
                        ? __('producto.qty_in_cart_tooltip_one')
                        : __('producto.qty_in_cart_tooltip_other', ['qty' => $variantQtyInCart]);
                @endphp
                <span
                    x-data="{
                        show: false,
                        top: 0,
                        left: 0,
                        placement: 'top',
                        showTimer: null,
                        // Mismo mecanismo de posicionamiento que el componente
                        // truncate-tooltip (ver ese archivo) -- calcula el punto
                        // final ANTES de mostrar, con setTimeout de por medio
                        // para no abrir el tooltip en un simple paso del mouse.
                        // Sin la comprobación de truncado de ese componente: acá
                        // el tooltip no depende de que el texto se corte, siempre
                        // aplica mientras el badge esté visible (ya gateado por
                        // el condicional de PHP de arriba, variantQtyInCart > 0).
                        openWithDelay() {
                            clearTimeout(this.showTimer);
                            this.showTimer = setTimeout(() => {
                                const rect = this.$el.getBoundingClientRect();
                                const ttHeight = this.$refs.qtyTooltip.offsetHeight;
                                this.placement = rect.top > (ttHeight + 16) ? 'top' : 'bottom';
                                // Centrado sobre el badge (chico y redondo, a
                                // diferencia del bloque de texto del componente
                                // truncate-tooltip) -- 20 es la mitad del ancho de
                                // la flecha del tooltip más su offset fijo
                                // (left: 16px + mitad de 8px).
                                this.left = rect.left + (rect.width / 2) - 20;
                                this.top = this.placement === 'top' ? (rect.top - ttHeight - 8) : (rect.bottom + 8);
                                this.show = true;
                            }, 250);
                        },
                        closeNow() {
                            clearTimeout(this.showTimer);
                            this.show = false;
                        }
                    }"
                    x-on:mouseenter="openWithDelay()"
                    x-on:mouseleave="closeNow()"
                    class="pd-variant-qty-badge"
                >{{ $variantQtyInCart }}
                    {{-- Teletransportado a <body>, mismo motivo que
                         <x-truncate-tooltip>: si se queda dentro de la tarjeta, el
                         overflow-x:auto de ".pd-variant-grid--carousel" (ver ese
                         comentario en style.css) lo recorta. --}}
                    <template x-teleport="body">
                        <div
                            x-ref="qtyTooltip"
                            x-bind:style="{ top: top + 'px', left: left + 'px', opacity: show ? 1 : 0 }"
                            style="position: fixed; z-index: 1000; opacity: 0; pointer-events: none; transition: opacity 0.15s ease;"
                            class="truncate-tooltip"
                            x-bind:class="placement === 'top' ? 'is-top' : 'is-bottom'"
                        >{{ $variantQtyTooltip }}<span class="truncate-tooltip-arrow"></span></div>
                    </template>
                </span>
                @endif
                {{-- Fila [nombre+precio | radio] -- mismo criterio que en la tarjeta
                     Alpine del modal de vista rápida (variant-picker.blade.php): el
                     radio reemplaza al check de "seleccionado" y vive como hermano
                     del bloque de texto dentro de ".pd-variant-card-content", para
                     que su "align-items: center" lo centre verticalmente contra TODO
                     el bloque (nombre + precio), no solo contra la línea de precio.
                     CSS compartido en public/css/style.css (".pd-variant-*"), ya
                     usado por ambas tarjetas. --}}
                <span class="pd-variant-card-content">
                    <span class="pd-variant-text-col d-flex flex-column align-items-start">
                        <span class="pd-variant-name">{{ $variant['name'] }}</span>
                        <span class="pd-variant-price-wrap">
                            @if($variantInfo['has_discount'])
                            <span class="pd-variant-price-old">S/ {{ number_format($variantInfo['original'], 2) }}</span>
                            @endif
                            <span class="pd-variant-price">S/ {{ number_format($variantInfo['effective'], 2) }}</span>
                        </span>
                    </span>
                    <input type="radio" class="form-check-input pd-variant-radio"
                        name="pd-variant-{{ $product->id }}"
                        {{ $selectedVariant === $variant['name'] ? 'checked' : '' }}
                        aria-label="{{ $variant['name'] }}" tabindex="-1">
                </span>
            </button>
            @endforeach
        </div>
    </div>
    @endif

    <div class="{{ $compact ? 'mt-2' : 'mt-3' }} pd-price-block" style="{{ $compact ? 'min-height:40px;' : '' }}">
        @php
            $showFromLabel = $product->hasVariants() && !$selectedVariant;
            $range = $showFromLabel ? $product->catalogPriceInfo() : null;
        @endphp

        {{-- Línea superior (etiqueta "Desde" / precio tachado) -- se mantiene
             siempre en el DOM y reserva su alto con visibility:hidden cuando
             no aplica, para que el bloque de precio no cambie de altura al
             cambiar de presentación (evita CLS). --}}
        <span class="pd-price-top-line {{ $showFromLabel ? 'pd-from-label' : 'pd-old-price' }} {{ ($showFromLabel || $currentHasDiscount) ? '' : 'pd-price-top-line--hidden' }}">
            @if($showFromLabel)
                {{ __('producto.price_from') }}
            @elseif($currentHasDiscount)
                S/ {{ number_format($currentOriginalPrice, 2) }}
            @else
                &nbsp;
            @endif
        </span>

        <div class="d-flex align-items-center flex-wrap gap-3 mb-1">
            <span class="pd-price">
                @if($showFromLabel)
                    S/ {{ number_format($range['price'], 2) }}
                @else
                    S/ {{ number_format($currentPrice, 2) }}
                @endif
            </span>

            @if(!$showFromLabel && $currentHasDiscount)
            <x-discount-badge :percentage="\App\Models\Product::discountPercent($currentOriginalPrice, $currentPrice)" size="l" />
            @endif
        </div>

        {{-- Badges Secundarios — mismo estilo que en la tarjeta de listado,
             independientes de los badges Principales (superpuestos sobre la
             imagen, fuera de este componente). Ocultos cuando la presentación
             actual está sin stock ($outOfStock) -- mismo criterio que /tienda
             ($hideSecundarioBadges en product-info-block.blade.php): "Agotado"
             ya es el único mensaje que importa acá, no debe competir con
             "Envío gratis" u otro badge. --}}
        @if($product->secundarioBadges->isNotEmpty() && !$outOfStock)
        <x-badge-row class="gap-2 mt-2">
            @foreach(\App\Models\Badge::sortForDisplay($product->secundarioBadges)->take(2) as $badge)
            <x-badge :badge="$badge" size="l" />
            @endforeach
        </x-badge-row>
        @endif
    </div>
</div>
