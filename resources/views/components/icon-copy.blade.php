{{-- Ícono de "copiar" de trazo delgado (SVG propio, estilo Heroicons/Lucide) --
     mismo criterio que icon-trash.blade.php: Font Awesome Free no trae una
     variante de trazo fino de este glyph. --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-linecap="round" stroke-linejoin="round" width="1em" height="1em" {{ $attributes->merge(['stroke-width' => '1.75']) }}>
    <rect x="9" y="9" width="13" height="13" rx="2" ry="2" />
    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
</svg>
