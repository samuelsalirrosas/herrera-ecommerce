@extends('layouts.app')

@section('content')
<style>
    .hero-nosotros {
        background: linear-gradient(rgba(43, 23, 15, 0.7), rgba(43, 23, 15, 0.7)), url('{{ asset("images/nosotros/hero-finca.jpg") }}') center/cover;
        height: 50vh;
        min-height: 400px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .text-brown { color: #2b170f; }
    .text-gold { color: var(--color-primary); }
    .bg-brown { background-color: var(--color-bg-dark); }
    .story-img {
        border-radius: 20px;
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .story-img:hover { transform: translateY(-10px); }
</style>

<div class="hero-nosotros text-center text-white">
    <div class="container">
        <h1 class="display-3 fw-bold mb-3" style="color: var(--color-primary);">Nuestra Historia</h1>
        <p class="lead fs-4">De la tierra a tu taza, cultivando tradición en cada grano.</p>
    </div>
</div>

<div class="container py-5 my-5">
    <div class="row align-items-center mb-5 pb-5">
        <div class="col-lg-6 mb-4 mb-lg-0 pe-lg-5">
            <h6 class="text-gold fw-medium text-uppercase tracking-wide mb-2">Nuestros Inicios</h6>
            <h2 class="text-brown fw-bold mb-4">El Legado de Herrera Coffee & Cacao</h2>
            <p class="text-muted fs-5 lh-lg">
                Todo comenzó en las fértiles tierras de Chanchamayo. Somos una familia dedicada por generaciones a entender los secretos de la tierra. Nuestro compromiso siempre ha sido mantener la pureza de nuestros cultivos, respetando el medio ambiente y trabajando de la mano con las comunidades locales.
            </p>
        </div>
        <div class="col-lg-6">
            <img src="{{ asset('images/nosotros/historia-1.jpg') }}" alt="Nuestros inicios" class="img-fluid story-img">
        </div>
    </div>

    <div class="row align-items-center flex-column-reverse flex-lg-row">
        <div class="col-lg-6 mt-4 mt-lg-0">
            <img src="{{ asset('images/nosotros/historia-2.jpg') }}" alt="Proceso artesanal" class="img-fluid story-img">
        </div>
        <div class="col-lg-6 ps-lg-5">
            <h6 class="text-gold fw-medium text-uppercase tracking-wide mb-2">El Proceso</h6>
            <h2 class="text-brown fw-bold mb-4">Cosecha Artesanal, Sabor Inigualable</h2>
            <p class="text-muted fs-5 lh-lg">
                No somos una industria masiva. Seleccionamos cada grano de café y cada mazorca de cacao a mano. Creemos en el comercio justo y en la agricultura sostenible. Cuando pruebas nuestros productos, estás probando el esfuerzo, la pasión y el sol de la selva central del Perú.
            </p>
        </div>
    </div>
</div>

<div class="bg-brown py-5 text-center text-white">
    <div class="container py-4">
        <h3 class="fw-semibold mb-3">¿Listo para probar la diferencia?</h3>
        <p class="mb-4">Descubre nuestra selección premium de café, cacao y miel artesanal.</p>
        <a href="{{ route('tienda') }}" class="btn btn-lg fw-semibold px-5 py-3" style="background-color: var(--color-primary); color: var(--color-text-on-accent); border-radius: 10px;">Ver Productos</a>
    </div>
</div>
@endsection