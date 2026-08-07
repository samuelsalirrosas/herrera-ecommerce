{{-- Badge de descuento ("-X%"): color fijo en la web (rojo, ver .pd-discount-badge
     en style.css), no viene de Filament/BD de badges como <x-badge> -- por eso es
     un componente aparte. "size" sigue el mismo l/m/s que <x-badge>. --}}
@props(['percentage', 'size' => 'm'])

<span class="pd-discount-badge pd-discount-badge-{{ $size }}">-{{ $percentage }}%</span>
