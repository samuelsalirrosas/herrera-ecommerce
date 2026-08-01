@extends('layouts.app')

@section('content')
<style>
    @keyframes bannerHeartbeat {
        0% {
            /* Agregamos translateZ(0) a cada paso para forzar el renderizado 3D */
            transform: scale(1) translateZ(0);
            box-shadow: 0 0 0 0 rgba(var(--color-primary-rgb), 0.4);
        }

        14% {
            transform: scale(1.02) translateZ(0);
            box-shadow: 0 10px 30px rgba(var(--color-primary-rgb), 0.3);
        }

        28% {
            transform: scale(1) translateZ(0);
            box-shadow: 0 0 0 0 rgba(var(--color-primary-rgb), 0);
        }

        42% {
            transform: scale(1.02) translateZ(0);
            box-shadow: 0 10px 30px rgba(var(--color-primary-rgb), 0.3);
        }

        70% {
            transform: scale(1) translateZ(0);
            box-shadow: 0 0 0 0 rgba(var(--color-primary-rgb), 0);
        }

        100% {
            transform: scale(1) translateZ(0);
            box-shadow: 0 0 0 0 rgba(var(--color-primary-rgb), 0);
        }
    }

    .animate-banner-pulse {
        animation: bannerHeartbeat 2.5s infinite;
        display: block;
        border-radius: 20px;

        /* --- LA MAGIA PARA EVITAR EL TEMBLOR DEL TEXTO --- */
        backface-visibility: hidden;
        /* Evita cálculos innecesarios del fondo */
        -webkit-font-smoothing: antialiased;
        /* Suaviza los bordes de la fuente */
        transform-style: preserve-3d;
        /* Mantiene la calidad de los elementos internos */
        will-change: transform, box-shadow;
    }
</style>

<noscript>
    <style>
        #home-skeleton {
            display: none !important;
        }
    </style>
</noscript>

<div id="home-content-wrapper">

    {{-- Skeleton de página completa: tapa visualmente el contenido real (ya renderizado
         debajo, sin JS) hasta que 'load' confirma que imágenes/assets terminaron. No usa
         wire:loading porque el home no es un componente Livewire — ver CLAUDE.md. --}}
    <div id="home-skeleton" aria-hidden="true">
        {{-- Placeholder del navbar: el navbar real vive fuera de #home-skeleton (en
             layouts/app.blade.php, siempre renderizado), pero el skeleton en sí no tenía
             ningún bloque a la altura del navbar, así que en pantallas donde el navbar real
             no se percibe como parte del "loading" (mobile) el skeleton arrancaba directo en
             el hero. Este bloque colapsa los items secundarios por debajo de "md", igual que
             .navbar-expand-md del navbar real -- brand + acción principal siempre visibles,
             el resto (búsqueda/iconos) solo a partir de "md". --}}
        <div class="skeleton-navbar">
            <div class="container h-100 d-flex align-items-center justify-content-between">
                <div class="skeleton" style="height: 24px; width: 110px; border-radius: 6px;"></div>
                <div class="d-none d-md-flex align-items-center gap-3">
                    <div class="skeleton" style="height: 32px; width: 180px; border-radius: 50px;"></div>
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 50%;"></div>
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 50%;"></div>
                </div>
                <div class="d-md-none">
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 6px;"></div>
                </div>
            </div>
        </div>

        <div class="home-skeleton-hero">
            <div class="container h-100 d-flex align-items-center">
                <div class="row w-100 justify-content-between align-items-center">
                    <div class="col-lg-5">
                        <div class="skeleton mb-3" style="height: 14px; width: 40%;"></div>
                        <div class="skeleton mb-2" style="height: 38px; width: 85%;"></div>
                        <div class="skeleton mb-4" style="height: 14px; width: 95%;"></div>
                        <div class="skeleton" style="height: 44px; width: 190px; border-radius: 50px;"></div>
                    </div>
                    <div class="col-lg-7 d-none d-lg-block text-center">
                        <div class="skeleton mx-auto" style="height: 340px; width: 80%; border-radius: 20px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="container py-5">

            {{-- Trust banner --}}
            <div class="row g-4 text-center mb-5">
                @for ($i = 0; $i < 4; $i++)
                <div class="col-6 col-lg-3">
                    <div class="skeleton mx-auto mb-2" style="height: 40px; width: 40px; border-radius: 50%;"></div>
                    <div class="skeleton mx-auto mb-2" style="height: 12px; width: 70%;"></div>
                    <div class="skeleton mx-auto" style="height: 10px; width: 50%;"></div>
                </div>
                @endfor
            </div>

            {{-- Nuestras Líneas de Origen --}}
            <div class="skeleton mx-auto mb-4" style="height: 16px; width: 240px;"></div>
            <div class="row g-4 mb-5">
                @for ($i = 0; $i < 4; $i++)
                <div class="col-6 col-md-3">
                    <div class="skeleton" style="aspect-ratio: 3/4; border-radius: 12px;"></div>
                </div>
                @endfor
            </div>

            {{-- Slider "Descubre lo nuevo" — mismo shape que el skeleton de card de /tienda --}}
            <div class="skeleton mx-auto mb-4" style="height: 16px; width: 280px;"></div>
            <div class="row g-4 mb-5">
                @for ($i = 0; $i < 4; $i++)
                <div class="col-6 col-md-3">
                    <x-skeleton-product-card />
                </div>
                @endfor
            </div>

            {{-- Match banner: altura fija porque .match-banner-wrapper real también es fija (220px) --}}
            <div class="skeleton mb-5" style="height: 220px; border-radius: 24px;"></div>
        </div>

        {{-- Subscription + Testimonials: sección de altura variable en el contenido real
             (columnas que se apilan en mobile, texto/tarjetas de alto dependiente del contenido).
             Usamos flex-fill en vez de adivinar un px fijo, para que este bloque siempre
             ocupe TODO el espacio restante del overlay y no quede un hueco en blanco al
             final del skeleton si el contenido real termina siendo más alto de lo estimado. --}}
        <div class="container d-flex flex-column flex-fill pb-5" style="min-height: 0;">

            {{-- Subscription --}}
            <div class="flex-fill mb-5 bg-white shadow-sm rounded-4 overflow-hidden" style="min-height: 260px;">
                <div class="row g-0 h-100 align-items-stretch">
                    <div class="col-12 col-lg-6 d-flex flex-column justify-content-center p-4 p-lg-5">
                        <div class="skeleton mb-3" style="height: 22px; width: 150px; border-radius: 50px;"></div>
                        <div class="skeleton mb-2" style="height: 28px; width: 85%;"></div>
                        <div class="skeleton mb-4" style="height: 28px; width: 55%;"></div>
                        <div class="skeleton mb-2" style="height: 12px; width: 90%;"></div>
                        <div class="skeleton mb-4" style="height: 12px; width: 70%;"></div>
                        <div class="skeleton" style="height: 46px; width: 160px; border-radius: 8px;"></div>
                    </div>
                    <div class="col-12 col-lg-6 d-none d-lg-block">
                        <div class="skeleton h-100" style="border-radius: 0; min-height: 260px;"></div>
                    </div>
                </div>
            </div>

            {{-- Testimonials --}}
            <div class="flex-fill d-flex flex-column" style="min-height: 220px;">
                <div class="skeleton mx-auto mb-4" style="height: 16px; width: 220px;"></div>
                <div class="row g-4 flex-fill">
                    @for ($i = 0; $i < 4; $i++)
                    <div class="col-12 col-md-6 col-lg-3 d-flex">
                        <div class="skeleton flex-fill" style="min-height: 180px; border-radius: 16px;"></div>
                    </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>

@if($homeSlides->isNotEmpty())
<div id="heroCarousel" class="carousel slide hero position-relative overflow-hidden" data-bs-ride="carousel" data-bs-pause="false">
    @if($homeSlides->count() > 1)
    <div class="carousel-indicators custom-progress-indicators">
        @foreach($homeSlides as $slide)
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="{{ $loop->index }}" @class(['active' => $loop->first]) @if($loop->first) aria-current="true" @endif aria-label="Slide {{ $loop->iteration }}">
                <span class="progress-fill"></span>
            </button>
        @endforeach
    </div>
    @endif

    <div class="carousel-inner h-100">
        @foreach($homeSlides as $slide)
            <div class="carousel-item h-100 @if($loop->first) active @endif">
                <div class="bg-zoom-effect" style="background-image: url('{{ $slide->backgroundUrl() }}');"></div>
                <div class="hero-overlay"></div>
                <div class="container position-relative h-100 d-flex align-items-center" style="z-index: 2;">
                    <div class="row w-100 justify-content-between align-items-center mt-5">
                        <div class="col-lg-5">
                            <div class="intro-excerpt">
                                <h1>{{ $slide->title_line1 }} <span class="d-block text-warning">{{ $slide->title_line2 }}</span></h1>
                                <p class="mb-4">{{ $slide->description }}</p>
                                <p>
                                    <a href="{{ $slide->buttonHref(1) }}" class="btn btn-secondary me-2">{{ $slide->button_1_label }}</a>
                                    @if($slide->hasButton2())
                                        <a href="{{ $slide->buttonHref(2) }}" class="btn btn-white-outline">{{ $slide->button_2_label }}</a>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-7 text-center">
                            @if($slide->productImageUrl())
                                <img src="{{ $slide->productImageUrl() }}" class="img-fluid hero-product-img" loading="lazy">
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($homeSlides->count() > 1)
    <button class="carousel-control-prev custom-control" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="control-circle"><i class="fas fa-chevron-left"></i></span>
        <span class="visually-hidden">{{ __('home.hero_prev') }}</span>
    </button>
    <button class="carousel-control-next custom-control" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="control-circle"><i class="fas fa-chevron-right"></i></span>
        <span class="visually-hidden">{{ __('home.hero_next') }}</span>
    </button>
    @endif
</div>
@endif

<section class="trust-banner">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-lg-3">
                <div class="trust-item">
                    <span class="material-symbols-outlined trust-icon">local_shipping</span>
                    <h4 class="trust-title">{{ __('home.trust_shipping_title') }}</h4>
                    <p class="trust-desc">{{ __('home.trust_shipping_desc') }}</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="trust-item">
                    <span class="material-symbols-outlined trust-icon">shield</span>
                    <h4 class="trust-title">{{ __('home.trust_payment_title') }}</h4>
                    <p class="trust-desc">{{ __('home.trust_payment_desc') }}</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="trust-item">
                    <span class="material-symbols-outlined trust-icon">eco</span>
                    <h4 class="trust-title">{{ __('home.trust_organic_title') }}</h4>
                    <p class="trust-desc">{{ __('home.trust_organic_desc') }}</p>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="trust-item">
                    <span class="material-symbols-outlined trust-icon">support_agent</span>
                    <h4 class="trust-title">{{ __('home.trust_support_title') }}</h4>
                    <p class="trust-desc">{{ __('home.trust_support_desc') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="categories-section">
    <div class="container text-center">
        <span class="section-subtitle d-block mb-2">{{ __('home.categories_subtitle') }}</span>
        <h2 class="section-title">{{ __('home.categories_title') }}</h2>

        <div class="row g-4 justify-content-center">
            @foreach($homeCategories as $category)
                <div class="col-6 col-md-3">
                    <a href="{{ route('tienda', ['categoria' => $category->id]) }}" class="category-card shadow-sm">
                        <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="category-img" loading="lazy">
                        <div class="category-overlay">
                            <h3 class="category-name">{{ $category->name }}</h3>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<x-slider subtitle="{{ __('home.slider_subtitle') }}" title="{{ __('home.slider_title') }}" :products="$products" />

<section class="match-banner-container">
    <div class="container"> <a href="{{ route('matchmaker.index') }}" class="text-decoration-none d-block">
            <div class="match-banner-wrapper animate-banner-pulse">
                <div class="row g-0 align-items-center h-100">

                    <div class="col-12 col-md-7 p-4 p-md-5 content-side">
                        <h2 class="text-white fw-bold mb-2">
                            {{ __('home.match_title') }} <span class="highlight-box">{{ __('home.match_title_highlight') }}</span>
                        </h2>
                        <p class="text-white-50 mb-4 d-none d-sm-block">
                            {{ __('home.match_desc') }}
                        </p>

                        <span class="btn-match-cta">
                            {{ __('home.match_cta') }}
                            <span class="material-symbols-outlined ms-2">favorite</span>
                        </span>
                    </div>

                    <div class="col-md-5 d-none d-md-block"></div>
                </div>
            </div>
        </a>
    </div>
</section>

<section class="subscription-section" style="background-color: transparent;">
    <div class="container">
        <div class="subscription-card bg-white shadow-sm position-relative" style="border-radius: var(--radius-lg); overflow: hidden;">


            <div class="row g-0 align-items-stretch">

                <div class="col-12 col-lg-6 d-flex flex-column justify-content-center p-4 p-lg-5">
                    <div class="mb-3 mt-4 mt-lg-0">
                        <span class="sub-badge">
                            <span class="material-symbols-outlined" style="font-size: 1.2rem; vertical-align: middle; color: var(--color-primary);">
                                diamond
                            </span>
                            {{ __('home.subscription_badge') }}
                        </span>
                    </div>

                    <h2 class="sub-title mb-2" style="font-size: 2.2rem; line-height: 1.1;">{!! __('home.subscription_title') !!}</h2>
                    <p class="sub-desc mb-4" style="font-size: 0.95rem; color: #555;">{{ __('home.subscription_desc') }}</p>

                    <ul class="sub-benefits mb-4 list-unstyled">
                        <li class="mb-2 d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined text-success">check_circle</span>
                            <span>{!! __('home.subscription_benefit1') !!}</span>
                        </li>
                        <li class="mb-2 d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined text-success">check_circle</span>
                            <span>{{ __('home.subscription_benefit2') }}</span>
                        </li>
                        <li class="mb-0 d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined text-success">check_circle</span>
                            <span>{{ __('home.subscription_benefit3') }}</span>
                        </li>
                    </ul>

                    <div>
                        <button class="btn-premium-gold">{{ __('home.subscription_cta') }}</button>
                    </div>
                </div>

                <div class="col-12 col-lg-6 position-relative" style="min-height: 350px;">
                    <img src="{{ asset('images/hero_suscripcion.jpg') }}" alt="Suscripción Productos Herrera" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" loading="lazy">

                    <div class="floating-delivery-card position-absolute bottom-0 end-0 m-3 m-lg-4" style="z-index: 5; min-width: 240px;">
                        <div class="d-flex align-items-center">
                            <div class="truck-icon-wrapper">
                                <span class="material-symbols-outlined">local_shipping</span>
                            </div>
                            <div class="ms-3 text-start">
                                <span class="delivery-label">{{ __('home.subscription_delivery_label') }}</span>
                                <strong class="delivery-date d-block" id="fecha-entrega-dinamica" style="font-size: 1.1rem;">{{ __('home.subscription_delivery_date') }}</strong>
                            </div>
                        </div>

                        <div class="delivery-progress-bg mt-2">
                            <div class="delivery-progress-fill" style="width: 45%;"></div>
                        </div>

                        <div class="text-end mt-1">
                            <span class="delivery-status" style="font-size: 0.7rem; color: rgba(255,255,255,0.7);">{{ __('home.subscription_delivery_status') }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<section class="testimonials-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-subtitle d-block mb-2">{{ __('home.testimonials_subtitle') }}</span>
            <h2 class="section-title">{{ __('home.testimonials_title') }}</h2>
        </div>

        <div class="testimonials-mobile-wrapper position-relative">

            <div class="row g-4 testimonials-slider" id="testimonialsSlider">

                @foreach(__('home.testimonials') as $testimonial)
                <div class="col-12 col-md-6 col-lg-3 card-item">
                    <div class="testimonial-card">
                        <div class="testimonial-stars">
                            <span class="material-symbols-outlined">star</span>
                            <span class="material-symbols-outlined">star</span>
                            <span class="material-symbols-outlined">star</span>
                            <span class="material-symbols-outlined">star</span>
                            <span class="material-symbols-outlined">star</span>
                        </div>
                        <p class="testimonial-text">"{{ $testimonial['quote'] }}"</p>
                        <div class="testimonial-author">
                            <img src="{{ asset('images/' . $testimonial['img']) }}" alt="{{ $testimonial['name'] }}" class="author-img" loading="lazy">
                            <div class="author-info">
                                <h4 class="author-name">{{ $testimonial['name'] }}</h4>
                                <p class="author-role">{{ $testimonial['role'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach

            </div>

            <div class="custom-indicators d-md-none mt-4">
                @foreach(__('home.testimonials') as $i => $testimonial)
                <button type="button" class="indicator-dot {{ $i === 0 ? 'active' : '' }}" data-index="{{ $i }}" aria-label="{{ __('home.testimonial_aria_label', ['n' => $i + 1]) }}"></button>
                @endforeach
            </div>

        </div>
    </div>
</section>

</div>
@endsection