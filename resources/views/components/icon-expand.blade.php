{{-- Ícono de "ampliar" de trazo delgado (SVG propio, estilo Heroicons/Lucide) --
     mismo criterio que icon-trash.blade.php: Font Awesome Free no trae una
     variante de trazo fino de este glyph (fa-expand-alt es sólido/grueso).
     stroke-width usa $attributes->merge() (no un valor fijo + $attributes suelto,
     como icon-trash) para que el caller pueda pisarlo -- el botón sobre el QR
     necesita 2.75 para leerse bien en 28px; el resto usa el 1.75 por defecto. --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-linecap="round" stroke-linejoin="round" width="1em" height="1em" {{ $attributes->merge(['stroke-width' => '1.75']) }}>
    <polyline points="15 3 21 3 21 9" />
    <polyline points="9 21 3 21 3 15" />
    <line x1="21" y1="3" x2="14" y2="10" />
    <line x1="3" y1="21" x2="10" y2="14" />
</svg>
