// --- VARIABLES DE CONFIGURACIÓN ---
const shippingPrices = {
    "Miraflores": 10.00,
    "San Isidro": 10.00,
    "Surco": 12.00,
    "La Molina": 15.00,
    "Los Olivos": 18.00,
    "San Miguel": 12.00,
    "Otros (Provincia)": 25.00
};

const pickupLocations = ["Sede Miraflores", "Sede Surco", "Sede San Miguel", "Sede Los Olivos", "Sede Chanchamayo"];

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

    // --- 1. LÓGICA DEL BUSCADOR ---
    const searchInput = document.getElementById('navbarSearchInput');
    const clearBtn = document.getElementById('navbarClearBtn');

    if (searchInput && clearBtn) {
        searchInput.addEventListener('input', function () {
            clearBtn.classList.toggle('d-none', this.value.length === 0);
        });

        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            clearBtn.classList.add('d-none');
            searchInput.focus();
        });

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
    const homeSkeleton = document.getElementById('home-skeleton');
    if (homeSkeleton) {
        window.addEventListener('load', function () {
            homeSkeleton.classList.add('home-skeleton--hidden');
            document.documentElement.classList.remove('skeleton-loading');
        });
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
                slideBy: 1,
                autoplay: true,
                autoplayTimeout: 4000,
                autoplayButtonOutput: false,
                controls: true,
                controlsContainer: controlsContainer,
                nav: false,
                mouseDrag: true,
                gutter: 15,
                responsive: { 576: { items: 2 }, 768: { items: 3 }, 992: { items: 4 }, 1200: { items: 5 } }
            });
        }
    });

    // --- 3. FECHA DINÁMICA DE SUSCRIPCIÓN ---
    const fechaDinamicaEl = document.getElementById('fecha-entrega-dinamica');
    if (fechaDinamicaEl) {
        let fechaActual = new Date();
        fechaActual.setMonth(fechaActual.getMonth() + 1);
        fechaDinamicaEl.textContent = fechaActual.toLocaleDateString('es-ES', { day: 'numeric', month: 'long' });
    }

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

    // --- LÓGICA DEL MODAL DE ENTREGAS ---
    const deliveryModal = document.getElementById('deliveryModal');
    if (deliveryModal) {
        deliveryModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const type = button.getAttribute('data-type');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalBody');

            if (type === 'shipping') {
                modalTitle.innerText = '¿A dónde lo enviamos?';
                let districtsHTML = '';
                for (const [distrito, precio] of Object.entries(shippingPrices)) {
                    districtsHTML += `
                        <div class="province-item pointer" onclick="selectShipping('${distrito}', ${precio})">
                            <span>${distrito}</span>
                            <strong class="text-main">S/ ${precio.toFixed(2)}</strong>
                        </div>`;
                }

                modalBody.innerHTML = `
                    <div class="mb-3">
                        <input type="text" class="form-control rounded-pill border-light bg-light px-4" placeholder="Busca tu distrito..." id="districtSearch">
                    </div>
                    <div class="province-list" id="districtList">${districtsHTML}</div>`;
                
                // Búsqueda en tiempo real
                document.getElementById('districtSearch').addEventListener('input', function(e) {
                    const term = e.target.value.toLowerCase();
                    document.querySelectorAll('.province-item').forEach(item => {
                        item.style.display = item.innerText.toLowerCase().includes(term) ? 'flex' : 'none';
                    });
                });
            } else {
                modalTitle.innerText = 'Selecciona una sede';
                modalBody.innerHTML = `<div class="province-list">` + 
                    pickupLocations.map(loc => `
                    <div class="province-item pointer" onclick="selectPickup('${loc}')">
                        <span>${loc}</span>
                        <span class="badge bg-success-light">Gratis</span>
                    </div>`).join('') + `</div>`;
            }
        });
    }
});

// --- FUNCIONES GLOBALES (FUERA DEL DOM PARA SER ACCESIBLES DESDE ONCLICK) ---

function selectShipping(distrito, precio) {
    const resultEl = document.getElementById('shipping-result');
    if (resultEl) {
        resultEl.innerHTML = `Envío a <strong>${distrito}</strong>: <span class="text-success fw-semibold">S/ ${precio.toFixed(2)}</span>`;
    }
    cerrarModal();
}

function selectPickup(sede) {
    const resultEl = document.getElementById('pickup-result');
    if (resultEl) {
        resultEl.innerHTML = `Retiro en: <strong>${sede}</strong> <span class="text-success fw-semibold">(Gratis)</span>`;
    }
    cerrarModal();
}

function cerrarModal() {
    const modalEl = document.getElementById('deliveryModal');
    const modalInstance = bootstrap.Modal.getInstance(modalEl);
    if (modalInstance) modalInstance.hide();
}

function changeMainImage(thumbnail) {
    const mainImage = document.getElementById('mainProductImage');
    if (!mainImage) return;
    mainImage.style.opacity = '0';
    setTimeout(() => {
        mainImage.src = thumbnail.src;
        mainImage.style.opacity = '1';
    }, 150);
    document.querySelectorAll('.thumb-img').forEach(img => img.classList.remove('active'));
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
        content.innerHTML = `<span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.8rem;">Pregunta 1 de 3</span><h2 class="fw-semibold mt-2 mb-4">¿Cómo prefieres la intensidad de tu café?</h2><div class="row g-3"><div class="col-6"><div class="option-card p-4 border rounded-4" onclick="goToStep(2)"><span class="material-symbols-outlined mb-2" style="font-size: 3rem; color: var(--color-primary);">light_mode</span><span class="fw-semibold d-block">Suave y Frutal</span></div></div><div class="col-6"><div class="option-card p-4 border rounded-4" onclick="goToStep(2)"><span class="material-symbols-outlined mb-2" style="font-size: 3rem; color: var(--color-primary);">dark_mode</span><span class="fw-semibold d-block">Fuerte y Robusto</span></div></div></div>`;
    } else if (step === 2) {
        content.innerHTML = `<span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.8rem;">Pregunta 2 de 3</span><h2 class="fw-semibold mt-2 mb-4">¿Cuál es tu método favorito?</h2><div class="row g-3"><div class="col-6 col-md-4"><div class="option-card p-3 border rounded-4" onclick="goToStep(3)"><strong>Goteo / V60</strong></div></div><div class="col-6 col-md-4"><div class="option-card p-3 border rounded-4" onclick="goToStep(3)"><strong>Prensa Francesa</strong></div></div><div class="col-6 col-md-4"><div class="option-card p-3 border rounded-4" onclick="goToStep(3)"><strong>Bebida Lista</strong></div></div></div>`;
    } else if (step === 3) {
        content.innerHTML = `<span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.8rem;">Último paso</span><h2 class="fw-semibold mt-2 mb-4">¿En qué momento lo disfrutarás?</h2><div class="row g-3"><div class="col-6"><div class="option-card p-3 border rounded-4" onclick="showResult()"><strong>Energía Mañanera</strong></div></div><div class="col-6"><div class="option-card p-3 border rounded-4" onclick="showResult()"><strong>Momento Relax</strong></div></div></div>`;
    }
}

function showResult() {
    const content = document.getElementById('quiz-content');
    document.getElementById('quiz-progress').style.width = '100%';
    content.innerHTML = `<div class="text-center fade-in"><span class="material-symbols-outlined" style="font-size: 4rem; color: #28a745;">celebration</span><h2 class="fw-bold mt-3">¡Encontramos tu Match!</h2><div class="card border-0 bg-light p-3 mx-auto mt-3" style="max-width: 300px;"><img src="https://via.placeholder.com/200" class="img-fluid mb-2 rounded"><h5 class="fw-semibold">Café Herrera Finca Especial</h5><button class="btn btn-dark w-100 mt-2">Añadir al Carrito</button></div><button class="btn btn-link mt-3 text-muted" onclick="goToStep(1)">Reiniciar Quiz</button></div>`;
}