@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 480px;">
    <div class="text-center mb-4">
        <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3" style="color: var(--color-primary);">mark_email_read</span>
        <h1 class="fw-bold" style="color: #2b170f;">Verifica tu correo</h1>
        <p class="text-muted">Te enviamos un enlace de verificación a tu correo. Ábrelo para activar tu cuenta.</p>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5 text-center" style="background-color: #fffdf9;">

        @if(session('status') === 'verification-link-sent')
        <div class="alert alert-success mb-4">
            <span class="material-symbols-rounded material-symbols-filled me-2">check_circle</span> Te enviamos un nuevo enlace de verificación a tu correo.
        </div>
        @endif

        <p class="text-muted small mb-4">¿No te llegó el correo? Revisa tu carpeta de spam o pídenos que te lo enviemos de nuevo.</p>

        <form action="{{ route('verification.send') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold">Reenviar enlace de verificación</button>
        </form>

        <form action="{{ route('logout') }}" method="POST" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-link text-muted small">Cerrar sesión</button>
        </form>
    </div>
</div>
@endsection
