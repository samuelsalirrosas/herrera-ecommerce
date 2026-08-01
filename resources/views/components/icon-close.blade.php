{{-- Ícono "X" de trazo delgado (SVG propio, estilo Heroicons/Lucide) -- Font
     Awesome Free (el único set cargado en el proyecto, vía CDN) no trae una
     variante de trazo fino para este glyph, solo sólido. currentColor hereda
     el color del elemento que lo envuelve, igual que los <i class="fas
     fa-xmark"> que reemplaza, y width/height:1em escala con el font-size del
     contenedor -- drop-in compatible con esos usos. Cualquier atributo extra
     pasado al tag (aria-hidden, x-show, x-cloak, class, style, etc.) se
     reenvía tal cual al <svg> vía $attributes -- sin valores por defecto acá
     a propósito: $attributes->merge() NO concatena "style" como sí hace con
     "class", pisaría el style del caller (ver product-add-circle.blade.php,
     que pasa su propio font-size). SVG ya se comporta como elemento
     reemplazado dentro de los botones flex existentes sin necesitar ajustes. --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
     stroke-linecap="round" stroke-linejoin="round" width="1em" height="1em" {{ $attributes }}>
    <path d="M18 6 6 18M6 6l12 12" />
</svg>
