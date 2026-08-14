{{-- Ícono de "eliminar" -- Material Symbols Rounded (Google Fonts), no un SVG
     propio -- ver la nota completa en icon-close.blade.php sobre esta migración
     (mismo criterio de "font-size: inherit" por default, pisable por el caller
     -- ver product-add-circle.blade.php, que pasa su propio font-size puntual). --}}
<span {{ $attributes->merge(['class' => 'material-symbols-rounded', 'style' => 'font-size: inherit;']) }}>delete</span>
