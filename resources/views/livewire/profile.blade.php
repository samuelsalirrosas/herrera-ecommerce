<div class="container py-5" style="max-width: 800px;">
    <div class="text-center mb-4">
        <i class="fas fa-user-circle fs-1 mb-3" style="color: var(--color-primary);"></i>
        <h1 class="fw-bold" style="color: #2b170f;">Mi perfil</h1>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5 mb-4" style="background-color: #fffdf9;">
        <h5 class="fw-semibold text-uppercase mb-3" style="color: #2b170f; font-size: 0.9rem;">Mis datos</h5>

        @if($savedMessage)
        <div class="alert alert-success text-center mb-4">
            <i class="fas fa-check-circle me-2"></i> {{ $savedMessage }}
        </div>
        @endif

        <form wire:submit.prevent="guardar">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="small text-muted mb-1">Correo electrónico</label>
                    <input type="email" class="form-control" value="{{ auth()->user()->email }}" disabled>
                </div>
                <div class="col-md-6">
                    <label class="small text-muted mb-1">Celular</label>
                    <input type="tel" wire:model.blur="celular" class="form-control" placeholder="987654321" maxlength="9">
                    @error('celular') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6">
                    <label class="small text-muted mb-1">Nombres</label>
                    <input type="text" wire:model.blur="nombres" class="form-control" placeholder="Nombres">
                    @error('nombres') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6">
                    <label class="small text-muted mb-1">Apellidos</label>
                    <input type="text" wire:model.blur="apellidos" class="form-control" placeholder="Apellidos">
                    @error('apellidos') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6">
                    <label class="small text-muted mb-1">Fecha de nacimiento</label>
                    <input type="date" wire:model.blur="fechaNacimiento" class="form-control">
                    @error('fechaNacimiento') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-secondary px-5 py-2 fw-semibold mt-2">
                Guardar cambios
            </button>
        </form>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5" style="background-color: #fffdf9;">
        <h5 class="fw-semibold text-uppercase mb-3" style="color: #2b170f; font-size: 0.9rem;">Mis pedidos</h5>

        @if($orders->isEmpty())
        <p class="text-muted text-center mb-0 py-4">Todavía no tienes pedidos registrados.</p>
        @else
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Pedido</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                    <tr>
                        <td class="fw-medium">{{ $order->number }}</td>
                        <td>{{ $order->created_at->format('d/m/Y') }}</td>
                        <td>
                            @php
                                // Mismas etiquetas/colores que el Select y el badge de status en
                                // Filament (OrderResource) -- alineadas al tracker del Step 4 del
                                // checkout (Validando/En preparación/En camino/Entregado).
                                $estadoLabels = [
                                    'pending' => 'En revisión',
                                    'processing' => 'En preparación',
                                    'shipped' => 'En camino',
                                    'completed' => 'Entregado',
                                    'cancelled' => 'Cancelado',
                                ];
                                $estadoColors = [
                                    'pending' => 'secondary',
                                    'processing' => 'warning',
                                    'shipped' => 'info',
                                    'completed' => 'success',
                                    'cancelled' => 'danger',
                                ];
                            @endphp
                            <span class="badge text-bg-{{ $estadoColors[$order->status] ?? 'secondary' }}">
                                {{ $estadoLabels[$order->status] ?? $order->status }}
                            </span>
                        </td>
                        <td class="text-end">S/ {{ number_format($order->total_price, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
