<div>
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

        .pd-variant-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(92px, 1fr));
            gap: var(--spacing-sm);
        }

        .pd-variant-card {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.1rem;
            padding: 0.45rem 0.65rem;
            border: 1.5px solid #e5ded4;
            border-radius: var(--radius-md);
            background: #ffffff;
            text-align: left;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            cursor: pointer;
        }

        .pd-variant-card:hover {
            border-color: var(--color-primary-hover);
        }

        .pd-variant-card.is-selected {
            border-color: var(--color-primary);
            background-color: rgba(var(--color-primary-rgb), 0.06);
        }

        .pd-variant-name {
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--color-text-main);
        }

        .pd-variant-price {
            font-size: 0.7rem;
            font-weight: 500;
            color: var(--color-primary);
        }

        .pd-variant-check {
            position: absolute;
            top: 0.3rem;
            right: 0.3rem;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--color-primary);
            color: var(--color-text-on-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.42rem;
        }

        .pd-price {
            font-size: var(--text-3xl);
            font-weight: 700;
            color: var(--color-primary);
            line-height: 1;
        }

        .pd-old-price {
            font-size: var(--text-lg);
            font-weight: 400;
            color: var(--color-text-muted);
            text-decoration: line-through;
            line-height: 1;
        }

        .pd-from-label {
            font-size: var(--text-sm);
            font-weight: 400;
            color: var(--color-text-muted);
        }

        .features-section {
            border-top: 1px solid #e5ded4;
            padding-top: var(--space-xl, 80px);
        }

        .flex-grow-1::-webkit-scrollbar {
            width: 4px;
        }

        .flex-grow-1::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .flex-grow-1::-webkit-scrollbar-thumb {
            background: #dcdcdc;
            border-radius: 4px;
        }

        .flex-grow-1::-webkit-scrollbar-thumb:hover {
            background: #c8c8c8;
        }
    </style>

    <div class="modal fade" id="deliveryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-xl);">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-semibold" id="modalTitle" style="color: var(--color-text-main);">{{ __('producto.modal_title') }}</h5>
                    <button type="button" class="icon-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <x-icon-close aria-hidden="true" />
                    </button>
                </div>
                <div class="modal-body pt-4" id="modalBody"></div>
            </div>
        </div>
    </div>

    <div class="product-detail-section" style="background-color: var(--color-bg-cream); padding: var(--space-lg) 0;">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb text-uppercase m-0" style="font-size: 0.75rem; letter-spacing: 1px;">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">{{ __('nav.home') }}</a></li>
                            <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-muted">{{ $product->category->name ?? __('producto.breadcrumb_catalog_fallback') }}</a></li>
                            <li class="breadcrumb-item active fw-medium" style="color: var(--color-text-main);" aria-current="page">{{ $product->name }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-7 mb-4 mb-lg-0 pe-lg-5">
                    <div class="d-flex flex-column-reverse flex-md-row gap-3">
                        <div class="product-thumbnails d-flex flex-md-column gap-2 overflow-auto custom-scrollbar" style="min-width: 80px; max-width: 80px; max-height: 500px;">
                            <img src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/producto-cafe.png') }}" class="w-100 thumb-img active" alt="{{ __('producto.thumbnail_alt') }}" onclick="changeMainImage(this)">
                            @if(!empty($product->images) && is_array($product->images))
                            @foreach($product->images as $galleryImg)
                            <img src="{{ asset('storage/' . $galleryImg) }}" class="w-100 thumb-img" alt="{{ __('producto.thumbnail_alt') }}" onclick="changeMainImage(this)">
                            @endforeach
                            @endif
                        </div>
                        <div class="flex-grow-1 position-relative">
                            {{-- Badges Principales superpuestos sobre la imagen -- misma posición
                                 (esquina superior izquierda) y mismo estilo que en la tarjeta de
                                 /tienda (.product-card-badges), para que se vean igual en ambas
                                 páginas. --}}
                            @if($product->principalBadges->isNotEmpty())
                            <x-badge-row class="product-card-badges">
                                @foreach(\App\Models\Badge::sortForDisplay($product->principalBadges)->take(2) as $badge)
                                <span class="pd-badge {{ $badge->cssClass() }}">{{ $badge->name }}</span>
                                @endforeach
                            </x-badge-row>
                            @endif
                            <img id="mainProductImage" src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/producto-cafe.png') }}" alt="{{ $product->name }}" class="product-gallery-main w-100 shadow-sm">
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 d-flex flex-column justify-content-start">

                    {{-- 1. IDENTIDAD: marca, nombre, descripción --}}
                    @if($product->brand)
                    <p class="mb-1 text-uppercase fw-medium" style="font-size:0.72rem;letter-spacing:2px;color:var(--color-primary);">{{ $product->brand }}</p>
                    @endif
                    <h1 class="display-6 fw-bold mb-3" style="color: var(--color-text-main);">{{ $product->name }}</h1>
                    <div class="text-muted lh-lg" style="font-size: 1rem;">
                        {!! $product->description !!}
                    </div>

                    @if($product->hasVariants())
                    {{-- 2. PRESENTACIÓN: opciones grandes y tocables --}}
                    <div class="mt-3">
                        <span class="pd-section-title d-block">{{ __('producto.variant_section_title') }}</span>
                        <div class="pd-variant-grid">
                            @foreach($product->variants as $variant)
                            @php $variantInfo = $product->variantPriceInfo($variant); @endphp
                            <button
                                type="button"
                                wire:click="selectVariant('{{ $variant['name'] }}')"
                                class="pd-variant-card {{ $selectedVariant === $variant['name'] ? 'is-selected' : '' }}">
                                <span class="pd-variant-name">{{ $variant['name'] }}</span>
                                @if($variantInfo['has_discount'])
                                <span class="pd-variant-price" style="text-decoration: line-through; color: var(--color-text-muted); font-weight: 400;">S/ {{ number_format($variantInfo['original'], 2) }}</span>
                                @endif
                                <span class="pd-variant-price">S/ {{ number_format($variantInfo['effective'], 2) }}</span>
                                @if($selectedVariant === $variant['name'])
                                <span class="pd-variant-check"><i class="fas fa-check"></i></span>
                                @endif
                            </button>
                            @endforeach
                        </div>
                        @if(!$selectedVariant)
                        <span class="text-muted d-block mt-2" style="font-size: 0.8rem;">{{ __('producto.variant_select_hint') }}</span>
                        @endif
                    </div>
                    @endif

                    {{-- 3. PRECIO + badges --}}
                    <div class="mt-3">
                        @if($product->hasVariants() && !$selectedVariant)
                            @php $range = $product->catalogPriceInfo(); @endphp
                            <span class="pd-from-label d-block mb-1">{{ __('producto.price_from') }}</span>
                            <span class="pd-price d-block">S/ {{ number_format($range['price'], 2) }}</span>
                        @else
                            @if($currentHasDiscount)
                            <span class="pd-old-price d-block mb-1">S/ {{ number_format($currentOriginalPrice, 2) }}</span>
                            @endif
                            <div class="d-flex align-items-center flex-wrap gap-3 mb-1">
                                <span class="pd-price">S/ {{ number_format($currentPrice, 2) }}</span>

                                @if($currentHasDiscount)
                                <span class="pd-badge discount-badge">-{{ \App\Models\Product::discountPercent($currentOriginalPrice, $currentPrice) }}%</span>
                                @endif
                            </div>
                        @endif

                        {{-- Badges Secundarios — mismo estilo que en la tarjeta de listado,
                             independientes de los badges Principales de arriba. --}}
                        @if($product->secundarioBadges->isNotEmpty())
                        <x-badge-row class="gap-2 mt-2">
                            @foreach(\App\Models\Badge::sortForDisplay($product->secundarioBadges)->take(2) as $badge)
                            <span class="pd-badge {{ $badge->cssClass() }}">{{ $badge->name }}</span>
                            @endforeach
                        </x-badge-row>
                        @endif
                    </div>

                    {{-- 4. CANTIDAD Y COMPRA --}}
                    <div class="d-flex align-items-center gap-2 mt-3">
                        <div class="herrera-qty qty-detail flex-shrink-0" x-data="{ qty: @entangle('quantity') }">
                            <button type="button" class="qty-btn" @click="if(qty > 1) qty--" :disabled="qty <= 1">
                                <span class="material-symbols-outlined fs-5">remove</span>
                            </button>
                            <input type="number" x-model="qty" class="qty-input" min="1" step="1" readonly>
                            <button type="button" class="qty-btn" @click="qty++">
                                <span class="material-symbols-outlined fs-5">add</span>
                            </button>
                        </div>
                        <button class="btn btn-secondary flex-grow-1 m-0" style="height: 46px;" wire:click="addToCart" @disabled($product->hasVariants() && !$selectedVariant)>{{ __('producto.add_to_cart') }}</button>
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

                        <div class="d-flex align-items-center gap-2 p-2 mb-3 rounded" style="background-color: #f8f9fa; border: 1px dashed #ced4da;">
                            <span class="material-symbols-outlined" style="color: #198754; font-size: 1.2rem;">local_shipping</span>
                            <span style="font-size: 0.85rem; color: #495057; font-weight: 500;">
                                {!! __('producto.free_shipping_banner') !!}
                            </span>
                        </div>

                        <div class="delivery-card-container">
                            <div class="delivery-item d-flex align-items-center justify-content-between p-3 mb-2">
                                <div class="d-flex align-items-start">
                                    <span class="material-symbols-outlined me-3 icon-gold">local_shipping</span>
                                    <div>
                                        <h6 class="mb-1 fw-semibold text-main">{{ __('producto.home_delivery_title') }}</h6>
                                        <p class="mb-0 text-muted small" id="shipping-result">{{ __('producto.home_delivery_desc') }}</p>
                                    </div>
                                </div>
                                <button type="button" class="btn-consultar" data-bs-toggle="modal" data-bs-target="#deliveryModal" data-type="shipping">{{ __('producto.consult') }}</button>
                            </div>
                            <div class="delivery-item d-flex align-items-center justify-content-between p-3">
                                <div class="d-flex align-items-start">
                                    <span class="material-symbols-outlined me-3 icon-gold">storefront</span>
                                    <div>
                                        <h6 class="mb-1 fw-semibold text-main">{{ __('producto.pickup_title') }}</h6>
                                        <p class="mb-0 text-muted small" id="pickup-result">{{ __('producto.pickup_desc') }}</p>
                                    </div>
                                </div>
                                <button type="button" class="btn-consultar" data-bs-toggle="modal" data-bs-target="#deliveryModal" data-type="pickup">{{ __('producto.consult') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="product-features-container">
        <section class="features-section pb-5" style="background-color: var(--color-bg-cream);">
            <div class="container">
                <div class="row g-5 align-items-stretch">
                    <div class="col-lg-5">
                        @if(!empty($product->features) && count($product->features) > 0)
                        <div class="card h-100" style="background: #ffffff; border-radius: 20px; border: 1px solid var(--color-border-subtle);">
                            <div class="card-body p-4 p-lg-5 d-flex flex-column">

                                <div class="d-flex align-items-center mb-4 pb-2">
                                    <div style="width: 4px; height: 24px; background-color: var(--color-primary); border-radius: 4px; margin-right: 12px;"></div>
                                    <h3 class="m-0 fs-5 fw-semibold text-uppercase" style="color: var(--color-text-main); letter-spacing: 1px;">
                                        {{ __('producto.tech_sheet_title') }}
                                    </h3>
                                </div>

                                <div class="flex-grow-1" style="max-height: 380px; overflow-y: auto; padding-right: 10px;">
                                    <ul class="list-unstyled m-0">
                                        @foreach($product->features as $key => $value)
                                        <li class="d-flex justify-content-between align-items-center py-3 transition-all hover-bg-light" style="border-bottom: 1.5px dotted rgba(0,0,0,0.15);">
                                            <span class="fw-medium text-uppercase" style="color: #8c8c8c; font-size: 0.75rem; letter-spacing: 1px;">
                                                {{ $key }}
                                            </span>
                                            <span class="fw-medium text-end ps-4" style="color: var(--color-text-main); font-size: 0.95rem;">
                                                {{ $value }}
                                            </span>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>

                            </div>
                        </div>
                        @endif
                    </div>

                    <div class="col-lg-7">
                        <div class="product-story-box overflow-hidden shadow-sm w-100" style="border-radius: 20px; position: relative; min-height: 450px; height: 100%;">

                            <img src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/producto-cafe.png') }}"
                                alt="{{ __('producto.story_heading', ['name' => $product->name]) }}"
                                class="w-100 h-100 object-fit-cover"
                                style="position: absolute; top: 0; left: 0; z-index: 1;">

                            <div class="story-overlay position-absolute w-100 h-100 d-flex flex-column justify-content-end p-4 p-md-5"
                                style="top: 0; left: 0; z-index: 2; background: linear-gradient(to top, rgba(30, 15, 5, 0.95) 0%, rgba(30, 15, 5, 0.4) 60%, transparent 100%);">

                                <div class="col-12 col-md-11">
                                    <span class="badge mb-3 px-3 py-2 text-uppercase fw-semibold" style="background: var(--color-bg-cream); color: var(--color-text-main); font-size: 0.65rem; letter-spacing: 1.5px; border-radius: 30px;">
                                        {{ __('producto.our_story_badge') }}
                                    </span>

                                    <h2 class="text-white fw-bold mb-3" style="font-size: 1.8rem; line-height: 1.2;">
                                        {{ __('producto.story_heading', ['name' => $product->name]) }}
                                    </h2>

                                    <p class="text-white mb-4" style="font-size: 0.95rem; line-height: 1.6; opacity: 0.9;">
                                        {{ __('producto.story_quote') }}
                                    </p>

                                    <a href="#" class="story-read-more">
                                        {{ __('producto.story_read_more') }} <i class="fas fa-arrow-right fs-6"></i>
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
    </div>

    <x-slider-recommended title="{{ __('producto.recommended_title') }}" :products="$recommendedProducts" />

</div>
