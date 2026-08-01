@extends('layouts.app')

@section('content')
<style>
    .recipe-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: none;
        border-radius: 15px;
        background-color: #fffdf9;
        overflow: hidden;
    }
    .recipe-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }
    .recipe-img {
        height: 250px;
        object-fit: cover;
    }
    .recipe-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background-color: var(--color-primary);
        color: var(--color-text-on-accent);
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.8rem;
    }
</style>

<div class="container py-5">
    <div class="text-center mb-5">
        <h6 class="fw-medium text-uppercase mb-2" style="color: var(--color-primary); letter-spacing: 2px;">Inspiración</h6>
        <h1 class="fw-bold display-5" style="color: #2b170f;">Recetas de la Finca</h1>
        <p class="text-muted">Despierta al barista y chef que llevas dentro usando nuestros productos.</p>
    </div>

    <div class="row g-4">
        
        <div class="col-md-4">
            <div class="card recipe-card position-relative">
                <span class="recipe-badge">10 Min</span>
                <img src="{{ asset('images/recetas/moka.jpg') }}" class="card-img-top recipe-img" alt="Moka Selvático" onerror="this.src='https://images.unsplash.com/photo-1572442388796-11668a67e53d?w=500&q=80'">
                <div class="card-body p-4">
                    <h5 class="fw-semibold" style="color: #2b170f;">Moka Selvático con Miel</h5>
                    <p class="text-muted small mb-3">Una mezcla reconfortante del mejor espresso de Chanchamayo, cacao orgánico y endulzado naturalmente.</p>
                    <h6 class="fw-semibold text-dark fs-6 mt-3">Ingredientes:</h6>
                    <ul class="text-muted small ps-3">
                        <li>1 shot de espresso (Café Herrera)</li>
                        <li>1 cucharada de nuestro Cacao Orgánico en polvo</li>
                        <li>1 cucharadita de Miel de Abeja Herrera</li>
                        <li>150ml de leche (o bebida vegetal) caliente</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card recipe-card position-relative">
                <span class="recipe-badge">20 Min</span>
                <img src="{{ asset('images/recetas/waffles.jpg') }}" class="card-img-top recipe-img" alt="Waffles Rústicos" onerror="this.src='https://images.unsplash.com/photo-1562376552-0d160a2f9fa4?w=500&q=80'">
                <div class="card-body p-4">
                    <h5 class="fw-semibold" style="color: #2b170f;">Waffles de Cacao & Miel</h5>
                    <p class="text-muted small mb-3">El desayuno perfecto de domingo. Crujientes por fuera y esponjosos por dentro, con un toque achocolatado.</p>
                    <h6 class="fw-semibold text-dark fs-6 mt-3">Ingredientes estrella:</h6>
                    <ul class="text-muted small ps-3">
                        <li>2 cdas. de Cacao Orgánico Herrera</li>
                        <li>Hilos generosos de Miel pura para decorar</li>
                        <li>Masa tradicional para waffles/panqueques</li>
                        <li>Frutos rojos para acompañar</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card recipe-card position-relative">
                <span class="recipe-badge">5 Min</span>
                <img src="{{ asset('images/recetas/frappe.jpg') }}" class="card-img-top recipe-img" alt="Frappé" onerror="this.src='https://images.unsplash.com/photo-1517701550927-30cfcb64d84f?w=500&q=80'">
                <div class="card-body p-4">
                    <h5 class="fw-semibold" style="color: #2b170f;">Cold Brew Endulzado</h5>
                    <p class="text-muted small mb-3">La bebida ideal para refrescar tus tardes de verano, usando nuestra técnica de extracción en frío.</p>
                    <h6 class="fw-semibold text-dark fs-6 mt-3">Ingredientes:</h6>
                    <ul class="text-muted small ps-3">
                        <li>100ml de Cold Brew (Café Herrera reposado 24h)</li>
                        <li>2 cdas. de Miel diluida en agua tibia</li>
                        <li>Hielo al gusto</li>
                        <li>Un chorrito de leche evaporada o almendras</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection