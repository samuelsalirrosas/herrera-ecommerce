{{-- Ícono de tacho/eliminar de trazo delgado (SVG propio, estilo
     Heroicons/Lucide) -- mismo criterio que icon-close.blade.php: Font
     Awesome Free no trae una variante de trazo fino de este glyph. Sin style
     por defecto acá a propósito -- ver la nota en icon-close.blade.php sobre
     por qué $attributes->merge() con "style" sería riesgoso (pisaría el
     style del caller en vez de combinarse). --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
     stroke-linecap="round" stroke-linejoin="round" width="1em" height="1em" {{ $attributes }}>
    <path d="M3 6h18" />
    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
    <path d="M10 11v6" />
    <path d="M14 11v6" />
</svg>
