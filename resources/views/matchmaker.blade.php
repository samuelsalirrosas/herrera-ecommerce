@extends('layouts.app')

@section('content')
<div class="matchmaker-page d-flex align-items-center py-5" style="background-color: #fdfaf4; min-height: 90vh;">
    <div class="container">
        
        <div class="mb-4">
            <a href="{{ route('tienda') }}" class="text-decoration-none d-inline-flex align-items-center fw-semibold hover-gold" style="color: #2b170f; font-size: 0.95rem; transition: 0.3s;">
                <span class="material-symbols-outlined me-2" style="font-size: 1.2rem;">arrow_back</span>
                Volver a la tienda
            </a>
        </div>

        <div class="row justify-content-center">
            <div class="col-12 col-md-10 col-lg-7">

                <div class="card border-0 shadow p-4 p-md-5" style="border-radius: 20px; min-height: 500px; background: white;">

                    <div class="text-center mb-4">
                        <span class="material-symbols-outlined animate-heartbeat" style="color: var(--color-primary); font-size: 3rem;">favorite</span>
                        <h2 class="fw-bold mt-2 mb-1" style="color: #2b170f;">Tu Match Herrera</h2>
                        <p class="text-muted">Descubre el producto ideal para tu estilo de vida</p>
                    </div>

                    <div class="progress mb-5" style="height: 6px; background-color: #f5f0e6; border-radius: 10px;">
                        <div id="quiz-progress" class="progress-bar" style="width: 33%; background-color: var(--color-primary); border-radius: 10px; transition: 0.6s cubic-bezier(0.4, 0, 0.2, 1);"></div>
                    </div>

                    <div id="quiz-content">
                        <div class="quiz-step fade-in text-center">
                            <span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.75rem; letter-spacing: 2px;">Paso 1 de 3</span>
                            <h3 class="fw-semibold mt-2 mb-4" style="color: #2b170f;">¿Cómo prefieres la intensidad de tu café?</h3>

                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="quiz-option-card p-4 border rounded-4 h-100 d-flex flex-column align-items-center justify-content-center" onclick="goToStep(2)">
                                        <span class="material-symbols-outlined mb-2" style="font-size: 2.5rem; color: var(--color-primary);">light_mode</span>
                                        <span class="d-block fw-semibold" style="color: #2b170f;">Suave</span>
                                        <small class="text-muted">Notas frutales y ligeras</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="quiz-option-card p-4 border rounded-4 h-100 d-flex flex-column align-items-center justify-content-center" onclick="goToStep(2)">
                                        <span class="material-symbols-outlined mb-2" style="font-size: 2.5rem; color: #2b170f;">dark_mode</span>
                                        <span class="d-block fw-semibold" style="color: #2b170f;">Intenso</span>
                                        <small class="text-muted">Cuerpo denso y robusto</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 text-center" style="min-height: 40px;">
                        <button id="btn-back" class="btn btn-link text-decoration-none text-muted d-none fw-semibold" onclick="goToStep(currentStep - 1)">
                            <span class="material-symbols-outlined align-middle" style="font-size: 1.2rem;">chevron_left</span> Anterior
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Estilos de las tarjetas de opciones */
    .quiz-option-card {
        transition: all 0.3s ease;
        cursor: pointer;
        background: #fff;
        border: 2px solid #eee !important;
    }

    .quiz-option-card:hover {
        border-color: var(--color-primary) !important;
        background-color: #fffdf9;
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(var(--color-primary-rgb), 0.15);
    }

    /* Hover para enlaces */
    .hover-gold:hover {
        color: var(--color-primary) !important;
    }

    /* Botón Premium */
    .btn-premium-brown {
        background-color: #2b170f;
        color: white;
        border: 2px solid #2b170f;
        transition: all 0.3s ease;
    }
    .btn-premium-brown:hover {
        background-color: #1a0e09;
        color: var(--color-primary);
    }

    /* Animaciones */
    .fade-in {
        animation: fadeIn 0.5s ease-in-out forwards;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes heartbeat {
        0% { transform: scale(1); }
        14% { transform: scale(1.15); }
        28% { transform: scale(1); }
        42% { transform: scale(1.15); }
        70% { transform: scale(1); }
        100% { transform: scale(1); }
    }

    .animate-heartbeat {
        animation: heartbeat 2s infinite;
        display: inline-block;
    }
</style>

<script>
    let currentStep = 1;
    
    // 1. Aquí guardaremos las respuestas del cliente
    let respuestas = {
        intensidad: '',
        metodo: '',
        momento: ''
    };

    // 2. Base de datos simulada de tus productos para el Match
    const productosMatch = [
        {
            id: 'bebida_fria',
            nombre: "Cold Brew Herrera (Bebida Fría)",
            precio: "S/ 15.00",
            imagen: "{{ asset('images/producto-coldbrew.png') }}", // <-- Cambia por tu imagen
            descripcion: "Refrescante y perfecto para cualquier momento del día."
        },
        {
            id: 'cafe_suave',
            nombre: "Café Origen Chanchamayo",
            precio: "S/ 38.00",
            imagen: "{{ asset('images/producto-chanchamayo.png') }}", // <-- Cambia por tu imagen
            descripcion: "Notas frutales, ideal para filtrados y tardes de relax."
        },
        {
            id: 'cafe_intenso',
            nombre: "Café Herrera Reserva",
            precio: "S/ 42.00",
            imagen: "{{ asset('images/producto-match.png') }}", // <-- Cambia por tu imagen
            descripcion: "Cuerpo robusto y achocolatado, la mejor energía mañanera."
        }
    ];

    // 3. Función para guardar la respuesta y avanzar al siguiente paso
    function seleccionarOpcion(categoria, valor, siguientePaso) {
        respuestas[categoria] = valor; // Guardamos lo que eligió
        
        if (siguientePaso === 'resultado') {
            showResult();
        } else {
            goToStep(siguientePaso);
        }
    }

    function goToStep(step) {
        const content = document.getElementById('quiz-content');
        const progressBar = document.getElementById('quiz-progress');
        const backBtn = document.getElementById('btn-back');

        currentStep = step;
        progressBar.style.width = (step / 3) * 100 + '%';

        if (step > 1) backBtn.classList.remove('d-none');
        else backBtn.classList.add('d-none');

        // Spinner de carga
        content.innerHTML = '<div class="text-center py-5"><div class="spinner-border" style="color: var(--color-primary);" role="status"></div></div>';

        setTimeout(() => {
            if (step === 1) {
                content.innerHTML = `
                <div class="quiz-step fade-in text-center">
                    <span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.75rem; letter-spacing: 2px;">Paso 1 de 3</span>
                    <h3 class="fw-semibold mt-2 mb-4" style="color: #2b170f;">¿Cómo prefieres la intensidad de tu café?</h3>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="quiz-option-card p-4 border rounded-4 h-100 d-flex flex-column align-items-center justify-content-center" onclick="seleccionarOpcion('intensidad', 'suave', 2)">
                                <span class="material-symbols-outlined mb-2" style="font-size: 2.5rem; color: var(--color-primary);">light_mode</span>
                                <span class="d-block fw-semibold" style="color: #2b170f;">Suave</span>
                                <small class="text-muted">Notas frutales</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="quiz-option-card p-4 border rounded-4 h-100 d-flex flex-column align-items-center justify-content-center" onclick="seleccionarOpcion('intensidad', 'intenso', 2)">
                                <span class="material-symbols-outlined mb-2" style="font-size: 2.5rem; color: #2b170f;">dark_mode</span>
                                <span class="d-block fw-semibold" style="color: #2b170f;">Intenso</span>
                                <small class="text-muted">Cuerpo denso</small>
                            </div>
                        </div>
                    </div>
                </div>`;
            } else if (step === 2) {
                content.innerHTML = `
                <div class="quiz-step fade-in text-center">
                    <span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.75rem; letter-spacing: 2px;">Paso 2 de 3</span>
                    <h3 class="fw-semibold mt-2 mb-4" style="color: #2b170f;">¿Qué método sueles usar?</h3>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="quiz-option-card p-4 border rounded-4 h-100" onclick="seleccionarOpcion('metodo', 'filtro', 3)">
                                <span class="material-symbols-outlined mb-2" style="font-size: 2rem; color: var(--color-primary);">water_drop</span>
                                <span class="d-block fw-semibold" style="color: #2b170f;">Filtro / V60</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="quiz-option-card p-4 border rounded-4 h-100" onclick="seleccionarOpcion('metodo', 'prensa', 3)">
                                <span class="material-symbols-outlined mb-2" style="font-size: 2rem; color: var(--color-primary);">coffee_maker</span>
                                <span class="d-block fw-semibold" style="color: #2b170f;">Prensa</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="quiz-option-card p-3 border rounded-4" onclick="seleccionarOpcion('metodo', 'fria', 3)">
                                <span class="material-symbols-outlined align-middle me-2" style="font-size: 1.5rem; color: #2b170f;">local_cafe</span>
                                <span class="fw-semibold align-middle" style="color: #2b170f;">Bebida lista (Fría)</span>
                            </div>
                        </div>
                    </div>
                </div>`;
            } else if (step === 3) {
                content.innerHTML = `
                <div class="quiz-step fade-in text-center">
                    <span class="text-uppercase fw-medium" style="color: var(--color-primary); font-size: 0.75rem; letter-spacing: 2px;">Último Paso</span>
                    <h3 class="fw-semibold mt-2 mb-4" style="color: #2b170f;">¿Cuál es tu momento ideal?</h3>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="quiz-option-card p-4 border rounded-4 h-100" onclick="seleccionarOpcion('momento', 'manana', 'resultado')">
                                <span class="material-symbols-outlined mb-2" style="font-size: 2rem; color: var(--color-primary);">wb_twilight</span>
                                <span class="d-block fw-semibold" style="color: #2b170f;">Energía Mañanera</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="quiz-option-card p-4 border rounded-4 h-100" onclick="seleccionarOpcion('momento', 'tarde', 'resultado')">
                                <span class="material-symbols-outlined mb-2" style="font-size: 2rem; color: #2b170f;">weekend</span>
                                <span class="d-block fw-semibold" style="color: #2b170f;">Relax de Tarde</span>
                            </div>
                        </div>
                    </div>
                </div>`;
            }
        }, 400);
    }

    function showResult() {
        const content = document.getElementById('quiz-content');
        const backBtn = document.getElementById('btn-back');
        document.getElementById('quiz-progress').style.width = '100%';
        backBtn.classList.add('d-none');

        // 4. LÓGICA DEL MATCH (El cerebro del test)
        let productoRecomendado = null;

        if (respuestas.metodo === 'fria') {
            // Si le gusta frío, de frente le damos el Cold Brew
            productoRecomendado = productosMatch.find(p => p.id === 'bebida_fria');
        } else if (respuestas.intensidad === 'suave') {
            // Si le gusta suave, le damos el Chanchamayo
            productoRecomendado = productosMatch.find(p => p.id === 'cafe_suave');
        } else {
            // Por descarte (o si eligió intenso), le damos el Reserva
            productoRecomendado = productosMatch.find(p => p.id === 'cafe_intenso');
        }

        // 5. Imprimimos el resultado dinámico
        content.innerHTML = `
        <div class="text-center fade-in">
            <span class="material-symbols-outlined" style="font-size: 4rem; color: var(--color-primary);">check_circle</span>
            <h2 class="fw-bold mt-3" style="color: #2b170f;">¡Match Encontrado!</h2>
            <p class="text-muted mb-4">${productoRecomendado.descripcion}</p>
            
            <div class="card border border-light p-4 mx-auto shadow-sm" style="max-width: 320px; border-radius: 20px; background-color: #fffdf9;">
                <img src="${productoRecomendado.imagen}" alt="${productoRecomendado.nombre}" class="img-fluid mb-3 rounded" style="object-fit: cover; height: 200px; width: 100%; background: #eee;">
                
                <h5 class="fw-semibold mb-1" style="color: #2b170f;">${productoRecomendado.nombre}</h5>
                <p class="fw-bold mb-3" style="color: var(--color-primary); font-size: 1.2rem;">${productoRecomendado.precio}</p>
                
                <button class="btn btn-premium-brown w-100 py-2 fw-semibold" style="border-radius: 8px;">Agregar al Carrito</button>
            </div>
            
            <div class="mt-4">
                <button class="btn btn-link text-muted small fw-semibold text-decoration-none hover-gold" onclick="goToStep(1)">
                    <span class="material-symbols-outlined align-middle me-1" style="font-size: 1rem;">refresh</span> Repetir Test
                </button>
            </div>
        </div>`;
    }
</script>
@endsection