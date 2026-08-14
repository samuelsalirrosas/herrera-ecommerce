<div class="container py-5" style="max-width: 800px;">

    {{-- Skeleton de página completa: tapa el contenido real (ya renderizado debajo,
         sin JS) hasta que 'load' confirma que imágenes/assets terminaron -- mismo
         mecanismo que "#home-skeleton" en welcome.blade.php, generalizado vía la
         clase compartida ".page-skeleton" (ver style.css y la sección "1.6" de
         app.js). Va DENTRO del div raíz (no como hermano antes de él) porque
         Livewire exige un único elemento raíz para todo el componente -- un
         segundo div a este nivel rompería el render. .page-skeleton es
         position:fixed, así que igual tapa la pantalla completa sin importar en
         qué punto del árbol viva.

         "wire:ignore" OBLIGATORIO -- mismo motivo que "#tienda-skeleton" en
         tienda.blade.php (ver el comentario completo ahí): sin esto, cualquier
         wire:click de esta pantalla vuelve a mandar la versión SIN "--hidden"
         (esa clase la agrega JS del lado del cliente, no el server) y el morph
         la pisa, volviendo a tapar toda la pantalla en cada respuesta. --}}
    <div id="profile-skeleton" class="page-skeleton" aria-hidden="true" wire:ignore>
        <div class="skeleton-navbar">
            <div class="container h-100 d-flex align-items-center justify-content-between">
                <div class="skeleton" style="height: 24px; width: 110px; border-radius: 6px;"></div>
                <div class="d-none d-md-flex align-items-center gap-3">
                    <div class="skeleton" style="height: 32px; width: 180px; border-radius: 50px;"></div>
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 50%;"></div>
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 50%;"></div>
                </div>
                <div class="d-md-none">
                    <div class="skeleton" style="height: 32px; width: 32px; border-radius: 6px;"></div>
                </div>
            </div>
        </div>

        <div class="container py-5" style="max-width: 800px;">
            <div class="text-center mb-4">
                <div class="skeleton mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 50%;"></div>
                <div class="skeleton mx-auto" style="height: 22px; width: 140px;"></div>
            </div>
            <div class="p-4 p-md-5 mb-4" style="background-color: #fffdf9; border-radius: var(--radius-lg);">
                <div class="skeleton mb-4" style="height: 12px; width: 110px;"></div>
                <div class="row g-3">
                    @for ($i = 0; $i < 4; $i++)
                    <div class="col-md-6">
                        <div class="skeleton mb-2" style="height: 10px; width: 80px;"></div>
                        <div class="skeleton" style="height: 40px; width: 100%; border-radius: 8px;"></div>
                    </div>
                    @endfor
                </div>
            </div>
            <div class="p-4 p-md-5" style="background-color: #fffdf9; border-radius: var(--radius-lg);">
                <div class="skeleton mb-3" style="height: 12px; width: 110px;"></div>
                @for ($i = 0; $i < 3; $i++)
                <div class="skeleton mb-2" style="height: 38px; width: 100%; border-radius: 6px;"></div>
                @endfor
            </div>
        </div>
    </div>

    <div class="text-center mb-4">
        <span class="material-symbols-rounded material-symbols-filled fs-1 mb-3" style="color: var(--color-primary);">account_circle</span>
        <h1 class="fw-bold" style="color: #2b170f;">Mi perfil</h1>
    </div>

    <div class="card border-0 shadow-sm p-4 p-md-5 mb-4" style="background-color: #fffdf9;">
        <h5 class="fw-semibold text-uppercase mb-3" style="color: #2b170f; font-size: 0.9rem;">Mis datos</h5>

        @if($savedMessage)
        <div class="alert alert-success text-center mb-4">
            <span class="material-symbols-rounded material-symbols-filled me-2">check_circle</span> {{ $savedMessage }}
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
