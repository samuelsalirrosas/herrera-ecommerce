@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 480px;">
    <div class="text-center mb-4">
        <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3" style="color: var(--color-primary);">key</span>
        <h1 class="fw-bold" style="color: #2b170f;">Recupera tu contraseña</h1>
        <p class="text-muted">Ingresa tu correo y te enviaremos un enlace para restablecerla.</p>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5" style="background-color: #fffdf9;">

        @if(session('status'))
        <div class="alert alert-success text-center mb-4">
            <span class="material-symbols-rounded material-symbols-filled me-2">check_circle</span> {{ session('status') }}
        </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf
            <div class="mb-4">
                <input type="email" name="email" class="form-control" placeholder="Correo electrónico" required value="{{ old('email') }}">
                @error('email') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold">Enviar enlace</button>
        </form>

        <p class="text-center text-muted small mt-4 mb-0">
            <a href="#" @click.prevent="window.dispatchEvent(new CustomEvent('open-login-modal'))">Volver a iniciar sesión</a>
        </p>
    </div>
</div>
@endsection
