@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 480px;">
    <div class="text-center mb-4">
        <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3" style="color: var(--color-primary);">person_add</span>
        <h1 class="fw-bold" style="color: #2b170f;">Crea tu cuenta</h1>
        <p class="text-muted">Necesitas una cuenta para finalizar tu compra.</p>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5" style="background-color: #fffdf9;">

        <button type="button" class="btn w-100 d-flex align-items-center justify-content-center gap-2 mb-4 py-2" style="background-color: #fff; border: 1px solid #dadce0; color: #2b170f;" onclick="window.openGooglePopup()">
            <i class="fab fa-google"></i> Continuar con Google
        </button>

        <div class="d-flex align-items-center mb-4">
            <hr class="flex-grow-1">
            <span class="px-3 text-muted small">o con tu correo</span>
            <hr class="flex-grow-1">
        </div>

        <form action="{{ route('register.store') }}" method="POST">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <input type="text" name="nombres" class="form-control" placeholder="Nombres" required value="{{ old('nombres') }}">
                    @error('nombres') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6">
                    <input type="text" name="apellidos" class="form-control" placeholder="Apellidos" required value="{{ old('apellidos') }}">
                    @error('apellidos') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Correo electrónico" required value="{{ old('email') }}">
                @error('email') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Contraseña" required>
                @error('password') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-4">
                <input type="password" name="password_confirmation" class="form-control" placeholder="Confirma tu contraseña" required>
            </div>
            <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold">Crear cuenta</button>
        </form>

        <p class="text-center text-muted small mt-4 mb-0">
            ¿Ya tienes cuenta? <a href="#" @click.prevent="window.dispatchEvent(new CustomEvent('open-login-modal'))">Inicia sesión</a>
        </p>
    </div>
</div>
@endsection
