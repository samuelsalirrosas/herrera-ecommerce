@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 800px;">
    <div class="text-center mb-5">
        <h1 class="fw-bold" style="color: #2b170f;">Preguntas Frecuentes</h1>
        <p class="text-muted">Resolvemos tus dudas más comunes al instante.</p>
    </div>

    <div class="accordion shadow-sm rounded-3" id="faqAccordion">
        
        <div class="accordion-item border-0 border-bottom">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed fw-semibold text-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                    ¿Cuál es el tiempo de vida útil de sus productos?
                </button>
            </h2>
            <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-muted">
                    Nuestro café y cacao tienen una fecha de consumo preferente de 12 meses si se conservan en su empaque original bien cerrado, en un lugar fresco y sin luz directa. Nuestra miel pura de abeja no tiene fecha de caducidad, ya que es un conservante natural (si se cristaliza, solo debes ponerla a baño maría).
                </div>
            </div>
        </div>

        <div class="accordion-item border-0 border-bottom">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed fw-semibold text-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                    ¿Es café de especialidad? ¿Qué puntaje tiene?
                </button>
            </h2>
            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-muted">
                    Sí, cultivamos café de estricta altura (SHG) en Chanchamayo. Manejamos perfiles de taza que promedian los 84-86 puntos en la escala SCA, destacando notas a chocolate, caramelo y una acidez cítrica muy balanceada.
                </div>
            </div>
        </div>

        <div class="accordion-item border-0">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed fw-semibold text-dark bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                    ¿Venden al por mayor para cafeterías o negocios?
                </button>
            </h2>
            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                <div class="accordion-body text-muted">
                    ¡Por supuesto! Contamos con precios especiales para emprendedores, cafeterías y restaurantes a partir de 5 kilos. Contáctanos directamente a nuestro WhatsApp o correo corporativo para enviarte nuestro tarifario mayorista.
                </div>
            </div>
        </div>

    </div>
</div>
@endsection