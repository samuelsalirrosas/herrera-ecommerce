// --- BUSCADOR DEL NAVBAR (Alpine.js) ---
// Componente standalone reutilizado por el buscador desktop y el mobile
// (ver x-data="searchBar()" en layouts/app.blade.php). Consume
// GET /api/search (ver App\Http\Controllers\Api\SearchController) con
// debounce + AbortController para no saturar el servidor mientras el
// usuario escribe, y guarda/lee en localStorage el historial de búsquedas
// (zero-state, bloque inferior) -- ver SEARCH_HISTORY_STORAGE_KEY abajo.
// Los productos de "Seguir comprando" (zero-state, bloque superior) NO
// vienen de localStorage: combinan el carrito real (GET /api/cart/preview,
// vive en session('cart')) con los vistos recientemente (localStorage).
//
// Flujo de estados:
//   input vacío + focus  -> zero-state ("Seguir comprando" + historial)
//   input con texto      -> active-state (solo nombres, ver /api/search)
//   click afuera / Esc   -> cierra el panel (sin perder lo tipeado)
const SEARCH_RECENT_STORAGE_KEY = 'herrera_recent_products';
const SEARCH_HISTORY_STORAGE_KEY = 'herrera_search_history';
const SEARCH_RECENT_MAX_ITEMS = 8;
const SEARCH_HISTORY_MAX_ITEMS = 10;
const SEARCH_CONTINUE_SHOPPING_MAX_ITEMS = 10;

document.addEventListener('alpine:init', () => {
    Alpine.data('searchBar', () => ({
        query: '',
        isOpen: false,
        isLoading: false,
        results: [],
        recent: [],
        cart: [],
        searchHistory: [],
        hasError: false,
        abortController: null,
        // Estado del slider de "seguir comprando" (ver .search-recent-nav en
        // el blade) -- se recalculan con updateRecentScrollState(), nunca a
        // mano, para que botón y posición real del scroll no se desincronicen.
        recentCanScrollPrev: false,
        recentCanScrollNext: false,

        init() {
            this.loadRecent();
            this.loadSearchHistory();
        },

        onFocus() {
            this.isOpen = true;
            if (this.query.trim().length > 0) {
                this.runSearch();
                return;
            }

            // Reset inmediato: "recent" (localStorage) ya está disponible
            // desde init(), sin depender de red, así que el slider no debe
            // quedar a la espera de loadCart() para mostrarse en su posición
            // correcta -- bajo un server lento eso podía tardar más que la
            // ventana en la que el usuario ya está mirando el panel.
            // $nextTick: continueShoppingItems() recién se pinta en el DOM
            // después de que Alpine reacciona a este cambio -- medir el
            // scroll antes de eso vería el <div> todavía vacío/viejo.
            this.$nextTick(() => this.resetRecentScroll());

            // Se refresca en cada focus (no solo una vez al cargar la
            // página) porque el carrito puede haber cambiado desde entonces
            // -- ej. el usuario agregó algo con los botones +/- de otra
            // pestaña, o vía Livewire sin recargar esta página. Si trae
            // ítems nuevos, se vuelve a medir una vez que la lista cambió.
            this.loadCart().then(() => {
                this.$nextTick(() => this.resetRecentScroll());
            });
        },

        // Vuelve el slider de "seguir comprando" al inicio -- sin esto,
        // .search-recent-scroll conserva el scrollLeft de la última vez que
        // se abrió el dropdown (Alpine no destruye el nodo al cerrar con
        // x-show, solo lo oculta), así que podía quedar mostrando el último
        // producto en vez del primero.
        resetRecentScroll() {
            if (this.$refs.recentScroll) {
                this.$refs.recentScroll.scrollLeft = 0;
            }
            this.updateRecentScrollState();
        },

        // Decide si hay algo más para atrás/adelante -- oculta el botón
        // correspondiente cuando no (ver x-show en el blade). Los 4px de
        // margen en "next" son por redondeo de sub-píxel entre navegadores
        // (scrollWidth/clientWidth no siempre casan exacto en el límite).
        updateRecentScrollState() {
            const el = this.$refs.recentScroll;
            if (!el) {
                this.recentCanScrollPrev = false;
                this.recentCanScrollNext = false;
                return;
            }
            this.recentCanScrollPrev = el.scrollLeft > 0;
            this.recentCanScrollNext = el.scrollLeft < el.scrollWidth - el.clientWidth - 4;
        },

        // "Seguir comprando": carrito primero (más urgente para retomar la
        // compra), después vistos recientemente -- deduplicados por id para
        // no mostrar el mismo producto dos veces si está en ambas listas.
        continueShoppingItems() {
            const seen = new Set();
            const combined = [];

            [...this.cart, ...this.recent].forEach((item) => {
                if (seen.has(item.id)) {
                    return;
                }
                seen.add(item.id);
                combined.push(item);
            });

            return combined.slice(0, SEARCH_CONTINUE_SHOPPING_MAX_ITEMS);
        },

        // Botones de avanzar/retroceder sobre .search-recent-scroll (ver
        // search-dropdown.blade.php). direction: -1 (atrás) o 1 (adelante).
        // Se mueve dos tarjetas (240px = 2 * 120px, ver .search-recent-card)
        // por click en vez de una sola, para que el click se sienta útil.
        scrollRecent(direction) {
            this.$refs.recentScroll?.scrollBy({ left: direction * 240, behavior: 'smooth' });
        },

        // Handler SIN debounce (ver @input en el blade): actualiza el estado
        // visual al toque (abrir panel, mostrar spinner, vaciar resultados
        // viejos) para que la UI no se sienta atrasada frente al debounce de
        // abajo, que solo retrasa la llamada de red en sí.
        onInputImmediate() {
            this.isOpen = true;
            this.hasError = false;

            if (this.query.trim().length === 0) {
                this.results = [];
                this.isLoading = false;
                if (this.abortController) {
                    this.abortController.abort();
                }
                return;
            }

            this.isLoading = true;
        },

        async runSearch() {
            const q = this.query.trim();

            if (q.length === 0) {
                this.results = [];
                this.isLoading = false;
                return;
            }

            // Cancela la request en vuelo anterior -- si el usuario ya siguió
            // escribiendo, esa respuesta ya no sirve y no tiene sentido
            // esperarla (ni dejar que "pise" los resultados nuevos si llega
            // tarde).
            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            const locale = document.documentElement.lang === 'en' ? 'en' : 'es';
            const params = new URLSearchParams({ q, locale, per_page: 6 });

            try {
                const response = await fetch(`/api/search?${params.toString()}`, {
                    signal: this.abortController.signal,
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();

                // Guarda de re-entrancia: si mientras esta request viajaba el
                // usuario borró/cambió el texto, esta respuesta ya está
                // obsoleta -- se descarta en vez de reemplazar this.results.
                if (q !== this.query.trim()) {
                    return;
                }

                this.results = payload.data ?? [];
                this.hasError = false;
                // Se guarda en el historial recién con la respuesta OK, no al
                // tipear cada letra -- así el historial refleja búsquedas
                // reales, no cada estado intermedio de "caf", "café", etc.
                this.saveSearchHistory(q);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                this.results = [];
                this.hasError = true;
            } finally {
                if (q === this.query.trim()) {
                    this.isLoading = false;
                }
            }
        },

        // Click sobre un término del historial: lo vuelve a buscar, igual
        // que en Amazon.
        // Click en un término del historial: NO busca dentro del dropdown --
        // redirige directo a /tienda con ese término como filtro (ver
        // App\Livewire\Tienda::$buscar), igual que un buscador real de
        // e-commerce. data-tienda-url viene del <form> (ver
        // layouts/app.blade.php) para no hardcodear la ruta con locale acá.
        selectSearchTerm(term) {
            const tiendaUrl = this.$root.dataset.tiendaUrl;
            const params = new URLSearchParams({ buscar: term });
            window.location.href = `${tiendaUrl}?${params.toString()}`;
        },

        closeDropdown() {
            this.isOpen = false;
        },

        clearQuery() {
            this.query = '';
            this.results = [];
            this.hasError = false;
            this.isLoading = false;
            if (this.abortController) {
                this.abortController.abort();
            }
            this.$refs.input?.focus();
        },

        selectProduct(product) {
            this.saveRecent(product);
            window.location.href = product.url;
        },

        loadRecent() {
            try {
                const raw = localStorage.getItem(SEARCH_RECENT_STORAGE_KEY);
                this.recent = raw ? JSON.parse(raw) : [];
            } catch (error) {
                this.recent = [];
            }
        },

        saveRecent(product) {
            const entry = {
                id: product.id,
                name: product.name,
                slug: product.slug,
                price: product.price,
                price_from: product.price_from,
                image_url: product.image_url,
                url: product.url,
            };

            try {
                let list = this.recent.filter((item) => item.id !== entry.id);
                list.unshift(entry);
                list = list.slice(0, SEARCH_RECENT_MAX_ITEMS);
                localStorage.setItem(SEARCH_RECENT_STORAGE_KEY, JSON.stringify(list));
                this.recent = list;
            } catch (error) {
                // localStorage lleno o deshabilitado (modo privado, cuota
                // excedida): la búsqueda sigue funcionando igual, solo no
                // persiste el historial de esta sesión.
            }
        },

        async loadCart() {
            try {
                const response = await fetch('/api/cart/preview', {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                const payload = await response.json();
                this.cart = payload.data ?? [];
            } catch (error) {
                this.cart = [];
            }
        },

        loadSearchHistory() {
            try {
                const raw = localStorage.getItem(SEARCH_HISTORY_STORAGE_KEY);
                this.searchHistory = raw ? JSON.parse(raw) : [];
            } catch (error) {
                this.searchHistory = [];
            }
        },

        saveSearchHistory(term) {
            try {
                let list = this.searchHistory.filter(
                    (existing) => existing.toLowerCase() !== term.toLowerCase()
                );
                list.unshift(term);
                list = list.slice(0, SEARCH_HISTORY_MAX_ITEMS);
                localStorage.setItem(SEARCH_HISTORY_STORAGE_KEY, JSON.stringify(list));
                this.searchHistory = list;
            } catch (error) {
                // Igual que saveRecent(): sin historial persistente si
                // localStorage no está disponible, pero la búsqueda sigue
                // funcionando.
            }
        },

        // Botón "X" de una fila del historial -- @click.stop en el blade
        // evita que este click también dispare selectSearchTerm() de la
        // fila completa.
        removeSearchHistoryEntry(term) {
            try {
                const list = this.searchHistory.filter((existing) => existing !== term);
                localStorage.setItem(SEARCH_HISTORY_STORAGE_KEY, JSON.stringify(list));
                this.searchHistory = list;
            } catch (error) {
                // No-op: si localStorage falla acá, la próxima carga de
                // página igual reflejará lo que sea que quedó guardado.
            }
        },
    }));
});
