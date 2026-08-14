@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 800px;">
    <div class="text-center mb-4">
        <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3" style="color: var(--color-primary);">menu_book</span>
        <h1 class="fw-bold" style="color: #2b170f;">Libro de Reclamaciones Virtual</h1>
        <p class="text-muted">Conforme a lo establecido en el Código de Protección y Defensa del Consumidor, esta institución cuenta con un Libro de Reclamaciones a tu disposición.</p>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5" style="background-color: #fffdf9;">

        @if(session('success'))
        <div class="alert alert-success text-center mb-4">
            <span class="material-symbols-rounded material-symbols-filled me-2">check_circle</span> {{ session('success') }}
        </div>
        @endif

        <form action="{{ route('reclamaciones.store') }}" method="POST">
            @csrf <h5 class="fw-semibold text-uppercase mb-3" style="color: #2b170f; font-size: 0.9rem;">1. Identificación del Consumidor</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <input type="text" name="nombres" class="form-control" placeholder="Nombres y Apellidos" required value="{{ old('nombres') }}">
                </div>
                <div class="col-md-6">
                    <input type="text" name="dni" class="form-control" placeholder="DNI / CE" required value="{{ old('dni') }}">
                </div>
                <div class="col-md-6">
                    <input type="email" name="email" class="form-control" placeholder="Correo Electrónico" required value="{{ old('email') }}">
                </div>
                <div class="col-md-6">
                    <input type="text" name="celular" class="form-control" placeholder="Celular" required value="{{ old('celular') }}">
                </div>
            </div>

            <h5 class="fw-semibold text-uppercase mb-3" style="color: #2b170f; font-size: 0.9rem;">2. Detalle del Reclamo o Queja</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-12">
                    <select name="tipo" class="form-select" required>
                        <option value="">Seleccione el tipo...</option>
                        <option value="reclamo" {{ old('tipo') == 'reclamo' ? 'selected' : '' }}>Reclamo (Disconformidad relacionada a los productos)</option>
                        <option value="queja" {{ old('tipo') == 'queja' ? 'selected' : '' }}>Queja (Disconformidad no relacionada a los productos)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="small text-muted mb-1">Número de Pedido (Opcional)</label>
                    <input type="text" name="numero_pedido" class="form-control" placeholder="Ej. H1-876" value="{{ old('numero_pedido') }}">
                </div>
                <div class="col-md-4">
                    <label class="small text-muted mb-1">Fecha del Pedido (Opcional)</label>
                    <input type="date" name="fecha_pedido" class="form-control" value="{{ old('fecha_pedido') }}">
                </div>
                <div class="col-md-4">
                    <label class="small text-muted mb-1">Monto Reclamado (S/) (Opcional)</label>
                    <input type="number" step="0.01" name="monto_reclamo" class="form-control" placeholder="Ej: 45.50" value="{{ old('monto_reclamo') }}">
                </div>
                <div class="col-md-12 mt-3">
                    <textarea name="detalle" class="form-control" rows="5" placeholder="Detalle su reclamo o queja aquí..." required>{{ old('detalle') }}</textarea>
                </div>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn btn-secondary px-5 py-2 fw-semibold">Enviar Documento</button>
            </div>
        </form>
    </div>
</div>
@endsection