<div>
    <style>
        /* Estilos de los filtros (Sidebar) */
        .filter-sidebar {
            background-color: #fffdf9;
            border-radius: var(--radius-lg);
            border: 1px solid var(--color-border-subtle);
        }

        .filter-title {
            color: #2b170f;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 1px;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--color-primary);
            display: inline-block;
        }

        .category-link {
            color: #555;
            text-decoration: none;
            display: block;
            padding: 8px 12px;
            border-radius: var(--radius-md);
            margin-bottom: var(--spacing-sm);
            transition: color 0.2s ease, background-color 0.2s ease;
        }

        .category-link:last-child {
            margin-bottom: 0;
        }

        button.category-link {
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font: inherit;
        }

        .category-link:hover,
        .category-link.active {
            color: var(--color-primary);
            font-weight: 600;
            background-color: rgba(var(--color-primary-rgb), 0.07);
        }
    </style>

    <div style="background-color: var(--color-bg-cream); padding: 1.5rem 0 var(--space-lg);">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb text-uppercase m-0" style="font-size: 0.75rem; letter-spacing: 1px;">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">{{ __('nav.home') }}</a></li>
                    <li class="breadcrumb-item active fw-medium" style="color: var(--color-text-main);" aria-current="page">{{ __('tienda.breadcrumb_current') }}</li>
                </ol>
            </nav>
            <div class="row">

                <div class="col-lg-3 mb-4 mb-lg-0">
                    <div class="filter-sidebar p-4 position-sticky" style="top: 20px;">

                        <div class="mb-4">
                            <span class="filter-title">{{ __('tienda.filter_categories') }}</span>
                            <div class="d-flex flex-column">

                                <button type="button" wire:click="setCategoria(null)" wire:loading.attr="disabled"
                                    class="category-link {{ !$categoria ? 'active' : '' }}">
                                    {{ __('tienda.filter_all_products') }}
                                </button>

                                @foreach($categories as $category)
                                <button type="button" wire:key="cat-{{ $category->id }}" wire:click="setCategoria({{ $category->id }})" wire:loading.attr="disabled"
                                    class="category-link {{ (string) $categoria === (string) $category->id ? 'active' : '' }}">
                                    {{ $category->name }}
                                </button>
                                @endforeach

                            </div>
                        </div>

                    </div>
                </div>

                <div class="col-lg-9">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                        <div>
                            <h5 class="fw-semibold text-brown mb-0" style="color: #2b170f;">
                                @if($buscar !== '')
                                    {{ __('tienda.search_results_heading', ['query' => $buscar]) }}
                                @elseif($categoria)
                                    {{ $categories->firstWhere('id', $categoria)->name ?? __('tienda.category_fallback') }}
                                @else
                                    {{ __('tienda.heading_all_products') }}
                                @endif
                            </h5>
                            <span class="text-muted small">{{ __('tienda.results_count', ['count' => count($products ?? [])]) }}</span>
                            @if($buscar !== '')
                                <button type="button" wire:click="limpiarBusqueda" wire:loading.attr="disabled" class="btn btn-link btn-sm p-0 ms-2 align-baseline">
                                    {{ __('tienda.search_clear_filter') }}
                                </button>
                            @endif
                        </div>

                        <x-herrera-select
                            model="orden"
                            label="{{ __('tienda.sort_label') }}"
                            :options="[
                                'relevantes' => __('tienda.sort_relevant'),
                                'precio_bajo' => __('tienda.sort_price_low'),
                                'precio_alto' => __('tienda.sort_price_high'),
                                'nuevos' => __('tienda.sort_newest'),
                            ]"
                        />
                    </div>

                    {{-- Skeleton: se conecta al estado de carga real del componente (wire:loading sin
                         wire:target reacciona a CUALQUIER acción/propiedad que dispare una petición:
                         categoría, orden, precio, o lo próximo que se agregue) --}}
                    <div wire:loading.flex class="row g-4">
                        @for ($i = 0; $i < 8; $i++)
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <x-skeleton-product-card />
                        </div>
                        @endfor
                    </div>

                    {{-- Grilla real: se oculta mientras haya cualquier petición en curso de este componente --}}
                    <div wire:loading.remove class="row g-4">
                        @forelse($products as $product)
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3" wire:key="product-{{ $product->id }}">
                            <x-product-card :product="$product" :compact="true" />
                        </div>
                        @empty
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-box-open fs-1 text-muted mb-3"></i>
                            <h5 class="fw-semibold" style="color: #2b170f;">{{ __('tienda.empty_title') }}</h5>
                            <p class="text-muted">{{ __('tienda.empty_desc') }}</p>
                        </div>
                        @endforelse
                    </div>

                    <div class="mt-5 d-flex justify-content-center">
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
