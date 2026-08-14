<div class="pd-detail-page">
    <style>
        .pd-divider {
            border: none;
            border-top: 1px solid #e5ded4;
            margin: 1.85rem 0;
        }

        .pd-section-title {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--color-text-main);
            margin-bottom: var(--spacing-md);
        }

        /* Layout principal del PDP: grilla con áreas nombradas en vez de row/col de
           Bootstrap -- así la Ficha Técnica y la descripción larga pueden vivir en la
           columna izquierda en desktop (debajo de la galería) sin que en mobile el orden
           de apilado quede atado al orden del DOM. En mobile todas las áreas colapsan a
           una sola columna en el orden en que están declaradas en grid-template-areas
           (Imagen -> Compra -> Ficha Técnica -> Descripción), sin importar dónde vive
           cada bloque en el HTML. */
        .pd-product-grid {
            display: grid;
            grid-template-columns: 1fr;
            grid-template-areas:
                "gallery"
                "buybox"
                "techsheet";
        }

        .pd-grid-gallery {
            grid-area: gallery;
            margin-bottom: 2rem;
        }

        .pd-grid-buybox {
            grid-area: buybox;
        }

        /* ".pd-grid-techsheet" (Ficha Técnica + descripción, con card blanca) y
           ".pd-grid-description" (solo descripción, sin Ficha Técnica que mostrar) son
           mutuamente excluyentes -- comparten la misma área del grid porque nunca se
           renderizan los dos a la vez. */
        .pd-grid-techsheet,
        .pd-grid-description {
            grid-area: techsheet;
            margin-top: 2rem;
        }

        /* Misma altura de borde/radio que ".product-gallery-main" (la imagen principal
           de arriba) y mismo tratamiento que ".delivery-card-container" (cuadro de Envío
           de la columna derecha), para que se sienta como un módulo consistente. */
        .pd-grid-techsheet {
            background-color: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.08);
            border-radius: var(--radius-md);
            padding: 1.75rem;
        }

        .pd-techsheet-description {
            margin-top: 1.75rem;
        }

        /* Desde 768px (".flex-md-row" en la galería) las miniaturas se ponen al costado
           de la imagen principal (80px + gap-3/16px de por medio), así que el borde
           izquierdo de la imagen queda desplazado respecto al borde izquierdo de la
           columna. Sin este margen, la card de Ficha Técnica (que sí ocupa toda la
           columna) queda "adelantada" respecto a la imagen -- este offset la alinea con
           el borde real de la imagen, no con el de las miniaturas. */
        @media (min-width: 768px) {
            .pd-grid-techsheet,
            .pd-grid-description {
                margin-left: 96px;
            }
        }

        @media (min-width: 992px) {
            .pd-product-grid {
                grid-template-columns: 7fr 5fr;
                column-gap: 3rem;
                align-items: start;
                grid-template-areas:
                    "gallery   buybox"
                    "techsheet buybox";
            }

            .pd-grid-gallery {
                margin-bottom: 0;
            }

            .pd-grid-techsheet {
                padding: 2rem;
            }
        }

        .pd-features-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: var(--spacing-lg, 24px);
        }

        .pd-features-accent {
            flex-shrink: 0;
            width: 4px;
            height: 24px;
            background-color: var(--color-primary);
            border-radius: 4px;
        }

        .pd-features-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--color-text-main);
        }

        .pd-features-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            max-height: 460px;
            overflow-y: auto;
            padding: 0.25rem;
            align-content: start;
        }

        @media (min-width: 768px) {
            .pd-features-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 992px) {
            .pd-features-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .pd-feature-row {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 0.85rem 1rem;
            background-color: var(--color-bg-cream);
            border: 1px solid var(--color-border-subtle);
            border-radius: var(--radius-md);
        }

        .pd-feature-key {
            text-transform: uppercase;
            font-size: 0.68rem;
            font-weight: 500;
            letter-spacing: 0.8px;
            color: #8c8c8c;
        }

        .pd-feature-value {
            font-size: 0.92rem;
            font-weight: 600;
            text-align: left;
            color: var(--color-text-main);
        }

        .pd-features-grid::-webkit-scrollbar {
            width: 4px;
        }

        .pd-features-grid::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .pd-features-grid::-webkit-scrollbar-thumb {
            background: #dcdcdc;
            border-radius: 4px;
        }

        .pd-features-grid::-webkit-scrollbar-thumb:hover {
            background: #c8c8c8;
        }

        .pd-breadcrumb-link {
            transition: color 0.15s ease;
        }

        .pd-breadcrumb-link:hover {
            color: var(--color-primary) !important;
        }
    </style>

    {{-- Modal de cálculo de costo de envío -- departamento/provincia/distrito por
         nombre, misma jerarquía y misma fuente (Ubigeo) que el Repeater de
         ShippingZoneResource en Filament, resuelto contra ShippingZone::resolverPara().
         wire:ignore.self evita que el morph de Livewire pelee con las clases/estilos
         que Bootstrap añade al abrir/cerrar el modal. --}}
    <div class="modal fade" id="shippingModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-xl);">
                <div class="modal-header border-0 pb-0 px-4 pt-4">
                    <h5 class="modal-title fw-semibold" style="color: var(--color-text-main);">{{ __('producto.shipping_modal_title') }}</h5>
                    <button type="button" class="icon-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <x-icon-close aria-hidden="true" />
                    </button>
                </div>
                <div class="modal-body pt-4 px-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-main">{{ __('producto.department_label') }}</label>
                        <select wire:model.live="modalDepartamento" class="form-select rounded-pill border-light bg-light px-4">
                            <option value="">{{ __('producto.select_department') }}</option>
                            @foreach($modalDepartamentos as $dep)
                            <option value="{{ $dep['nombre'] }}">{{ $dep['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-main">{{ __('producto.province_label') }}</label>
                        <select wire:model.live="modalProvincia" class="form-select rounded-pill border-light bg-light px-4" @if(empty($modalProvincias)) disabled @endif>
                            <option value="">{{ __('producto.select_province') }}</option>
                            @foreach($modalProvincias as $prov)
                            <option value="{{ $prov['nombre'] }}">{{ $prov['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-main">{{ __('producto.district_label') }}</label>
                        <select wire:model.live="modalDistrito" class="form-select rounded-pill border-light bg-light px-4" @if(empty($modalDistritos)) disabled @endif>
                            <option value="">{{ __('producto.select_district') }}</option>
                            @foreach($modalDistritos as $dist)
                            <option value="{{ $dist['nombre'] }}">{{ $dist['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($modalDistrito)
                        @if($modalShippingZone)
                        <div class="province-item">
                            <div>
                                <div class="fw-semibold text-main">{{ $modalShippingZone->name }}</div>
                                <div class="small text-muted">{{ $modalShippingZone->eta_text }}</div>
                            </div>
                            <strong class="text-main">S/ {{ number_format($modalShippingZone->price, 2) }}</strong>
                        </div>
                        @else
                        <p class="small text-muted mb-0">{{ __('producto.no_shipping_zone_found') }}</p>
                        @endif
                    @endif
                </div>
                @if($modalShippingZone)
                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn pd-btn-add-to-cart w-100 m-0" data-bs-dismiss="modal">{{ __('producto.shipping_modal_confirm') }}</button>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal de selección de sede de retiro -- puntos reales de PickupPointResource
         (Filament), ya no la lista inventada que poblaba public/js/app.js. --}}
    <div class="modal fade" id="deliveryModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-xl);">
                <div class="modal-header border-0 pb-0 px-4 pt-4">
                    <h5 class="modal-title fw-semibold" style="color: var(--color-text-main);">{{ __('producto.modal_title') }}</h5>
                    <button type="button" class="icon-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <x-icon-close aria-hidden="true" />
                    </button>
                </div>
                <div class="modal-body pt-4 px-4 pb-4">
                    <div class="province-list">
                        @forelse($pickupPoints as $point)
                        <div class="province-item pointer" wire:click="selectPickupPoint({{ $point->id }})" data-bs-dismiss="modal">
                            <span>{{ $point->name }}</span>
                            <span class="badge bg-success-light">{{ __('producto.free_label') }}</span>
                        </div>
                        @empty
                        <p class="small text-muted mb-0">{{ __('producto.no_pickup_points') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="product-detail-section" style="background-color: var(--color-bg-cream); padding: var(--space-lg) 0;">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb text-uppercase m-0" style="font-size: 0.75rem; letter-spacing: 1px;">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="pd-breadcrumb-link text-decoration-none text-muted">{{ __('nav.home') }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ $product->category ? route('tienda', ['categoria' => $product->category_id]) : route('tienda') }}" class="pd-breadcrumb-link text-decoration-none text-muted">{{ $product->category->name ?? __('producto.breadcrumb_catalog_fallback') }}</a></li>
                            <li class="breadcrumb-item active fw-medium" style="color: var(--color-text-main);" aria-current="page">{{ $product->name }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="pd-product-grid">
                <div class="pd-grid-gallery">
                    <div class="d-flex flex-column-reverse flex-md-row gap-3">
                        {{-- product-thumbnails--out-of-stock (ver style.css): "Todas sus fotos"
                             en gris cuando la presentación actual está sin stock -- no solo la
                             imagen principal, también cada miniatura. Clase en el contenedor (no
                             una por <img>) + selector descendiente en CSS, para no repetir la
                             condición 2 veces (miniatura activa + cada una del @foreach). --}}
                        {{-- Eje de arrastre condicional al viewport en el momento del mount --
                             en desktop (min-width:768px, mismo breakpoint que ".flex-md-column"
                             de acá al lado) las miniaturas van en columna a la izquierda, así que
                             se arrastra en "y"; en mobile van en fila debajo de la imagen principal
                             (".flex-column-reverse" del wrap exterior), así que se arrastra en "x".
                             Se resuelve una sola vez al montar (no reactivo a un resize en vivo del
                             navegador) -- igual que el resto de "pdDragScroll(axis)" en el proyecto,
                             que ya reciben el eje fijo según el contexto donde viven. --}}
                        <div
                            class="product-thumbnails d-flex flex-md-column gap-2 overflow-auto custom-scrollbar {{ $isOutOfStock ? 'product-thumbnails--out-of-stock' : '' }}"
                            style="min-width: 80px; max-width: 80px; max-height: 500px;"
                            x-data="pdDragScroll(window.matchMedia('(min-width: 768px)').matches ? 'y' : 'x')"
                            x-on:mousedown="dragStart($event)"
                            x-on:mousemove.window="dragMove($event)"
                            x-on:mouseup.window="dragEnd()"
                            x-on:mouseleave="dragEnd()"
                            x-on:dragstart.prevent
                            x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false; }"
                            :class="{ 'is-dragging': dragging }"
                        >
                            <div class="pd-thumb-wrap">
                                <img src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/producto-cafe.png') }}" class="thumb-img active" alt="{{ __('producto.thumbnail_alt') }}" onclick="changeMainImage(this)">
                            </div>
                            @if(!empty($product->images) && is_array($product->images))
                            @foreach($product->images as $galleryImg)
                            <div class="pd-thumb-wrap">
                                <img src="{{ asset('storage/' . $galleryImg) }}" class="thumb-img" alt="{{ __('producto.thumbnail_alt') }}" onclick="changeMainImage(this)">
                            </div>
                            @endforeach
                            @endif
                        </div>
                        <div class="flex-grow-1 position-relative">
                            {{-- Badges Principales superpuestos sobre la imagen -- misma posición
                                 (esquina superior izquierda) y mismo estilo que en la tarjeta de
                                 /tienda (.product-card-badges), para que se vean igual en ambas
                                 páginas. Ya NO se pintan directo desde $product->principalBadges --
                                 principalBadgesParaListado($isOutOfStock, $isLowStock) resuelve
                                 "Agotado"/"Últimas unidades" igual que el catálogo, pero con el
                                 estado de la presentación ACTUAL (ver ProductDetail::refreshStock()),
                                 no el del producto agregado (que en /tienda suma todas las
                                 presentaciones). --}}
                            @php $badgesDetalle = $product->principalBadgesParaListado($isOutOfStock, $isLowStock); @endphp
                            @if($badgesDetalle->isNotEmpty())
                            <x-badge-row class="product-card-badges">
                                @foreach($badgesDetalle as $badge)
                                <x-badge :badge="$badge" size="l" />
                                @endforeach
                            </x-badge-row>
                            @endif
                            {{-- product-gallery-main--out-of-stock (ver .product-gallery-main--out-of-stock
                                 en style.css): mismo criterio grayscale(1) que ya usa /tienda
                                 (.product-card-image-out-of-stock img) y /carrito
                                 (.cart-item-out-of-stock .cart-img-wrap img), gateado acá a
                                 $isOutOfStock (ProductDetail::refreshStock() -- la presentación
                                 elegida, o el producto si no tiene variantes). "Últimas unidades"
                                 (stock bajo pero > 0) NO gatea esto a propósito -- se mantiene a
                                 todo color, mismo criterio que el catálogo. --}}
                            <img id="mainProductImage" src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/producto-cafe.png') }}" alt="{{ $product->name }}" class="product-gallery-main w-100 shadow-sm {{ $isOutOfStock ? 'product-gallery-main--out-of-stock' : '' }}">
                        </div>
                    </div>
                </div>

                <div class="pd-grid-buybox d-flex flex-column justify-content-start">

                    {{-- 1-3. IDENTIDAD + PRESENTACIÓN + PRECIO: núcleo del buy box,
                         compartido con el modal de vista rápida (variant-picker.blade.php)
                         -- ver product-buybox-core.blade.php. Mismo carrusel horizontal de
                         2 filas + arrastre con mouse Y misma tarjeta apilada (nombre arriba,
                         precio abajo, ".pd-variant-card--compact") que el modal -- NO se
                         pasa "compact" (el título/espaciado general del buy box se queda
                         normal, esa prop es solo para el modal que no puede scrollear
                         verticalmente), pero la tarjeta en sí usa el mismo estilo apilado
                         en ambos lados para que se vean iguales. --}}
                    <x-product-buybox-core
                        :product="$product"
                        :selected-variant="$selectedVariant"
                        :current-price="$currentPrice"
                        :current-original-price="$currentOriginalPrice"
                        :current-has-discount="$currentHasDiscount"
                        :cart-quantities="$cartQuantities"
                        :stock-por-variante="$stockPorVariante"
                        :out-of-stock="$isOutOfStock"
                        :drag-scroll="true"
                        :show-description="true"
                        variant-grid-class="pd-variant-grid--carousel custom-scrollbar"
                        variant-card-class="pd-variant-card--compact"
                    />

                    {{-- 4. CANTIDAD Y COMPRA -- $isOutOfStock/$availableQty (ProductDetail::refreshStock(),
                         recalculado en mount()/selectVariant()) bloquean/topan acá, mismo criterio que
                         ya usa el círculo de /tienda (product-add-circle.blade.php -- maxQty) y
                         <x-cart-qty-pill> en /carrito/drawer (disableIncrease). outOfStock explícito
                         en vez de confiar solo en qty<=1/qty>=maxQty: más robusto (ej. si algún día
                         $quantity arrancara en otro valor) y dice la intención sin ambigüedad. --}}
                    <div class="d-flex align-items-center gap-2 mt-3">
                        <div class="herrera-qty qty-detail flex-shrink-0 {{ $isOutOfStock ? 'herrera-qty--out-of-stock' : '' }}"
                            x-data="{ qty: @entangle('quantity'), maxQty: {{ $availableQty }}, outOfStock: {{ $isOutOfStock ? 'true' : 'false' }} }">
                            <button type="button" class="qty-btn" @click="if(qty > 1) qty--" :disabled="outOfStock || qty <= 1">
                                <span class="material-symbols-rounded fs-5">remove</span>
                            </button>
                            <input type="number" x-model="qty" class="qty-input" min="1" step="1" readonly :disabled="outOfStock">
                            <button type="button" class="qty-btn" @click="if(qty < maxQty) qty++" :disabled="outOfStock || qty >= maxQty">
                                <span class="material-symbols-rounded fs-5">add</span>
                            </button>
                        </div>
                        <button class="btn pd-btn-add-to-cart flex-grow-1 m-0" wire:click="addToCart" @disabled(($product->hasVariants() && !$selectedVariant) || $isOutOfStock)>{{ __('producto.add_to_cart') }}</button>
                        <button type="button" class="btn-favorite-minimal flex-shrink-0" style="height: 46px; width: 46px;" title="{{ __('producto.add_to_favorites') }}"
                            x-data="{ favorited: false }"
                            :class="favorited ? 'is-favorited' : ''"
                            @click="favorited = !favorited">
                            <i class="fa-heart" :class="favorited ? 'fas' : 'far'" style="font-size: 1.1rem;"></i>
                        </button>
                    </div>

                    <hr class="pd-divider">

                    {{-- 5. ENVÍO Y DISPONIBILIDAD --}}
                    <div>
                        <span class="pd-section-title d-block">{{ __('producto.shipping_section_title') }}</span>

                        @if($product->tieneEnvioGratis() || $freeShippingThreshold)
                        <div class="d-flex align-items-center gap-2 p-2 mb-3 rounded" style="background-color: #f8f9fa; border: 1px dashed #ced4da;">
                            <span class="material-symbols-rounded" style="color: #198754; font-size: 1.2rem;">local_shipping</span>
                            <span style="font-size: 0.85rem; color: #495057; font-weight: 500;">
                                @if($product->tieneEnvioGratis())
                                    {!! __('producto.free_shipping_banner_product') !!}
                                @elseif($freeShippingThreshold)
                                    {!! __('producto.free_shipping_banner_threshold', ['amount' => number_format($freeShippingThreshold, 2)]) !!}
                                @endif
                            </span>
                        </div>
                        @endif

                        <div class="delivery-card-container">
                            <div class="delivery-item d-flex align-items-center justify-content-between p-3 mb-2">
                                <div class="d-flex align-items-start">
                                    <span class="material-symbols-rounded me-3 icon-gold">local_shipping</span>
                                    <div>
                                        <h6 class="mb-1 fw-semibold text-main">{{ __('producto.home_delivery_title') }}</h6>
                                        <p class="mb-0 text-muted small" id="shipping-result">
                                            @if($modalDistrito && $modalShippingZone)
                                                {{ __('producto.shipping_result_prefix') }} <strong class="text-main">{{ $modalDistrito }}</strong>: <span class="text-success fw-semibold">S/ {{ number_format($modalShippingZone->price, 2) }}</span>
                                            @else
                                                {{ __('producto.home_delivery_desc') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <button type="button" class="btn-consultar" data-bs-toggle="modal" data-bs-target="#shippingModal">{{ __('producto.calculate_cost') }}</button>
                            </div>
                            <div class="delivery-item d-flex align-items-center justify-content-between p-3">
                                <div class="d-flex align-items-start">
                                    <span class="material-symbols-rounded me-3 icon-gold">storefront</span>
                                    <div>
                                        <h6 class="mb-1 fw-semibold text-main">{{ __('producto.pickup_title') }}</h6>
                                        <p class="mb-0 text-muted small" id="pickup-result">
                                            @if($selectedPickupPoint)
                                                {{ __('producto.pickup_result_prefix') }} <strong class="text-main">{{ $selectedPickupPoint->name }}</strong> <span class="text-success fw-semibold">({{ __('producto.free_label') }})</span>
                                            @else
                                                {{ __('producto.pickup_desc') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <button type="button" class="btn-consultar" data-bs-toggle="modal" data-bs-target="#deliveryModal">{{ __('producto.view_stores') }}</button>
                            </div>
                        </div>
                    </div>
                </div>

                @if(!empty($product->features) && count($product->features) > 0)
                <div class="pd-grid-techsheet">
                    <div class="pd-features-header">
                        <div class="pd-features-accent"></div>
                        <h3 class="pd-features-title">{{ __('producto.tech_sheet_title') }}</h3>
                    </div>

                    <div class="pd-features-grid">
                        @foreach($product->features as $key => $value)
                        <div class="pd-feature-row">
                            <span class="pd-feature-key">{{ $key }}</span>
                            <span class="pd-feature-value">{{ $value }}</span>
                        </div>
                        @endforeach
                    </div>

                    <div class="pd-techsheet-description text-muted lh-lg" style="font-size: 1rem;">
                        {!! $product->description !!}
                    </div>
                </div>
                @else
                <div class="pd-grid-description text-muted lh-lg" style="font-size: 1rem;">
                    {!! $product->description !!}
                </div>
                @endif
            </div>
        </div>
    </div>

    <x-slider-recommended title="{{ __('producto.recommended_title') }}" :products="$recommendedProducts" />

</div>
