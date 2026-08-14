@props(['title', 'subtitle' => '', 'products'])

@php
$sliderId = 'slider-' . uniqid();
@endphp

<div class="product-slider-section" style="background-color: transparent;">
    <div class="container">
        <div class="text-center mb-5">
            @if($subtitle)
            <span class="section-subtitle d-block mb-2">{{ $subtitle }}</span>
            @endif
            <h2 class="section-title">{{ $title }}</h2>
        </div>

        <div class="position-relative slider-wrapper px-1">

            <div class="slider-controls d-none d-md-flex justify-content-between position-absolute w-100 top-50 translate-middle-y" style="z-index: 10; pointer-events: none;">
                <button class="btn-slider-nav prev" style="pointer-events: auto; margin-left: -20px;"><span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">chevron_left</span></button>
                <button class="btn-slider-nav next" style="pointer-events: auto; margin-right: -20px;"><span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">chevron_right</span></button>
            </div>

            <div class="tns-product-slider" id="{{ $sliderId }}">
                @forelse($products as $product)

                <div class="slider-item p-3">
                    <x-product-card :product="$product" />
                </div>
                @empty
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Aún no hay productos disponibles en esta sección.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>