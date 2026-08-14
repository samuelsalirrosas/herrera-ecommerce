// --- EASING COMPARTIDO (carrusel de producto con drag/inercia) ---
// Resuelve la misma curva que un cubic-bezier() de CSS pero como función JS,
// para usar con requestAnimationFrame en vez de una transición CSS estática
// (necesitamos animar hacia un destino que se calcula recién al soltar el drag).
function herreraCubicBezier(x1, y1, x2, y2) {
    const A = (a1, a2) => 1 - 3 * a2 + 3 * a1;
    const B = (a1, a2) => 3 * a2 - 6 * a1;
    const C = (a1) => 3 * a1;
    const calcBezier = (t, a1, a2) => ((A(a1, a2) * t + B(a1, a2)) * t + C(a1)) * t;
    const getSlope = (t, a1, a2) => 3 * A(a1, a2) * t * t + 2 * B(a1, a2) * t + C(a1);
    return function (x) {
        let t = x;
        for (let i = 0; i < 4; i++) {
            const slope = getSlope(t, x1, x2);
            if (slope === 0) break;
            t -= (calcBezier(t, x1, x2) - x) / slope;
        }
        return calcBezier(t, y1, y2);
    };
}
// Ease-out suave y pausado, sensación premium sin rebote (ver spec del carrusel).
window.herreraEaseOutSoft = herreraCubicBezier(0.16, 1, 0.3, 1);

// --- LÓGICA QUE CORRE AL CARGAR LA PÁGINA ---
document.addEventListener('DOMContentLoaded', function () {

    // --- 1. LÓGICA DEL BUSCADOR (placeholder animado) ---
    // El valor del input, el botón de limpiar y el panel de sugerencias ahora
    // los maneja Alpine (x-data="searchBar()", ver public/js/search-bar.js y
    // el <form> en layouts/app.blade.php) -- acá solo queda la animación
    // decorativa del placeholder, que es independiente de eso.
    const searchInput = document.getElementById('navbarSearchInput');

    if (searchInput) {
        const placeholders = ["Bebida Probiótica...", "Café de origen...", "Miel silvestre...", "Cacao orgánico..."];
        let currentPlaceholderIndex = 0;
        let currentCharIndex = 0;
        let isDeleting = false;

        function animatePlaceholder() {
            if (document.activeElement === searchInput) {
                searchInput.setAttribute('placeholder', 'Buscar...');
                setTimeout(animatePlaceholder, 1000);
                return;
            }
            const currentWord = placeholders[currentPlaceholderIndex];
            searchInput.setAttribute('placeholder', isDeleting ? currentWord.substring(0, currentCharIndex--) : currentWord.substring(0, currentCharIndex++));

            let timeout = isDeleting ? 50 : 100;
            if (!isDeleting && currentCharIndex === currentWord.length + 1) {
                isDeleting = true;
                timeout = 2000;
            } else if (isDeleting && currentCharIndex === 0) {
                isDeleting = false;
                currentPlaceholderIndex = (currentPlaceholderIndex + 1) % placeholders.length;
                timeout = 500;
            }
            setTimeout(animatePlaceholder, timeout);
        }
        animatePlaceholder();
    }

    // --- 1.5. SKELETON DE PÁGINA COMPLETA (HOME) ---
    // Solo existe #home-skeleton en welcome.blade.php. Se espera a 'load' (no
    // DOMContentLoaded) porque queremos que imágenes/assets ya hayan terminado,
    // no solo el HTML. El contenido real ya está en el DOM desde el SSR de Blade,
    // el skeleton solo lo tapa visualmente mientras tanto (ver style.css).
    //
    // 'load' NO espera a las imágenes con loading="lazy" que aún no entraron al
    // viewport (nunca arrancan su fetch, así que no bloquean el evento) — varias
    // imágenes below-the-fold del Home (categorías, testimonios, suscripción) lo
    // son. Decisión: no extender el bloqueo más allá de 'load' para esperarlas.
    // Mientras html.skeleton-loading esté presente el scroll está bloqueado, así
    // que el usuario no puede desplazarse hasta esas secciones todavía — no hay
    // pop-in visible real. Si en el futuro se quita loading="lazy" de alguna de
    // esas imágenes (ej. pasa a ser visible en el primer viewport), hay que
    // revisar este punto de nuevo.
    //
    // Fallback de 4s: 'load' espera TODO -- incluidas 3 hojas de estilo de CDNs
    // externos (Font Awesome, flag-icons, Google Fonts) que este JS no controla.
    // Si alguna de esas se cuelga o tarda de más (red lenta/inestable, típico en
    // mobile), sin este fallback el overlay se quedaría tapando la pantalla
    // indefinidamente y el scroll bloqueado -- justo el bug reportado de
    // "skeleton cubre toda la pantalla". Con el fallback, a los 4s se oculta
    // igual aunque 'load' no haya llegado: el contenido real ya está en el DOM
    // (SSR), así que mostrarlo sin esperar más no deja huecos vacíos.
    function hideSkeletonOnLoadOrTimeout(el, hiddenClass, timeoutMs) {
        let done = false;
        function finish() {
            if (done) return;
            done = true;
            el.classList.add(hiddenClass);
            document.documentElement.classList.remove('skeleton-loading');
        }
        window.addEventListener('load', finish);
        setTimeout(finish, timeoutMs);
    }

    const homeSkeleton = document.getElementById('home-skeleton');
    if (homeSkeleton) {
        hideSkeletonOnLoadOrTimeout(homeSkeleton, 'home-skeleton--hidden', 4000);
    }

    // --- 1.6. SKELETON DE PÁGINA COMPLETA (TIENDA / PEDIDOS / PERFIL) ---
    // Mismo mecanismo que el bloque "1.5" de arriba (home), generalizado: estas 3
    // pantallas usan una clase compartida ("page-skeleton", ver style.css) en vez
    // de un id propio -- "#tienda-skeleton"/"#orders-skeleton"/"#profile-skeleton"
    // en tienda.blade.php/mis-pedidos.blade.php/profile.blade.php. Un bloque
    // aparte (no se fusiona con el de arriba) a propósito: "#home-skeleton" ya
    // funciona con su propio nombre de clase histórico
    // (".home-skeleton--hidden") y no vale la pena tocarlo solo por DRY.
    const pageSkeleton = document.querySelector('.page-skeleton');
    if (pageSkeleton) {
        hideSkeletonOnLoadOrTimeout(pageSkeleton, 'page-skeleton--hidden', 4000);
    }

    // --- 2. LÓGICA DE SLIDERS (TINY SLIDER) ---
    const productSliders = document.querySelectorAll('.tns-product-slider');
    productSliders.forEach(function (slider) {
        if (slider.children.length > 0) {
            const wrapper = slider.closest('.slider-wrapper');
            const controlsContainer = wrapper ? wrapper.querySelector('.slider-controls') : null;
            tns({
                container: slider,
                items: 1,
                // center + edgePadding (solo mobile, revertidos abajo en el breakpoint 576):
                // la card activa queda SIEMPRE completa y centrada en el viewport, con un
                // asomo simétrico de las cards vecinas a cada lado -- tiny-slider mide el
                // ancho real disponible y calcula el ancho del item + el offset de cada
                // slide a partir de esto, así que el snap al soltar el swipe (misma
                // mecánica de siempre, sin tocarla) siempre cae con la card centrada,
                // nunca a medias.
                center: true,
                edgePadding: 60,
                slideBy: 1,
                autoplay: true,
                autoplayTimeout: 4000,
                autoplayButtonOutput: false,
                controls: true,
                controlsContainer: controlsContainer,
                nav: false,
                mouseDrag: true,
                // 0 (no 15) en mobile a propósito: el gutter de tiny-slider agrega el
                // espacio como margen de UN solo lado del slide, no repartido -- con
                // center:true eso se traducía en un asomo más ancho de un lado que del
                // otro (confirmado midiendo el layout real). Sin gutter, edgePadding
                // solo queda simétrico en los dos costados; el espacio "de aire" entre
                // la card activa y cada asomo lo sigue dando el propio p-3/padding de
                // .slider-item (ver style.css), no hace falta el gutter para eso.
                gutter: 0,
                responsive: {
                    // >=576px: layout de siempre (varias cards completas, sin asomo
                    // centrado) -- se resetean acá center/edgePadding/gutter porque
                    // tiny-slider acumula los breakpoints anteriores, si no quedarían
                    // pisando el valor de mobile en desktop/tablet también.
                    576: { items: 2, center: false, edgePadding: 0, gutter: 15 },
                    768: { items: 3 },
                    992: { items: 4 },
                    1200: { items: 5 }
                }
            });
        }
    });

    // --- 5. LÓGICA DE TESTIMONIOS (MÓVIL) ---
    const testSlider = document.getElementById('testimonialsSlider');
    const dots = document.querySelectorAll('.indicator-dot');
    if (testSlider && dots.length > 0) {
        testSlider.addEventListener('scroll', () => {
            const activeIndex = Math.round(testSlider.scrollLeft / testSlider.offsetWidth);
            dots.forEach((dot, i) => dot.classList.toggle('active', i === activeIndex));
        });
        dots.forEach((dot) => {
            dot.addEventListener('click', (e) => {
                const targetIndex = parseInt(e.target.getAttribute('data-index'));
                testSlider.scrollTo({ left: testSlider.offsetWidth * targetIndex, behavior: 'smooth' });
            });
        });
    }

    // --- LÓGICA DE BOTONES DE CANTIDAD EN SLIDERS ---
    const qtySliders = document.querySelectorAll('.qty-slider');
    qtySliders.forEach(container => {
        const minusBtn = container.querySelector('.btn-minus');
        const plusBtn = container.querySelector('.btn-plus');
        const input = container.querySelector('.qty-input');
        if (plusBtn && minusBtn && input) {
            plusBtn.addEventListener('click', () => {
                input.value = (parseInt(input.value) || 1) + 1;
                minusBtn.disabled = false;
            });
            minusBtn.addEventListener('click', () => {
                let val = (parseInt(input.value) || 1) - 1;
                input.value = val > 0 ? val : 1;
                if (input.value <= 1) minusBtn.disabled = true;
            });
        }
    });

    // Los modales #shippingModal y #deliveryModal (retiro en tienda) ahora se
    // renderizan desde Blade/Livewire (ver ProductDetail.php y
    // product-detail.blade.php) -- ya no necesitan JS para poblar su contenido.

    // --- 6. STORIES DEL HOME (VISOR TIPO INSTAGRAM) ---
    // #storiesData solo existe en welcome.blade.php cuando hay stories activas
    // (ver App\Models\Story). Un progreso único (requestAnimationFrame) maneja
    // tanto fotos (duración fija configurada en Filament) como videos (duración
    // real del archivo, detectada al cargar metadata).
    (function initStoryViewer() {
        const dataEl = document.getElementById('storiesData');
        const viewer = document.getElementById('storyViewer');
        if (!dataEl || !viewer) return;

        let stories;
        try {
            stories = JSON.parse(dataEl.textContent);
        } catch (e) {
            return;
        }
        if (!Array.isArray(stories) || stories.length === 0) return;

        const progressRow = document.getElementById('storyProgressRow');
        const avatarEl = document.getElementById('storyViewerAvatar');
        const titleEl = document.getElementById('storyViewerTitle');
        const mediaEl = document.getElementById('storyViewerMedia');
        const playPauseBtn = document.getElementById('storyViewerPlayPause');
        const playPauseIcon = document.getElementById('storyViewerPlayPauseIcon');
        const prevBtn = viewer.querySelector('[data-story-prev]');
        const nextBtn = viewer.querySelector('[data-story-next]');

        let storyIndex = 0;
        let itemIndex = 0;
        let rafId = null;
        let startTime = null;
        // Cuánto del progreso actual ya se consumió antes de la pausa más
        // reciente (ms) -- permite retomar el conteo donde quedó en vez de
        // reiniciar la barra de progreso al reanudar.
        let elapsedOffset = 0;
        let currentDurationMs = 5000;
        let activeVideo = null;
        let isPaused = false;

        function updatePlayPauseIcon() {
            playPauseIcon.textContent = isPaused ? 'play_arrow' : 'pause';
        }

        function clearTimer() {
            if (rafId) cancelAnimationFrame(rafId);
            rafId = null;
            startTime = null;
            if (activeVideo) {
                activeVideo.pause();
                activeVideo = null;
            }
        }

        function pausePlayback() {
            if (isPaused || !rafId) return;
            elapsedOffset += performance.now() - startTime;
            cancelAnimationFrame(rafId);
            rafId = null;
            startTime = null;
            if (activeVideo) activeVideo.pause();
            isPaused = true;
            updatePlayPauseIcon();
        }

        function resumePlayback() {
            if (!isPaused) return;
            isPaused = false;
            startTime = null;
            rafId = requestAnimationFrame(tick);
            if (activeVideo) activeVideo.play().catch(() => {});
            updatePlayPauseIcon();
        }

        function togglePlayback() {
            isPaused ? resumePlayback() : pausePlayback();
        }

        function buildProgressBars(count) {
            progressRow.innerHTML = '';
            for (let i = 0; i < count; i++) {
                const bar = document.createElement('div');
                bar.className = 'story-progress-bar';
                bar.innerHTML = '<span class="story-progress-fill"></span>';
                progressRow.appendChild(bar);
            }
        }

        // Oculta prev/next cuando no hay a dónde ir -- prev en el primer item
        // de la primera story, next en el último item de la última story.
        // Dentro de una misma story con varios items, next se mantiene
        // visible hasta llegar a su último item, aunque sea la última story.
        function updateNavVisibility() {
            const story = stories[storyIndex];
            const isFirst = storyIndex === 0 && itemIndex === 0;
            const isLast = storyIndex === stories.length - 1 && itemIndex === story.items.length - 1;
            prevBtn.classList.toggle('d-none', isFirst);
            nextBtn.classList.toggle('d-none', isLast);
        }

        function setProgress(activeIdx, ratio) {
            const bars = progressRow.querySelectorAll('.story-progress-bar');
            bars.forEach((bar, i) => {
                const fill = bar.querySelector('.story-progress-fill');
                if (i < activeIdx) fill.style.width = '100%';
                else if (i === activeIdx) fill.style.width = (ratio * 100) + '%';
                else fill.style.width = '0%';
            });
        }

        function tick(timestamp) {
            if (!startTime) startTime = timestamp;
            const elapsed = elapsedOffset + (timestamp - startTime);
            const ratio = Math.min(elapsed / currentDurationMs, 1);
            setProgress(itemIndex, ratio);
            if (ratio >= 1) {
                goToItem(itemIndex + 1);
                return;
            }
            rafId = requestAnimationFrame(tick);
        }

        function renderItem() {
            clearTimer();
            isPaused = false;
            elapsedOffset = 0;
            updatePlayPauseIcon();
            updateNavVisibility();
            const story = stories[storyIndex];
            const item = story.items[itemIndex];
            mediaEl.innerHTML = '';
            currentDurationMs = (item.duration || 5) * 1000;

            if (item.isVideo) {
                const video = document.createElement('video');
                video.src = item.url;
                video.className = 'story-media-el';
                video.playsInline = true;
                video.autoplay = true;
                mediaEl.appendChild(video);
                activeVideo = video;
                video.addEventListener('loadedmetadata', () => {
                    if (video.duration && isFinite(video.duration)) {
                        currentDurationMs = video.duration * 1000;
                    }
                });
                video.play().catch(() => {});
            } else {
                const img = document.createElement('img');
                img.src = item.url;
                img.className = 'story-media-el';
                img.alt = story.title;
                mediaEl.appendChild(img);
            }

            startTime = null;
            rafId = requestAnimationFrame(tick);
        }

        function openStory(index) {
            storyIndex = index;
            itemIndex = 0;
            const story = stories[storyIndex];
            avatarEl.src = story.cover;
            titleEl.textContent = story.title;
            buildProgressBars(story.items.length);
            renderItem();
            viewer.classList.add('is-open');
            viewer.setAttribute('aria-hidden', 'false');
            document.documentElement.classList.add('story-viewer-locked');
        }

        function closeViewer() {
            clearTimer();
            viewer.classList.remove('is-open');
            viewer.setAttribute('aria-hidden', 'true');
            document.documentElement.classList.remove('story-viewer-locked');
            mediaEl.innerHTML = '';
        }

        function goToStory(nextStoryIndex) {
            if (nextStoryIndex < 0 || nextStoryIndex >= stories.length) {
                closeViewer();
                return;
            }
            openStory(nextStoryIndex);
        }

        function goToItem(nextIndex) {
            const story = stories[storyIndex];
            if (nextIndex < 0) {
                goToStory(storyIndex - 1);
                return;
            }
            if (nextIndex >= story.items.length) {
                goToStory(storyIndex + 1);
                return;
            }
            itemIndex = nextIndex;
            renderItem();
        }

        document.querySelectorAll('.story-bubble').forEach((btn) => {
            btn.addEventListener('click', () => {
                openStory(parseInt(btn.getAttribute('data-story-index'), 10));
            });
        });

        // Solo la X cierra el visor -- el fondo (backdrop) ya no tiene
        // data-story-close, así que este selector solo encuentra el botón.
        viewer.querySelectorAll('[data-story-close]').forEach((el) => {
            el.addEventListener('click', closeViewer);
        });
        prevBtn.addEventListener('click', () => goToItem(itemIndex - 1));
        nextBtn.addEventListener('click', () => goToItem(itemIndex + 1));

        playPauseBtn.addEventListener('click', togglePlayback);
        mediaEl.addEventListener('click', togglePlayback);

        document.addEventListener('keydown', (e) => {
            if (!viewer.classList.contains('is-open')) return;
            if (e.key === 'Escape') closeViewer();
            if (e.key === 'ArrowRight') goToItem(itemIndex + 1);
            if (e.key === 'ArrowLeft') goToItem(itemIndex - 1);
        });

        // Swipe táctil simple (izquierda = siguiente, derecha = anterior).
        let touchStartX = null;
        viewer.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].clientX;
        }, { passive: true });
        viewer.addEventListener('touchend', (e) => {
            if (touchStartX === null) return;
            const deltaX = e.changedTouches[0].clientX - touchStartX;
            if (Math.abs(deltaX) > 50) {
                deltaX > 0 ? goToItem(itemIndex - 1) : goToItem(itemIndex + 1);
            }
            touchStartX = null;
        }, { passive: true });
    })();

    // --- 7. BOTTOM NAV: FIJA DE VERDAD ANTE EL COLAPSO DE LA TOOLBAR MOBILE ---
    // "position:fixed;bottom:X" (ver .mobile-bottom-nav en style.css) se calcula
    // contra el LAYOUT viewport, no contra lo que el usuario ve en pantalla en
    // ese instante -- en mobile (Safari/Chrome), la barra de direcciones/toolbar
    // se colapsa al bajar el scroll y reaparece al subir, cambiando el alto del
    // layout viewport en tiempo real. Sin compensar eso, la píldora "salta" de
    // posición justo en ese momento. La Visual Viewport API expone el alto REAL
    // visible en cada instante; la diferencia contra el layout viewport es
    // cuánto hay que compensar para que la píldora quede siempre pegada al
    // mismo punto visual, sin importar el estado de la barra del navegador.
    (function pinBottomNavToVisualViewport() {
        const nav = document.querySelector('.mobile-bottom-nav');
        if (!nav || !window.visualViewport) return;

        let ticking = false;
        function update() {
            ticking = false;
            const vv = window.visualViewport;
            // Cuánto "se comió" la toolbar del alto total del layout viewport --
            // 0 cuando está colapsada/no hay nada que compensar. Math.max(0, ...)
            // por si algún navegador reporta un resto negativo por redondeo.
            const offset = Math.max(0, window.innerHeight - (vv.height + vv.offsetTop));
            nav.style.setProperty('--bottom-nav-vv-offset', offset + 'px');
        }
        function requestUpdate() {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }

        window.visualViewport.addEventListener('resize', requestUpdate);
        window.visualViewport.addEventListener('scroll', requestUpdate);
        update();
    })();

    // --- 8. BOTTOM NAV: DIRECCIÓN DEL SLIDE (VIEW TRANSITIONS API, CROSS-DOCUMENT) ---
    // El slide en sí (duration/easing/keyframes) vive en CSS (ver
    // "@view-transition" + ":active-view-transition-type()" en style.css) --
    // acá solo se decide la DIRECCIÓN: comparando en qué tab del bottom nav
    // está la página que se está por abandonar contra la URL de destino, y
    // agregando un "view transition type" que esas reglas CSS usan para
    // elegir la animación (izquierda->derecha o al revés). "pageswap" es el
    // evento del documento VIEJO justo antes de navegar (parte de la misma
    // Cross-Document View Transitions API) -- si no existe, el navegador no
    // soporta esto todavía y no hacemos nada (degradación silenciosa, sin
    // romper la navegación normal).
    if ('onpageswap' in window) {
        // Mismo orden que los 4 ítems de bottom-nav.blade.php. Trabaja sobre el
        // pathname SIN el prefijo de locale (/es, /en) -- las rutas reales viven
        // bajo ese prefijo (ver routes/web.php) pero acá no importa cuál sea.
        const bottomNavTabIndex = function (pathname) {
            const path = pathname.replace(/^\/[a-z]{2}(?=\/|$)/, '');
            if (path === '' || path === '/') return 0; // Inicio
            // Tienda incluye el detalle de producto (/producto/...) -- se navega
            // ahí DESDE la tienda, mismo criterio que el estado activo del
            // bottom nav en bottom-nav.blade.php (routeIs('tienda*') || routeIs('product.show')).
            if (path.indexOf('/tienda') === 0 || path.indexOf('/producto/') === 0) return 1; // Tienda
            if (path.indexOf('/mis-pedidos') === 0) return 2; // Pedidos
            if (path.indexOf('/perfil') === 0) return 3; // Perfil
            return -1; // no es una pantalla del bottom nav -- sin dirección que animar
        };

        window.addEventListener('pageswap', function (event) {
            try {
                if (!event.viewTransition) return;
                const toURL = event.activation && event.activation.entry ? event.activation.entry.url : null;
                if (!toURL) return;

                const fromIndex = bottomNavTabIndex(location.pathname);
                const toIndex = bottomNavTabIndex(new URL(toURL, location.href).pathname);
                // -1 en cualquiera de los dos: no ambas puntas son tabs del bottom
                // nav (ej. vas al checkout, o a un producto llegando de una card
                // del home). Índices iguales: mismo tab (ej. recargar /tienda) --
                // en ninguno de los dos casos hay una "dirección" real que animar,
                // se deja el cross-fade por defecto del navegador.
                if (fromIndex === -1 || toIndex === -1 || fromIndex === toIndex) return;

                event.viewTransition.types.add(toIndex > fromIndex ? 'bottom-nav-slide-left' : 'bottom-nav-slide-right');
            } catch (e) {
                // Cualquier API de las usadas acá (activation/types/etc.) puede no
                // estar implementada todavía según el navegador -- nunca debe
                // romper la navegación real por esto.
            }
        });
    }
});

// --- FUNCIONES GLOBALES (FUERA DEL DOM PARA SER ACCESIBLES DESDE ONCLICK) ---

function changeMainImage(thumbnail, targetId = 'mainProductImage') {
    const mainImage = document.getElementById(targetId);
    if (!mainImage) return;
    mainImage.style.opacity = '0';
    setTimeout(() => {
        mainImage.src = thumbnail.src;
        mainImage.style.opacity = '1';
    }, 150);
    // Acota el "active" a las miniaturas del mismo bloque -- el modal de vista
    // rápida (variant-picker.blade.php) y el detalle de producto completo
    // pueden estar montados a la vez (el modal vive en el layout), así que un
    // document.querySelectorAll('.thumb-img') sin acotar tocaría miniaturas
    // de ambos componentes a la vez.
    const container = thumbnail.closest('.product-thumbnails, .variant-picker-thumbs') || document;
    container.querySelectorAll('.thumb-img').forEach(img => img.classList.remove('active'));
    thumbnail.classList.add('active');
}

// --- LÓGICA DEL QUIZ ---
let currentStep = 1;
function goToStep(step) {
    const content = document.getElementById('quiz-content');
    const progressBar = document.getElementById('quiz-progress');
    const backBtn = document.getElementById('btn-back');
    if (!content || !progressBar) return;

    currentStep = step;
    progressBar.style.width = (step / 3) * 100 + '%';
    if (backBtn) step > 1 ? backBtn.classList.remove('d-none') : backBtn.classList.add('d-none');

    content.classList.remove('fade-in');
    void content.offsetWidth;
    content.classList.add('fade-in');

    if (step === 1) {
        content.innerHTML = `<span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.8rem;">Pregunta 1 de 3</span><h2 class="fw-semibold mt-2 mb-4">¿Cómo prefieres la intensidad de tu café?</h2><div class="row g-3"><div class="col-6"><div class="option-card p-4 border rounded-4" onclick="goToStep(2)"><span class="material-symbols-rounded mb-2" style="font-size: 3rem; color: var(--color-primary);">light_mode</span><span class="fw-semibold d-block">Suave y Frutal</span></div></div><div class="col-6"><div class="option-card p-4 border rounded-4" onclick="goToStep(2)"><span class="material-symbols-rounded mb-2" style="font-size: 3rem; color: var(--color-primary);">dark_mode</span><span class="fw-semibold d-block">Fuerte y Robusto</span></div></div></div>`;
    } else if (step === 2) {
        content.innerHTML = `<span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.8rem;">Pregunta 2 de 3</span><h2 class="fw-semibold mt-2 mb-4">¿Cuál es tu método favorito?</h2><div class="row g-3"><div class="col-6 col-md-4"><div class="option-card p-3 border rounded-4" onclick="goToStep(3)"><strong>Goteo / V60</strong></div></div><div class="col-6 col-md-4"><div class="option-card p-3 border rounded-4" onclick="goToStep(3)"><strong>Prensa Francesa</strong></div></div><div class="col-6 col-md-4"><div class="option-card p-3 border rounded-4" onclick="goToStep(3)"><strong>Bebida Lista</strong></div></div></div>`;
    } else if (step === 3) {
        content.innerHTML = `<span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.8rem;">Último paso</span><h2 class="fw-semibold mt-2 mb-4">¿En qué momento lo disfrutarás?</h2><div class="row g-3"><div class="col-6"><div class="option-card p-3 border rounded-4" onclick="showResult()"><strong>Energía Mañanera</strong></div></div><div class="col-6"><div class="option-card p-3 border rounded-4" onclick="showResult()"><strong>Momento Relax</strong></div></div></div>`;
    }
}

function showResult() {
    const content = document.getElementById('quiz-content');
    document.getElementById('quiz-progress').style.width = '100%';
    content.innerHTML = `<div class="text-center fade-in"><span class="material-symbols-rounded" style="font-size: 4rem; color: #28a745;">celebration</span><h2 class="fw-bold mt-3">¡Encontramos tu Match!</h2><div class="card border-0 bg-light p-3 mx-auto mt-3" style="max-width: 300px;"><img src="https://via.placeholder.com/200" class="img-fluid mb-2 rounded"><h5 class="fw-semibold">Café Herrera Finca Especial</h5><button class="btn btn-dark w-100 mt-2">Añadir al Carrito</button></div><button class="btn btn-link mt-3 text-muted" onclick="goToStep(1)">Reiniciar Quiz</button></div>`;
}