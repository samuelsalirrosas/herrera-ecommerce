{{-- Ícono de "cerrar" -- Material Symbols Rounded (Google Fonts,
     https://fonts.google.com/icons?icon.style=Rounded&icon.set=Material+Symbols),
     no un SVG propio -- todo el set de íconos del proyecto migró a esta fuente
     (ver la nota completa en bottom-nav.blade.php). "font-size: inherit" como
     default (vía $attributes->merge, que solo aplica si el caller NO pasa su
     propio "style" -- ver el comentario histórico que dejó icon-close antes de
     esta migración, mismo mecanismo) para que siga escalando con el font-size
     del contenedor, igual que hacía el "1em" del SVG que reemplaza. Sin FILL
     explícito -- el default de la fuente (0, trazo/outline) es el que ya usaba
     este ícono. --}}
<span {{ $attributes->merge(['class' => 'material-symbols-rounded', 'style' => 'font-size: inherit;']) }}>close</span>
