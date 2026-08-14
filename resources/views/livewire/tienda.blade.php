<div>
    {{-- Estilos de esta pantalla (.filter-sidebar/.filter-title/.category-link/
         .tienda-results-count) viven en public/css/style.css, no en un <style> acá --
         ver CLAUDE.md. --}}

    {{-- Skeleton de página completa: tapa el contenido real (ya renderizado debajo,
         sin JS) hasta que 'load' confirma que imágenes/assets terminaron -- mismo
         mecanismo que "#home-skeleton" en welcome.blade.php, generalizado vía la
         clase compartida ".page-skeleton" (ver style.css y la sección "1.6" de
         app.js). Reusa <x-skeleton-product-card> -- el MISMO componente que ya usa
         la grilla real más abajo para su propio wire:loading, así que la forma
         coincide exacto con la real.

         "wire:ignore" es OBLIGATORIO acá -- este div vive dentro de la plantilla
         del propio componente Livewire (Tienda), así que CUALQUIER wire:click de
         esta pantalla (setCategoria, orden, y sobre todo cargarMas) re-renderiza
         y hace morph de TODO el componente, este div incluido. El server siempre
         lo manda con la clase base ("page-skeleton", sin "--hidden") porque quién
         le agrega "--hidden" es JS del lado del cliente (ver app.js, sección
         "1.6") en respuesta a 'load' -- Livewire no tiene forma de saber eso.
         Sin "wire:ignore", el morph pisaba esa clase agregada por JS con la
         versión "recién cargada" del server en cada respuesta, así que el
         overlay de skeleton volvía a tapar toda la pantalla después de CADA
         petición Livewire, no solo la primera vez -- bug real, reportado y
         confirmado con el HTML de la respuesta de /livewire/update. Con
         "wire:ignore" Livewire deja este nodo completamente en paz después del
         primer render: lo que JS le haya hecho (agregar "--hidden") se queda
         como está, pase lo que pase con el resto del componente. --}}
    <div id="tienda-skeleton" class="page-skeleton" aria-hidden="true" wire:ignore>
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

        <div class="container py-4">
            <div class="skeleton mb-3 d-none d-md-block" style="height: 12px; width: 160px;"></div>

            {{-- Pills de categoría (mobile) -- mismo shape que .category-pill-row. --}}
            <div class="d-flex gap-2 mb-4 d-lg-none" style="overflow: hidden;">
                @for ($i = 0; $i < 5; $i++)
                <div class="skeleton flex-shrink-0" style="height: 36px; width: 100px; border-radius: 50px;"></div>
                @endfor
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="skeleton" style="height: 14px; width: 120px;"></div>
                <div class="skeleton" style="height: 38px; width: 140px; border-radius: 50px;"></div>
            </div>

            <div class="row g-4">
                @for ($i = 0; $i < 8; $i++)
                <div class="col-6 col-md-4 col-lg-3">
                    <x-skeleton-product-card />
                </div>
                @endfor
            </div>
        </div>
    </div>

    <div style="background-color: var(--color-bg-cream); padding: 1.5rem 0 var(--space-lg);">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-3 d-none d-md-block">
                <ol class="breadcrumb text-uppercase m-0" style="font-size: 0.75rem; letter-spacing: 1px;">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">{{ __('nav.home') }}</a></li>
                    <li class="breadcrumb-item active fw-medium" style="color: var(--color-text-main);" aria-current="page">{{ __('tienda.breadcrumb_current') }}</li>
                </ol>
            </nav>

            {{-- Mobile/tablet: mismas categorías que la sidebar de abajo, pero en pills
                 horizontales con arrastre -- ver components/category-pills.blade.php.
                 "d-lg-none" la oculta desde lg (donde ya entra la sidebar lateral de al
                 lado, ".filter-sidebar", que a su vez lleva "d-none d-lg-block" para no
                 duplicar el mismo filtro dos veces en la misma pantalla). --}}
            <div class="d-lg-none mb-4">
                <x-category-pills
                    :categories="$categories"
                    :active="$categoria"
                    method="setCategoria"
                    all-label="{{ __('tienda.filter_all_products') }}"
                />
            </div>

            <div class="row">

                <div class="col-lg-3 mb-4 mb-lg-0 d-none d-lg-block">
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
                    {{-- Título grande (h5 con nombre de categoría/búsqueda) removido a pedido --
                         esta fila queda solo con el conteo limpio a la izquierda y Ordenar a
                         la derecha (".tienda-results-count" en public/css/style.css). El botón
                         "limpiar búsqueda" se mantiene -- sigue siendo la única forma de salir
                         del filtro de búsqueda, solo que ahora vive pegado al conteo en vez de
                         debajo del título que ya no está. --}}
                    <div class="d-flex flex-row justify-content-between align-items-center mb-4 gap-3">
                        <div>
                            <span class="tienda-results-count">{{ __('tienda.results_count', ['count' => count($products ?? [])]) }}</span>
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

                    {{-- Skeleton: conectado SOLO a los disparadores que cambian QUÉ productos
                         corresponde mostrar (categoría/orden/búsqueda) -- wire:target acá es lo
                         que evita que este mismo skeleton tape la grilla entera (colapsándola a
                         8 placeholders) cuando el disparador es "Cargar más" (cargarMas(), más
                         abajo): ese caso deja los productos YA visibles en pantalla tal cual
                         están, solo agrega los nuevos al final -- ver el spinner propio del
                         botón para su estado de carga. --}}
                    <div wire:loading.flex wire:target="setCategoria,orden,limpiarBusqueda" class="row g-4">
                        @for ($i = 0; $i < 8; $i++)
                        <div class="col-6 col-md-4 col-lg-3">
                            <x-skeleton-product-card />
                        </div>
                        @endfor
                    </div>

                    {{-- Grilla real: se oculta mientras haya una petición en curso de las que
                         cambian el filtro (mismo wire:target que el skeleton de arriba -- ver
                         ese comentario).

                         Columnas "col-6" (no "col-12 col-sm-6" como antes) a propósito: a
                         pedido, /tienda muestra 2 cards por fila desde el mobile más chico,
                         no recién desde 576px -- "col-6" ya cubre eso solo, sin necesitar el
                         paso intermedio por col-12.

                         La card sigue siendo la VERTICAL de siempre (mismo <x-product-card>,
                         sin la clase "tienda-product-grid" -- ver el comentario grande de ese
                         bloque CSS en style.css, que scopea un layout HORIZONTAL que se dejó
                         sin usar, no confundir los dos). "tienda-mobile-2col" acá abajo es un
                         scope DISTINTO: no cambia la dirección de la card (sigue vertical),
                         solo afina tamaños (radios, padding, fuentes, badges) en el
                         @media max-width:575.98px de style.css para que se vea equilibrada en
                         la columna angosta que le toca a cada card cuando hay 2 por fila en
                         vez de 1 en un teléfono chico -- el tamaño "compact" de siempre ya
                         alcanzaba para las columnas más anchas de 576px en adelante (donde
                         antes ya había 2 por fila, vía "col-sm-6"), así que ese rango no
                         necesita ningún ajuste nuevo. --}}
                    <div wire:loading.remove wire:target="setCategoria,orden,limpiarBusqueda" class="row g-4 tienda-mobile-2col">
                        @forelse($products as $product)
                        <div class="col-6 col-md-4 col-lg-3" wire:key="product-{{ $product->id }}">
                            <x-product-card :product="$product" :compact="true" />
                        </div>
                        @empty
                        <div class="col-12 text-center py-5">
                            <span class="material-symbols-rounded material-symbols-filled fs-1 text-muted mb-3">package_2</span>
                            <h5 class="fw-semibold" style="color: #2b170f;">{{ __('tienda.empty_title') }}</h5>
                            <p class="text-muted">{{ __('tienda.empty_desc') }}</p>
                        </div>
                        @endforelse
                    </div>

                    {{-- "Cargar más": trae la próxima tanda de self::PER_PAGE (8, ver
                         Tienda::cargarMas()) sin recargar la página ni volver a traer los
                         productos ya mostrados -- justo el "de 8 en 8" pedido, para que la
                         respuesta de cada request sea chica en vez de una sola con el catálogo
                         entero. Solo aparece si realmente queda más (hasMoreProducts, calculado
                         en Tienda::render() contra el total SIN el take()). --}}
                    @if($hasMoreProducts)
                    <div class="mt-5 d-flex justify-content-center">
                        <button type="button" wire:click="cargarMas" wire:loading.attr="disabled" wire:target="cargarMas"
                            class="pd-btn-outline d-inline-flex align-items-center gap-2">
                            <span wire:loading.remove wire:target="cargarMas">{{ __('tienda.load_more') }}</span>
                            <span wire:loading.flex wire:target="cargarMas" class="align-items-center gap-2">
                                <span class="tienda-load-more-spinner"></span>
                                {{ __('tienda.load_more_loading') }}
                            </span>
                        </button>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
