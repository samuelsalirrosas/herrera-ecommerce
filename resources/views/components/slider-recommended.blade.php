@props(['title', 'subtitle' => '', 'products', 'viewAllUrl' => null, 'viewAllLabel' => null])

@php
$sliderId = 'slider-' . uniqid();
@endphp

<style>
    /* ESTILOS DE LOS CÍRCULOS (DOTS) EN LA PARTE INFERIOR */
    .slider-wrapper .tns-nav {
        text-align: center;
        margin-bottom: 1rem;
        display: flex;
        justify-content: center;
        gap: 8px;
        width: 100%;
    }
    .slider-wrapper .tns-nav button {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: #e5e7eb; /* Gris claro */
        border: none;
        padding: 0;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }
    .slider-wrapper .tns-nav button.tns-nav-active {
        background-color: var(--color-primary);
        width: 12px;
        height: 12px;
    }

    /* Encabezado alternativo (title + "Ver más"), usado cuando se pasa viewAllUrl --
       alineado a la izquierda, a diferencia del encabezado centrado por defecto. */
    .slider-header-with-link .section-title {
        margin-bottom: 0;
    }

    .slider-view-all-link {
        color: var(--color-primary);
        font-weight: 600;
        font-size: var(--text-sm);
        text-decoration: none;
        white-space: nowrap;
    }

    .slider-view-all-link:hover {
        color: var(--color-primary-dark);
        text-decoration: underline;
    }
</style>

<div class="product-slider-section" style="background-color: var(--color-bg-cream); padding: var(--space-lg) 0;">
    <div class="container">
        @if($viewAllUrl)
        <div class="d-flex justify-content-between align-items-center mb-4 slider-header-with-link">
            <h3 class="section-title">{{ $title }}</h3>
            <a href="{{ $viewAllUrl }}" class="slider-view-all-link">{{ $viewAllLabel ?? 'Ver más' }}</a>
        </div>
        @else
        <div class="text-center mb-5">
            @if($subtitle)
            <span class="section-subtitle d-block mb-2">{{ $subtitle }}</span>
            @endif
            <h3 class="section-title">{{ $title }}</h3>
        </div>
        @endif

        <div class="position-relative slider-wrapper px-1"
             wire:ignore
             x-data
             x-init="
                setTimeout(() => {
                    if(document.getElementById('{{ $sliderId }}')) {
                        tns({
                            container: '#{{ $sliderId }}',
                            items: 1,
                            slideBy: 1,
                            /* center + edgePadding + gutter:0 en mobile: mismo mecanismo que
                               el carrusel 'Descubre lo nuevo' (ver app.js) -- la card activa
                               queda completa y centrada, con un asomo simétrico de las cards
                               vecinas a cada lado. Se revierten en el breakpoint 576 porque
                               tiny-slider acumula los breakpoints anteriores, si no quedarían
                               pisando el layout de desktop/tablet también. */
                            center: true,
                            edgePadding: 60,
                            gutter: 0,
                            autoplay: false,
                            mouseDrag: true,
                            controls: true,
                            controlsContainer: '#controls-{{ $sliderId }}',
                            nav: true,
                            navPosition: 'bottom', /* <--- ESTO OBLIGA A LOS DOTS A IR ABAJO */
                            responsive: {
                                576: { items: 2, center: false, edgePadding: 0, gutter: 15, slideBy: 'page' },
                                768: { items: 3, slideBy: 'page' },
                                992: { items: 4, slideBy: 'page' },
                                1200: { items: 5, slideBy: 'page' }
                            }
                        });
                    }
                }, 150);
             ">

            <div id="controls-{{ $sliderId }}" class="slider-controls d-none d-md-flex justify-content-between position-absolute w-100 top-50 translate-middle-y" style="z-index: 10; pointer-events: none;">
                <button class="btn-slider-nav prev" style="pointer-events: auto; margin-left: -20px;"><span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">chevron_left</span></button>
                <button class="btn-slider-nav next" style="pointer-events: auto; margin-right: -20px;"><span class="material-symbols-rounded material-symbols-filled" style="font-size: inherit;">chevron_right</span></button>
            </div>

            <div class="lista-productos-estatica" id="{{ $sliderId }}">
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