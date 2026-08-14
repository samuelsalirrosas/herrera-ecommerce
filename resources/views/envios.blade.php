@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="fw-bold display-5" style="color: #2b170f;">Envíos y Devoluciones</h1>
        <p class="text-muted">Todo lo que necesitas saber sobre la entrega de tus productos.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm p-4" style="background-color: #fffdf9;">
                <div class="d-flex align-items-center mb-4">
                    <span class="material-symbols-rounded material-symbols-filled fs-2 me-3" style="color: var(--color-primary);">local_shipping</span>
                    <h4 class="fw-semibold mb-0" style="color: #2b170f;">Política de Envíos</h4>
                </div>
                <ul class="list-unstyled text-muted lh-lg">
                    <li class="mb-3"><strong><span class="material-symbols-rounded material-symbols-filled text-success me-2" style="font-size: inherit; vertical-align: text-bottom;">check</span>Lima Metropolitana:</strong> Las entregas se realizan entre 48 a 72 horas hábiles tras la confirmación del pago. Tarifa plana: S/ 10.00.</li>
                    <li class="mb-3"><strong><span class="material-symbols-rounded material-symbols-filled text-success me-2" style="font-size: inherit; vertical-align: text-bottom;">check</span>Provincias:</strong> Enviamos a nivel nacional vía Shalom, Olva Courier o Marvisur. Tiempo estimado de 3 a 5 días hábiles. Tarifa: S/ 15.00.</li>
                    <li><strong><span class="material-symbols-rounded material-symbols-filled text-success me-2" style="font-size: inherit; vertical-align: text-bottom;">check</span>Puntos de Recojo:</strong> Puedes recoger tu pedido sin costo adicional en nuestros puntos de San Borja o SJL, previa coordinación por WhatsApp.</li>
                </ul>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm p-4" style="background-color: #fffdf9;">
                <div class="d-flex align-items-center mb-4">
                    <span class="material-symbols-rounded material-symbols-filled fs-2 me-3" style="color: var(--color-primary);">undo</span>
                    <h4 class="fw-semibold mb-0" style="color: #2b170f;">Cambios y Devoluciones</h4>
                </div>
                <p class="text-muted lh-lg">
                    Por tratarse de productos alimenticios (café, cacao, miel), <strong>no aceptamos devoluciones por cambios de parecer</strong> para garantizar la inocuidad y calidad de nuestros productos.
                </p>
                <p class="text-muted lh-lg">
                    Sin embargo, si tu pedido llega dañado, abierto o el producto es incorrecto, contáctanos dentro de las <strong>primeras 24 horas</strong> de haberlo recibido a nuestro WhatsApp con fotografías del estado del empaque, y procederemos al cambio inmediato sin costo alguno.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection