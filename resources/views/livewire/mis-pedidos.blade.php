<div>
    <style>
        .mis-pedidos-card {
            background: #fff;
            border: 1px solid var(--color-border-subtle);
            border-radius: var(--radius-xl);
        }

        .mis-pedidos-filter-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .mis-pedidos-filter-chip {
            padding: 0.5rem 0.9rem;
            border: 1.5px solid var(--color-border-subtle);
            border-radius: var(--radius-full);
            background: #fff;
            font-size: var(--text-xs);
            font-weight: 600;
            color: var(--color-text-main, #2b170f);
            transition: border-color .15s ease, background-color .15s ease, color .15s ease;
        }

        .mis-pedidos-filter-chip:hover {
            border-color: var(--color-primary-hover);
        }

        .mis-pedidos-filter-chip.is-selected {
            border-color: var(--color-primary);
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        .mis-pedidos-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .mis-pedidos-order-item {
            display: block;
            width: 100%;
            text-align: left;
            background: #fff;
            border: 1px solid var(--color-border-subtle);
            border-radius: var(--radius-lg);
            padding: 1rem 1.25rem;
            cursor: pointer;
            transition: border-color .15s ease, background-color .15s ease;
        }

        .mis-pedidos-order-item:hover {
            border-color: var(--color-primary-hover);
        }

        .mis-pedidos-order-item.is-active {
            border-color: var(--color-primary);
            background-color: rgba(var(--color-primary-rgb), 0.05);
        }

        .mis-pedidos-back-btn {
            display: inline-flex;
            align-items: center;
            background: transparent;
            border: none;
            padding: 0;
            font-weight: 600;
            color: var(--color-primary);
        }

        .mis-pedidos-section-title {
            font-weight: 600;
            text-transform: uppercase;
            font-size: var(--text-xs);
            letter-spacing: .02em;
            color: #8a8072;
            margin-bottom: 0.9rem;
        }

        .mis-pedidos-divider {
            border-top: 1px solid var(--color-border-subtle);
            margin: 1.5rem 0;
        }

        .mis-pedidos-item-name {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.3;
        }

        .mis-pedidos-item-name-col {
            flex: 1 1 0;
            min-width: 0;
        }

        .mis-pedidos-item-price {
            flex: 0 0 auto;
            min-width: 100px;
            justify-content: flex-end;
        }

        .mis-pedidos-payment-logo {
            width: 32px;
            height: 32px;
            object-fit: contain;
        }

        /* Tracker de estado: mismo markup/CSS que el Step 4 del checkout
           (resources/views/livewire/checkout.blade.php), reutilizado aquí para
           mostrar el progreso real del pedido seleccionado (con su status actual,
           no siempre "pending" como en la pantalla de éxito). */
        .order-tracker {
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .order-tracker-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.6rem;
            flex: 0 0 auto;
        }

        .order-tracker-node {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            background-color: #fff;
            border: 2px solid #ece4d6;
            color: #c2b7a3;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }

        .order-tracker-step.is-active .order-tracker-node {
            position: relative;
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-text-on-accent);
            box-shadow: 0 0 0 4px rgba(var(--color-primary-rgb), 0.12);
        }

        .order-tracker-step.is-active .order-tracker-node::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid var(--color-primary);
            animation: order-tracker-pulse 3.2s ease-out infinite;
        }

        @keyframes order-tracker-pulse {
            0% { transform: scale(1); opacity: .5; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        .order-tracker-step.is-done .order-tracker-node {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        .order-tracker-label {
            font-weight: 600;
            font-size: .82rem;
            color: #c2b7a3;
            text-align: center;
            white-space: nowrap;
        }

        .order-tracker-step.is-active .order-tracker-label,
        .order-tracker-step.is-done .order-tracker-label {
            color: #2b170f;
        }

        .order-tracker-line {
            flex: 0 1 28px;
            height: 2px;
            background-color: #ece4d6;
            margin: 20px 2px 0;
            min-width: 12px;
        }

        .order-tracker-line.is-done {
            background-color: var(--color-primary);
        }

        @media (max-width: 991.98px) {
            .order-tracker-label {
                font-size: .72rem;
            }
            .order-tracker-line {
                flex-basis: 16px;
            }
        }
    </style>

    <div class="container py-5">
        <div class="text-center mb-4">
            <i class="fas fa-box fs-1 mb-3" style="color: var(--color-primary);"></i>
            <h1 class="fw-bold" style="color: #2b170f;">Mis pedidos</h1>
        </div>

        @if($orders->isEmpty() && $statusFilter === 'all')
        <div class="mis-pedidos-card p-5 text-center mx-auto" style="max-width: 500px;">
            <i class="fas fa-inbox fs-1 mb-3 text-muted"></i>
            <p class="text-muted mb-0">Todavía no tienes pedidos registrados.</p>
        </div>
        @else
        <div class="row g-4">
            {{-- Columna izquierda: filtros + listado --}}
            <div class="col-lg-5 {{ $mobileView === 'detail' ? 'd-none d-lg-block' : '' }}">
                @php
                    $filtros = [
                        'all'        => 'Todos',
                        'pending'    => 'Validando',
                        'processing' => 'En preparación',
                        'shipped'    => 'En camino',
                        'completed'  => 'Entregado',
                        'cancelled'  => 'Cancelado',
                    ];
                @endphp
                <div class="mis-pedidos-filter-chips mb-3">
                    @foreach($filtros as $value => $label)
                    <button type="button" wire:click="setFilter('{{ $value }}')" wire:key="filtro-{{ $value }}"
                        class="mis-pedidos-filter-chip {{ $statusFilter === $value ? 'is-selected' : '' }}">
                        {{ $label }}
                    </button>
                    @endforeach
                </div>

                @if($orders->isEmpty())
                <div class="mis-pedidos-card p-4 text-center text-muted">
                    No tienes pedidos con este estado.
                </div>
                @else
                <div class="mis-pedidos-list">
                    @foreach($orders as $order)
                    <button type="button" wire:click="selectOrder({{ $order->id }})" wire:key="pedido-{{ $order->id }}"
                        class="mis-pedidos-order-item {{ $selectedOrder && $selectedOrder->id === $order->id ? 'is-active' : '' }}">
                        <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                            <span class="fw-semibold" style="color: #2b170f;">{{ $order->number }}</span>
                            <x-order-status-badge :status="$order->status" />
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">{{ $order->created_at->format('d/m/Y') }}</span>
                            <span class="fw-semibold" style="color: #2b170f;">S/ {{ number_format($order->total_price, 2) }}</span>
                        </div>
                    </button>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Columna derecha: detalle del pedido seleccionado --}}
            <div class="col-lg-7 {{ $mobileView === 'list' ? 'd-none d-lg-block' : '' }}">
                @if($selectedOrder)
                @php
                    $order = $selectedOrder;
                    $subtotal = $order->items->sum(fn ($item) => $item->unit_price * $item->quantity);
                    $descuentoEnvio = max(0, ($subtotal + $order->shipping_price) - $order->total_price);

                    $trackerStep = match($order->status) {
                        'pending' => 1, 'processing' => 2, 'shipped' => 3, 'completed' => 4,
                        default => 0, // cancelado u otro valor no contemplado en el tracker
                    };
                    $trackerSteps = [
                        1 => ['label' => 'Validando', 'icon' => 'fa-clipboard-check'],
                        2 => ['label' => 'En preparación', 'icon' => 'fa-box-open'],
                        3 => ['label' => 'En camino', 'icon' => 'fa-truck'],
                        4 => ['label' => 'Entregado', 'icon' => 'fa-check-circle'],
                    ];

                    $metodoPagoLabels = ['yape' => 'Yape', 'plin' => 'Plin', 'bcp' => 'BCP', 'bbva' => 'BBVA'];

                    $puntoRetiro = $order->delivery_type === 'retiro'
                        ? \App\Models\PickupPoint::find($order->pickup_point_key)
                        : null;

                    $horarioLabel = null;
                    if ($order->delivery_time_slot && str_contains($order->delivery_time_slot, '-')) {
                        [$horaInicio, $horaFin] = explode('-', $order->delivery_time_slot);
                        $horarioLabel = \Carbon\Carbon::createFromFormat('H:i', $horaInicio)->format('g:i a')
                            . ' - ' . \Carbon\Carbon::createFromFormat('H:i', $horaFin)->format('g:i a');
                    }
                @endphp

                <button type="button" wire:click="volverALista" class="mis-pedidos-back-btn d-lg-none mb-3">
                    <i class="fas fa-arrow-left me-2"></i> Volver a mis pedidos
                </button>

                <div class="mis-pedidos-card p-4 p-md-5">
                    <div class="d-flex justify-content-between align-items-start mb-4 gap-2">
                        <div>
                            <h5 class="fw-bold mb-1" style="color: #2b170f;">{{ $order->number }}</h5>
                            <span class="text-muted small">Pedido del {{ $order->created_at->format('d/m/Y') }}</span>
                        </div>
                        <x-order-status-badge :status="$order->status" />
                    </div>

                    @if($trackerStep > 0)
                    <div class="order-tracker mb-4 pb-2">
                        @foreach($trackerSteps as $n => $meta)
                        <div class="order-tracker-step {{ $trackerStep > $n ? 'is-done' : ($trackerStep === $n ? 'is-active' : '') }}">
                            <div class="order-tracker-node">
                                <i class="fas {{ $trackerStep > $n ? 'fa-check' : $meta['icon'] }}"></i>
                            </div>
                            <span class="order-tracker-label">{{ $meta['label'] }}</span>
                        </div>
                        @if($n < 4)
                        <div class="order-tracker-line {{ $trackerStep > $n ? 'is-done' : '' }}"></div>
                        @endif
                        @endforeach
                    </div>
                    @endif

                    <p class="mis-pedidos-section-title mb-3">Productos</p>
                    @foreach($order->items as $item)
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <div style="width: 60px; height: 60px; flex-shrink: 0;">
                            <img src="{{ $item->product?->image ? asset('storage/' . $item->product->image) : asset('images/producto-cafe.png') }}"
                                alt="{{ $item->product?->name ?? 'Producto' }}" class="rounded w-100 h-100" style="object-fit: cover;">
                        </div>
                        <div class="ms-3 mis-pedidos-item-name-col">
                            <x-truncate-tooltip :text="$item->product?->name ?? 'Producto no disponible'" class="mb-0 fw-semibold mis-pedidos-item-name" />
                            <small class="text-muted d-block" style="font-size: var(--text-sm);">
                                @if($item->variant_name)
                                {{ $item->variant_name }} &middot; Cant: {{ $item->quantity }} Und.
                                @else
                                Cant: {{ $item->quantity }} Und.
                                @endif
                            </small>
                        </div>
                        <span class="d-flex align-items-center gap-1 text-nowrap ms-2 mis-pedidos-item-price fw-semibold">
                            S/ {{ number_format($item->unit_price * $item->quantity, 2) }}
                        </span>
                    </div>
                    @endforeach

                    <div class="mis-pedidos-divider"></div>

                    <p class="mis-pedidos-section-title mb-3">{{ $order->delivery_type === 'retiro' ? 'Punto de retiro' : 'Dirección de entrega' }}</p>
                    @if($order->delivery_type === 'retiro')
                    <p class="mb-1 fw-semibold" style="color: #2b170f;">{{ $puntoRetiro->name ?? 'Punto de retiro' }}</p>
                    @if($puntoRetiro?->address)
                    <p class="mb-1 text-muted small">{{ $puntoRetiro->address }}</p>
                    @endif
                    @if($order->delivery_date)
                    <p class="mb-0 text-muted small">Disponible desde el {{ \Carbon\Carbon::parse($order->delivery_date)->format('d/m/Y') }}</p>
                    @endif
                    @else
                    <p class="mb-1 fw-semibold" style="color: #2b170f;">
                        {{ $order->shipping_address }}{{ $order->shipping_reference ? ', ' . $order->shipping_reference : '' }}
                    </p>
                    <p class="mb-1 text-muted small">
                        {{ collect([$order->shipping_district, $order->shipping_province, $order->shipping_department])->filter()->implode(', ') }}
                    </p>
                    @if($order->delivery_date)
                    <p class="mb-0 text-muted small">
                        Entrega programada para el {{ \Carbon\Carbon::parse($order->delivery_date)->format('d/m/Y') }}{{ $horarioLabel ? " de {$horarioLabel}" : '' }}
                    </p>
                    @endif
                    @endif

                    <div class="mis-pedidos-divider"></div>

                    <p class="mis-pedidos-section-title mb-3">Método de pago</p>
                    <div class="d-flex align-items-center gap-2">
                        @if(file_exists(public_path("images/{$order->payment_method}-logo.png")))
                        <img src="{{ asset("images/{$order->payment_method}-logo.png") }}" alt="{{ $metodoPagoLabels[$order->payment_method] ?? $order->payment_method }}" class="mis-pedidos-payment-logo">
                        @endif
                        <span class="fw-semibold" style="color: #2b170f;">{{ $metodoPagoLabels[$order->payment_method] ?? $order->payment_method }}</span>
                    </div>

                    <div class="mis-pedidos-divider"></div>

                    <p class="mis-pedidos-section-title mb-3">Resumen</p>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-medium" style="color: #2b170f;">S/ {{ number_format($subtotal, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Envío</span>
                        <span class="fw-medium" style="color: #2b170f;">{{ $order->shipping_price > 0 ? 'S/ ' . number_format($order->shipping_price, 2) : 'Gratis' }}</span>
                    </div>
                    @if($descuentoEnvio > 0)
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-success">Promoción de envío GRATUITO</span>
                        <span class="fw-medium text-success">-S/ {{ number_format($descuentoEnvio, 2) }}</span>
                    </div>
                    @endif
                    <div class="d-flex justify-content-between pt-2 mt-1 border-top">
                        <span class="fw-semibold" style="color: #2b170f;">Total pagado</span>
                        <span class="fw-bold" style="color: #2b170f;">S/ {{ number_format($order->total_price, 2) }}</span>
                    </div>
                </div>
                @else
                <div class="mis-pedidos-card p-5 text-center text-muted">
                    Selecciona un pedido para ver el detalle.
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
