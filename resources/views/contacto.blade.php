@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

<style>
    .text-brown {
        color: #2b170f;
    }

    .bg-brown {
        background-color: var(--color-bg-dark);
    }

    .text-gold {
        color: var(--color-primary);
    }

    .contact-card {
        border: none;
        border-radius: 15px;
        background-color: #fffdf9;
        transition: all 0.3s;
    }

    .contact-card:hover {
        box-shadow: 0 10px 20px rgba(var(--color-primary-rgb), 0.15);
        transform: translateY(-5px);
    }

    .icon-wrapper {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background-color: rgba(var(--color-primary-rgb), 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--color-primary);
        font-size: 24px;
        margin-bottom: 1rem;
    }

    /* --- Estilos del Mapa Gratuito --- */
    #miMapa {
        height: 550px;
        width: 100%;
        border-radius: 20px;
        /* z-index: 1 evita que el mapa se ponga por encima de tu menú de navegación */
        z-index: 1;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    /* Personalizando el globo de información (Popup) de Leaflet */
    .leaflet-popup-content-wrapper {
        padding: 0;
        overflow: hidden;
        border-radius: 15px;
    }

    .leaflet-popup-content {
        margin: 0;
        width: 260px !important;
    }

    .map-popup-header {
        background-color: var(--color-bg-dark);
        color: white;
        padding: 12px 15px;
        text-align: center;
    }

    .leaflet-container a.leaflet-popup-close-button {
        color: white;
        padding: 10px 10px 0 0;
    }
</style>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="fw-bold text-brown display-5">Ponte en Contacto</h1>
        <p class="text-muted">Estamos aquí para resolver tus dudas y acercarte lo mejor de nuestra finca.</p>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="contact-card card h-100 p-4 text-center">
                <div class="d-flex justify-content-center">
                    <div class="icon-wrapper"><i class="fab fa-whatsapp"></i></div>
                </div>
                <h5 class="fw-semibold text-brown">WhatsApp Ventas</h5>
                <p class="text-muted mb-3">Atención rápida para pedidos y consultas.</p>
                <a href="https://wa.me/51993648437" target="_blank" class="fw-semibold text-gold text-decoration-none">+51 993 648 437</a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="contact-card card h-100 p-4 text-center">
                <div class="d-flex justify-content-center">
                    <div class="icon-wrapper"><i class="fas fa-envelope"></i></div>
                </div>
                <h5 class="fw-semibold text-brown">Correo Electrónico</h5>
                <p class="text-muted mb-3">Escríbenos para ventas corporativas.</p>
                <a href="mailto:ventas@herreracoffee.com" class="fw-semibold text-gold text-decoration-none">ventas@herreracoffee.com</a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="contact-card card h-100 p-4 text-center">
                <div class="d-flex justify-content-center">
                    <div class="icon-wrapper"><i class="fas fa-map-marker-alt"></i></div>
                </div>
                <h5 class="fw-semibold text-brown">Sede Principal</h5>
                <p class="text-muted mb-0">La Merced, Chanchamayo</p>
                <p class="text-muted">Junín - Perú</p>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-semibold text-brown mb-3">Nuestra Finca y Puntos de Entrega</h3>
            <p class="text-muted mb-4">Navega por el mapa. Conoce nuestra finca en la selva central o encuentra el punto de recojo más cercano a ti en Lima.</p>

            <div id="miMapa"></div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Inicializar el mapa centrado en Perú (entre Lima y Junín)
        var map = L.map('miMapa').setView([-11.5, -76.0], 7);

        // 2. Cargar los "Tiles" (las imágenes del mapa) desde OpenStreetMap
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        // 3. Crear iconos personalizados
        // Icono para puntos de entrega (Círculo marrón sencillo)
        var iconPunto = L.divIcon({
            className: 'custom-icon',
            html: "<div style='background-color:#2b170f; width:16px; height:16px; border-radius:50%; border:2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.5);'></div>",
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        });

        // Icono destacado para la Finca (Círculo dorado más grande con una estrella)
        var iconFinca = L.divIcon({
            className: 'custom-icon',
            html: "<div style='background-color:var(--color-primary); width:30px; height:30px; border-radius:50%; border:3px solid #2b170f; box-shadow: 0 0 10px rgba(0,0,0,0.5); display:flex; align-items:center; justify-content:center; animation: pulse 2s infinite;'><i class='fas fa-star' style='color:var(--color-text-on-accent); font-size:12px;'></i></div>",
            iconSize: [30, 30],
            iconAnchor: [15, 15]
        });

        // 4. Agregar Puntos de Entrega
        // 4. Agregar Puntos de Entrega
        var puntosEntrega = [{
                lat: -11.0543,
                lng: -75.3276,
                title: "Punto de Venta - Chanchamayo",
                desc: "Av. Circunvalación 315<br><small>Atención presencial y recojo</small>"
            },
            {
                lat: -11.9814,
                lng: -77.0062,
                title: "Punto de Venta - Lima (SJL)",
                desc: "Jr. Anemonas 541, San Juan de Lurigancho<br><small>Atención presencial y recojo</small>"
            },
            {
                lat: -13.4125,
                lng: -76.1311,
                title: "Punto de Venta - Chincha",
                desc: "Mercado Pueblo Nuevo Psto. 33, Pueblo Nuevo<br><small>Atención presencial y recojo</small>"
            },
            {
                lat: -9.9372,
                lng: -76.2325,
                title: "Punto de Venta - Huánuco",
                desc: "Jr. Brasil Mz. P Lt. 5, Amarilis<br><small>Atención presencial y recojo</small>"
            },
            {
                lat: -9.2977,
                lng: -75.9966,
                title: "Punto de Venta - Tingo María",
                desc: "Av. Amazonas 916 / Jesús Alberto Páez Mz. D.1 Lt. 3<br><small>Atención presencial y recojo</small>"
            }
        ];

        puntosEntrega.forEach(function(punto) {
            var htmlSimple = "<div style='padding: 15px;'><h6 class='fw-semibold' style='color: #2b170f; margin-bottom: 5px;'>" + punto.title + "</h6><p class='mb-0 small text-muted'>" + punto.desc + "</p></div>";
            L.marker([punto.lat, punto.lng], {
                icon: iconPunto
            }).addTo(map).bindPopup(htmlSimple);
        });

        // 5. Agregar la Finca con el Slider de imágenes
        var htmlFinca = `
            <div class="map-popup-header">
                <h6 class="mb-0 fw-semibold">Fundo Herrera</h6>
            </div>
            <div id="farmCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <img src="{{ asset('images/contacto/finca-cafe.png') }}" class="d-block w-100" style="height:150px; object-fit:cover;" alt="Cosechando Café">
                    </div>
                    <div class="carousel-item">
                        <img src="{{ asset('images/contacto/finca-miel.png') }}" class="d-block w-100" style="height:150px; object-fit:cover;" alt="Extrayendo Miel">
                    </div>
                    <div class="carousel-item">
                        <img src="{{ asset('images/contacto/finca-cacao.png') }}" class="d-block w-100" style="height:150px; object-fit:cover;" alt="Haciendo Chocolate">
                    </div>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#farmCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#farmCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </button>
            </div>
            <div class="p-2 text-center text-muted" style="font-size: 0.8rem;">
                <i class="fas fa-map-marker-alt text-gold" style="color:var(--color-primary);"></i> Coordenadas: -11.0530, -75.3283
            </div>
        `;

        // Colocar el marcador de la Finca en el mapa
        L.marker([-10.841833,-75.1524401], {
            icon: iconFinca
        }).addTo(map).bindPopup(htmlFinca);
    });
</script>
@endsection