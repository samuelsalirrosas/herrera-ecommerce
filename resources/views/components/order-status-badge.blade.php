@props(['status'])

@php
    $estadoMeta = [
        'pending'    => ['label' => 'En revisión', 'class' => 'is-pending'],
        'processing' => ['label' => 'En preparación', 'class' => 'is-processing'],
        'shipped'    => ['label' => 'En camino', 'class' => 'is-shipped'],
        'completed'  => ['label' => 'Entregado', 'class' => 'is-completed'],
        'cancelled'  => ['label' => 'Cancelado', 'class' => 'is-cancelled'],
    ];
    $meta = $estadoMeta[$status] ?? ['label' => $status, 'class' => 'is-pending'];
@endphp

<span {{ $attributes->merge(['class' => "order-status-badge {$meta['class']}"]) }}>{{ $meta['label'] }}</span>
