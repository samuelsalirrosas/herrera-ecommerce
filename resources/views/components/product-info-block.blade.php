@props(['product', 'compact' => false, 'priceInfo' => null, 'hidePrice' => false, 'variant' => null, 'showPrincipalBadges' => false, 'truncateName' => true, 'reserveVariantRow' => false, 'hideSecundarioBadges' => false])

@php
    $nameSize = $compact ? '0.85rem' : '0.95rem';
    $nameSizeRem = $compact ? 0.85 : 0.95;
    $nameRowHeight = round($nameSizeRem * 1.3 * 2, 3) . 'rem'; // 2 líneas, mismo line-height de .product-card-name
    $priceSizeClass = $compact ? 'fs-6' : 'fs-5';

    // catalogPriceInfo() agrega TODAS las variantes del producto ("Desde S/X") -- correcto
    // en /tienda y el panel de Categorías, donde todavía no hay una variante elegida. En
    // /carrito el precio de la línea ya está resuelto (variante puntual o precio base), así
    // que ese contexto pasa su propio $priceInfo (mismo shape: from/price/original) en vez
    // de dejar que este componente lo recalcule agregado.
    $priceInfo = $priceInfo ?? $product->catalogPriceInfo();
@endphp

{{-- Bloque de texto de la card de producto (marca+nombre / precio / badges grises)
     -- componente compartido: mismo padding y mismo criterio "poco espacio dentro
     del bloque, espacio normal entre bloques" (.product-card-body / .product-card-block)
     en todos los lugares que lo usan (card de /tienda, panel de Categorías). --}}
<div {{ $attributes->merge(['class' => 'd-flex flex-column text-start p-3 product-card-body']) }}>
    {{-- Bloque 0: Badges Principales (opcional -- solo cuando el contexto que usa este
         componente, ej. /carrito, no los muestra ya superpuestos sobre la imagen como
         en /tienda y el detalle de producto). Vive dentro de este mismo div para
         heredar el mismo padding/gap que el resto de los bloques -- ver product-card-body. --}}
    @if($showPrincipalBadges && $product->principalBadges->isNotEmpty())
    <x-badge-row class="gap-1">
        @foreach(\App\Models\Badge::sortForDisplay($product->principalBadges)->take(2) as $badge)
        <x-badge :badge="$badge" />
        @endforeach
    </x-badge-row>
    @endif

    {{-- Bloque 1: Marca + Nombre --}}
    <div class="product-card-block">
        <div class="product-card-row-brand">
            <span class="product-card-brand">{{ $product->brand }}</span>
        </div>

        @if($truncateName)
        <x-truncate-tooltip :text="$product->name" class="product-card-name" style="color: #2b170f; font-size: {{ $nameSize }}; height: {{ $nameRowHeight }};" />
        @else
        {{-- /carrito: nombre completo, sin truncar a 2 líneas ni tooltip -- el bloque
             crece según el largo real del nombre (ver product-info-block --truncate-name). --}}
        <span class="cart-drawer-item-name">{{ $product->name }}</span>
        @endif
    </div>

    {{-- Bloque 1.5: Variante elegida (solo relevante cuando el contexto que usa este
         componente, ej. /carrito, ya tiene una presentación puntual resuelta). Texto
         plano, no badge -- reusa el mismo estilo mudo que .product-card-from-label
         (Bloque 2). Cuando $reserveVariantRow es true (carrito), la fila se pinta
         SIEMPRE con altura fija (.product-card-row-variant), vacía si no hay variante,
         mismo criterio que .product-card-row-oldprice -- si no, el contenido de abajo
         (precio/cantidad) sube a ocupar ese espacio cuando falta la variante. --}}
    @if($variant || $reserveVariantRow)
    <div class="product-card-block">
        <span class="product-card-from-label product-card-row-variant">{{ $variant ? __('producto.variant_label', ['variant' => $variant]) : '' }}</span>
    </div>
    @endif

    {{-- Bloque 2: "Desde" (solo si el producto tiene variantes, igual que
         antes) + Precio con descuento + Precio tachado. Productos de precio
         único (sin variantes) ya NO muestran ningún label acá -- antes decía
         "A solo", se quitó a pedido, pero el &nbsp; se mantiene para reservar
         la misma altura de línea y que la fila de precio no salte entre
         tarjetas con/sin label dentro del mismo grid. --}}
    @unless($hidePrice)
    <div class="product-card-block">
        <div class="product-card-row-fromlabel">
            <span class="product-card-from-label">
                @if($priceInfo['from'])
                    {{ __('producto.price_from') }}
                @else
                    &nbsp;
                @endif
            </span>
        </div>

        <div class="d-flex align-items-center gap-2 product-card-row-price">
            <p class="product-price fw-bold {{ $priceSizeClass }} mb-0" style="color: var(--color-primary);">
                S/ {{ number_format($priceInfo['price'], 2) }}
            </p>
            @if($priceInfo['original'])
            <x-discount-badge :percentage="\App\Models\Product::discountPercent($priceInfo['original'], $priceInfo['price'])" />
            @endif
        </div>

        <div class="product-card-row-oldprice">
            @if($priceInfo['original'])
            <span class="product-card-old-price">S/ {{ number_format($priceInfo['original'], 2) }}</span>
            @endif
        </div>
    </div>
    @endunless

    {{-- Bloque 3: Badges grises informativos (delivery, retiro, etc) --
         $hideSecundarioBadges: /tienda los oculta cuando el producto está sin
         stock (ver product-card.blade.php/Product::isOutOfStock()) -- "Agotado"
         ya es el único mensaje que importa sobre esta card, no debe competir
         con "Envío gratis" u otro badge secundario. Default false: el resto
         de contextos que usan este componente (/carrito ya manda la relación
         vacía aparte, detalle de producto) no se ven afectados. --}}
    <div class="product-card-row-infobadges">
        @if($product->secundarioBadges->isNotEmpty() && !$hideSecundarioBadges)
        <x-badge-row class="gap-1">
            @foreach(\App\Models\Badge::sortForDisplay($product->secundarioBadges)->take(2) as $badge)
            <x-badge :badge="$badge" />
            @endforeach
        </x-badge-row>
        @endif
    </div>
</div>
