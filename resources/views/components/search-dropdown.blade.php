{{-- Panel desplegable del buscador (zero-state + active-state). Vive dentro
     del <form x-data="searchBar()"> (desktop y mobile, ver layouts/app.blade.php)
     -- no tiene x-data propio, hereda el estado del form padre. Extraído a un
     componente aparte solo para no duplicar este bloque dos veces (desktop +
     mobile), no porque necesite su propio scope de Blade. --}}
<div class="search-dropdown" x-show="isOpen" x-cloak x-transition.opacity.duration.150ms @click.stop>
    <div class="search-dropdown-inner">

        {{-- Zero-state: input vacío + focus. Dos bloques que pueden convivir:
             "Seguir comprando" (carrito + vistos recientemente) arriba, el
             historial de búsquedas abajo -- igual que Amazon. --}}
        <template x-if="query.length === 0">
            <div>
                <template x-if="continueShoppingItems().length === 0 && searchHistory.length === 0">
                    <p class="search-empty-state">{{ __('nav.search_recent_empty') }}</p>
                </template>

                <template x-if="continueShoppingItems().length > 0">
                    <div>
                        <h6 class="text-warning text-uppercase fw-medium mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">{{ __('nav.search_continue_shopping') }}</h6>
                        <div class="search-recent-slider">
                            <button type="button" class="search-recent-nav search-recent-nav-prev" x-show="recentCanScrollPrev" x-cloak @click="scrollRecent(-1)" aria-label="{{ __('nav.search_prev') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                    <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z" />
                                </svg>
                            </button>

                            <div class="search-recent-scroll" x-ref="recentScroll" @scroll="updateRecentScrollState()">
                                <template x-for="product in continueShoppingItems()" :key="product.id">
                                    <button type="button" class="search-recent-card" @click="selectProduct(product)">
                                        <span class="search-recent-card-img">
                                            {{-- onerror con this.onerror=null primero: si el placeholder de
                                                 abajo también fallara por algún motivo, evita un loop
                                                 infinito de intentos -- mismo fallback que usa
                                                 product-card.blade.php (images/producto-cafe.png). --}}
                                            <img :src="product.image_url" :alt="product.name" loading="lazy"
                                                 onerror="this.onerror=null; this.src='{{ asset('images/producto-cafe.png') }}';">
                                        </span>
                                        <span class="search-recent-card-name" x-text="product.name"></span>
                                    </button>
                                </template>
                            </div>

                            <button type="button" class="search-recent-nav search-recent-nav-next" x-show="recentCanScrollNext" x-cloak @click="scrollRecent(1)" aria-label="{{ __('nav.search_next') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                    <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>

                <template x-if="searchHistory.length > 0">
                    <div class="search-history-list" :class="{ 'search-history-list--divider': continueShoppingItems().length > 0 }">
                        <template x-for="term in searchHistory" :key="term">
                            <button type="button" class="search-history-item" @click="selectSearchTerm(term)">
                                <span class="search-history-item-text" x-text="term"></span>
                                <span class="search-history-item-remove" @click.stop="removeSearchHistoryEntry(term)" aria-label="{{ __('nav.search_clear') }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                                    </svg>
                                </span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </template>

        {{-- Active-state: input con texto. Solo el nombre del producto (con
             la porción que matcheó resaltada en negrita por Meilisearch),
             sin imagen/precio -- igual que las sugerencias de Amazon. --}}
        <template x-if="query.length > 0">
            <div>
                <template x-if="isLoading">
                    <div>
                        <template x-for="n in 4" :key="n">
                            <div class="search-loading-row">
                                <div class="skeleton" style="height: 14px; width: 70%;"></div>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="!isLoading && hasError">
                    <p class="search-empty-state">{{ __('nav.search_error') }}</p>
                </template>

                <template x-if="!isLoading && !hasError && results.length === 0">
                    <p class="search-empty-state" x-text="'{{ __('nav.search_no_results', ['query' => ':query']) }}'.replace(':query', query)"></p>
                </template>

                <template x-if="!isLoading && !hasError && results.length > 0">
                    <div>
                        <template x-for="product in results" :key="product.id">
                            <button type="button" class="search-suggestion" @click="selectProduct(product)">
                                <svg class="search-suggestion-icon" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" />
                                </svg>
                                <span class="search-suggestion-name" x-html="product.highlight"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </template>

    </div>
</div>
