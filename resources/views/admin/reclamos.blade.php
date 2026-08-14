@extends('layouts.app') @section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold" style="color: #2b170f;">Bandeja de Reclamos y Quejas</h2>
        <span class="badge bg-danger fs-6">{{ count($reclamos) }} Registros</span>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="text-white" style="background-color: #2b170f;">
                    <tr>
                        <th class="py-3 px-4">Código</th>
                        <th class="py-3">Fecha</th>
                        <th class="py-3">Cliente</th>
                        <th class="py-3">Tipo</th>
                        <th class="py-3">Monto (S/)</th>
                        <th class="py-3 px-4">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reclamos as $reclamo)
                    <tr>
                        <td class="px-4 fw-bold text-secondary">{{ $reclamo->codigo_reclamo }}</td>
                        <td>{{ $reclamo->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="fw-bold" style="color: #2b170f;">{{ $reclamo->nombres }}</div>
                            <div class="text-muted small"><span class="material-symbols-rounded material-symbols-filled me-1" style="font-size: inherit; vertical-align: text-bottom;">mail</span>{{ $reclamo->email }}</div>
                            <div class="text-muted small"><span class="material-symbols-rounded material-symbols-filled me-1" style="font-size: inherit; vertical-align: text-bottom;">call</span>{{ $reclamo->celular }}</div>
                        </td>
                        <td>
                            @if($reclamo->tipo == 'reclamo')
                                <span class="badge bg-danger px-3 py-2">Reclamo</span>
                            @else
                                <span class="badge bg-warning text-dark px-3 py-2">Queja</span>
                            @endif
                        </td>
                        <td class="fw-bold text-success">
                            {{ $reclamo->monto_reclamo ? 'S/ ' . number_format($reclamo->monto_reclamo, 2) : '-' }}
                        </td>
                        <td class="px-4">
                            <button class="btn btn-sm text-white" style="background-color: #C49A45;" data-bs-toggle="modal" data-bs-target="#modal-{{ $reclamo->id }}">
                                Ver Detalle
                            </button>
                        </td>
                    </tr>

                    <div class="modal fade" id="modal-{{ $reclamo->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow" style="border-radius: var(--radius-lg); overflow: hidden;">
                                <div class="modal-header text-white" style="background-color: #2b170f;">
                                    <h5 class="modal-title">Detalle del {{ ucfirst($reclamo->tipo) }}</h5>
                                    <button type="button" class="icon-close-btn" data-bs-dismiss="modal" aria-label="Close">
                                        <x-icon-close aria-hidden="true" />
                                    </button>
                                </div>
                                <div class="modal-body p-4">
                                    <h6 class="fw-bold text-muted mb-1">DNI del Cliente:</h6>
                                    <p>{{ $reclamo->dni }}</p>
                                    
                                    <h6 class="fw-bold text-muted mb-1">Número de Pedido y Fecha:</h6>
                                    <p>{{ $reclamo->numero_pedido ?? 'No especificado' }} ({{ $reclamo->fecha_pedido ?? 'No especificada' }})</p>

                                    <h6 class="fw-bold text-muted mb-1">Mensaje del Cliente:</h6>
                                    <div class="p-3 bg-light rounded-3 text-dark" style="white-space: pre-wrap;">{{ $reclamo->detalle }}</div>
                                </div>
                                <div class="modal-footer border-0">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <span class="material-symbols-rounded material-symbols-filled fs-1 text-success mb-3 d-block">check_circle</span>
                            ¡Excelente! No tienes reclamos ni quejas registrados.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection