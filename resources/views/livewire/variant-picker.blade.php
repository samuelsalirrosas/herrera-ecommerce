<div>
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

    .variant-picker-modal-box {
        position: relative;
        background-color: var(--color-modal-bg);
        border-radius: var(--radius-xl);
        max-width: 760px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .25);
    }

    .variant-picker-gallery-main {
        aspect-ratio: 1 / 1;
        width: 100%;
        object-fit: cover;
        border-radius: var(--radius-md);
        background-color: #f4f1ea;
        transition: opacity 0.2s ease;
    }

    .variant-picker-thumbs {
        display: flex;
        flex-direction: row;
        gap: 0.5rem;
        margin-top: 0.6rem;
        overflow-x: auto;
    }

    .variant-picker-thumbs .thumb-img {
        width: 56px;
        height: 56px;
        flex-shrink: 0;
    }

    .variant-picker-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .variant-picker-chip {
        padding: 0.5rem 0.9rem;
        border: 1.5px solid #e5ded4;
        border-radius: 50px;
        background: #fff;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--color-text-main);
        transition: border-color .15s ease, background-color .15s ease;
    }

    .variant-picker-chip:hover {
        border-color: var(--color-primary-hover);
    }

    .variant-picker-chip.is-selected {
        border-color: var(--color-primary);
        background-color: rgba(var(--color-primary-rgb), 0.06);
        color: var(--color-primary);
    }

    /* Mismo botón outline ya usado en checkout.blade.php (.btn-outline-brown)
       para la acción secundaria -- transparente + borde, no el
       .btn-outline-secondary de Bootstrap (que en este proyecto queda sólido). */
    .btn-outline-brown {
        background-color: transparent;
        color: #2b170f;
        border: 1px solid #2b170f;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
    }

    .btn-outline-brown:hover {
        background-color: #2b170f;
        color: #fff;
    }
</style>

    <div class="variant-picker-overlay {{ $show ? 'is-open' : '' }}" wire:click="close"></div>

    {{-- MOBILE: bottom sheet --}}
    <div class="variant-picker-sheet d-md-none {{ $show ? 'is-open' : '' }}">
        @if($product)
        <div class="variant-picker-handle"></div>

        <p class="mb-1 text-uppercase fw-medium" style="font-size:0.68rem;letter-spacing:2px;color:var(--color-primary);">{{ $product->brand }}</p>
        <h6 class="fw-semibold mb-3" style="color: #2b170f;">{{ $product->name }}</h6>

        <span class="d-block mb-2 text-muted" style="font-size: 0.8rem;">Elige una presentación</span>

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
                <div class="col-5 p-4">
                    <img id="mainProductImage" src="{{ $cardImages[0] }}" alt="{{ $product->name }}" class="variant-picker-gallery-main">

                    @if(count($cardImages) > 1)
                    <div class="variant-picker-thumbs">
                        @foreach($cardImages as $i => $img)
                        <img src="{{ $img }}" class="thumb-img {{ $i === 0 ? 'active' : '' }}" alt="Miniatura" onclick="changeMainImage(this)">
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="col-7 p-4 d-flex flex-column">
                    @if($product->principalBadges->isNotEmpty())
                    <x-badge-row class="mb-2 ps-3">
                        @foreach(\App\Models\Badge::sortForDisplay($product->principalBadges)->take(2) as $badge)
                        <span class="pd-badge {{ $badge->cssClass() }}">{{ $badge->name }}</span>
                        @endforeach
                    </x-badge-row>
                    @endif

                    <x-product-info-block :product="$product" />

                    <div class="mt-3 ps-3 pe-3">
                        <span class="d-block mb-2 text-muted" style="font-size: 0.8rem;">Elige una presentación</span>
                        <div class="variant-picker-chips">
                            @foreach($product->variants ?? [] as $variant)
                            @php $info = $product->variantPriceInfo($variant); @endphp
                            <button type="button" wire:click="selectVariant('{{ $variant['name'] }}')"
                                class="variant-picker-chip {{ $selectedVariant === $variant['name'] ? 'is-selected' : '' }}">
                                {{ $variant['name'] }} — S/ {{ number_format($info['effective'], 2) }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4 ps-3 pe-3">
                        <button type="button" wire:click="buyNow" @disabled(!$selectedVariant)
                            class="btn btn-secondary flex-grow-1">Comprar ahora</button>
                        <button type="button" wire:click="addToCart" @disabled(!$selectedVariant)
                            class="btn btn-outline-brown rounded-pill flex-grow-1">Agregar al carrito</button>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
