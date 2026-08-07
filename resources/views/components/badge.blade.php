{{-- Badge de catálogo (Principal o Secundario) -- un solo componente para ambos
     grupos: el color ya viene resuelto desde BD/Filament (Badge::cssClass(), ver
     Badge::$color_variant y CLAUDE.md sobre las 3 combinaciones grupo+color
     válidas), así que acá no hace falta ninguna condición por grupo. "size"
     controla solo el tamaño visual (l/m/s, ver .pd-badge-* en style.css) --
     "m" es el tamaño base que ya usaba /tienda y /carrito antes de este
     componente. --}}
@props(['badge', 'size' => 'm'])

<span class="pd-badge pd-badge-{{ $size }} {{ $badge->cssClass() }}">{{ $badge->name }}</span>
