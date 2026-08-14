@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 480px;">
    <div class="text-center mb-4">
        <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3" style="color: var(--color-primary);">lock</span>
        <h1 class="fw-bold" style="color: #2b170f;">Restablece tu contraseña</h1>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5" style="background-color: #fffdf9;">

        <form action="{{ route('password.update') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Correo electrónico" required value="{{ old('email', $email) }}">
                @error('email') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Nueva contraseña" required>
                @error('password') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-4">
                <input type="password" name="password_confirmation" class="form-control" placeholder="Confirma tu nueva contraseña" required>
            </div>
            <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold">Restablecer contraseña</button>
        </form>
    </div>
</div>
@endsection
