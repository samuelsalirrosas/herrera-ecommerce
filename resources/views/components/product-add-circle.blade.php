@props(['product', 'compact' => false, 'disabled' => false])

@php
    $favSize = $compact ? '38px' : '42px';
    // Antes vacío en el caso "no compact" -- con SVG (width/height:1em) eso
    // significaba "heredá el font-size del contexto", que ya daba un tamaño
    // razonable. Material Symbols (ver icon-trash.blade.php y los <i> propios
    // más abajo, migrados) trae su propio font-size:24px fijo por default --
    // "inherit" explícito reproduce el mismo comportamiento de antes en vez de
    // caer en ese 24px fijo.
    $favIconSize = $compact ? 'font-size: var(--icon-sm);' : 'font-size: inherit;';
    $addPillWidth = $compact ? '100px' : '114px';
    $addSideSize = $compact ? '30px' : '34px';
    $addQtyFontSize = $compact ? 'var(--text-xs)' : 'var(--text-sm)';

    // El carrito vive en session('cart'), no en BD (ver CLAUDE.md) -- no depende de
    // user_id, funciona igual logueado o de invitado. Sin variantes, la clave es el
    // product_id plano. Con exactamente 1 variante no hay ambigüedad: se arma el
    // mismo cart_id "{id}-{variante sin espacios}" que usan ProductDetail y
    // VariantPicker, sin pedirle nada al usuario. Con 2+ variantes, un cart_id sin
    // sufijo sí sería ambiguo -- ver VariantPicker, que abre un selector en vez de
    // agregar directo.
    $hasMultipleVariants = is_array($product->variants) && count($product->variants) > 1;
    $hasSingleVariant = is_array($product->variants) && count($product->variants) === 1;
    $quickAddCartId = $hasSingleVariant
        ? $product->id . '-' . str_replace(' ', '', $product->variants[0]['name'])
        : (string) $product->id;

    // Con 2+ variantes, "quickAddCartId" (arriba) es solo el id PLANO del
    // producto -- nunca es una clave real de carrito (esas siempre llevan el
    // sufijo "-{variante}", ver VariantPicker::cartId()). Por eso acá se suma
    // la cantidad de TODAS las líneas del carrito que empiezan con "{id}-",
    // sin importar qué variante sea cada una -- el círculo muestra el total
    // agregado del producto, no el de una variante puntual (no tiene sentido
    // pedirle al usuario que elija variante solo para mostrar un número).
    // "$initialVariantQuantities" viaja al x-data de abajo para que los
    // listeners de window puedan sumar/restar por variante sin perder el
    // conteo de las demás cuando llega un evento de una sola de ellas.
    $initialVariantQuantities = [];
    if ($hasMultipleVariants) {
        foreach (session('cart', []) as $cartKey => $item) {
            if (is_string($cartKey) && str_starts_with($cartKey, $product->id . '-')) {
                $initialVariantQuantities[$cartKey] = (int) ($item['qty'] ?? 0);
            }
        }
        $initialQty = array_sum($initialVariantQuantities);
    } else {
        $initialQty = (int) (session('cart')[$quickAddCartId]['qty'] ?? 0);
    }

    // Cast a objeto ANTES de pasarlo a @js() (no inline, "@js((object) $x)" --
    // Blade no interpreta bien el paréntesis del cast dentro del propio
    // paréntesis de la directiva, confirmado: rompe la extracción del
    // argumento real). Un array PHP vacío es indistinguible de un mapa vacío
    // para json_encode, así que sin este cast @js() manda un array JS ([])
    // en vez de un objeto ({}) cuando no hay nada en el carrito todavía.
    $initialVariantQuantitiesObj = (object) $initialVariantQuantities;

    // Payload completo para abrir el modal de vista rápida SIN golpear al
    // servidor (ver Product::quickViewPayload()) -- este producto ya está
    // cargado con sus badges acá mismo (Tienda::render()/HomeController ya
    // hacen ->with(['principalBadges','secundarioBadges'])), así que no hay
    // ningún dato nuevo que consultar, solo serializarlo. null si el producto
    // no tiene 2+ variantes -- ese caso nunca abre el modal (ver
    // openVariantPicker() de abajo), no vale la pena computarlo.
    $quickViewPayload = $hasMultipleVariants ? $product->quickViewPayload() : null;

    // Tope real del stepper del círculo -- mismo criterio informativo que el
    // resto de /tienda (ver Product::stockParaListado(): suma cruda de todos
    // los puntos de venta/variantes, sin descontar reservas activas, no es el
    // chequeo duro de /carrito y Checkout). Solo importa para el stepper
    // (qty>0, sin hasMultipleVariants) -- con 2+ variantes este círculo nunca
    // muestra +/- propios, abre el modal de VariantPicker en su lugar (ver
    // openVariantPicker() más abajo), que maneja su propio stock por
    // variante aparte.
    $maxQty = $product->stockParaListado();
@endphp

{{-- Botón circular flotante de agregar/cantidad -- componente compartido: cualquier
     fix acá aplica automáticamente en todos los lugares que lo usan (card de
     /tienda, sliders, panel de Categorías). Reemplaza por completo al botón
     "Agregar" + stepper que vivía debajo de la foto. --}}
{{-- hasMultipleVariants NUNCA expande el stepper -- ver el círculo más abajo:
     en vez de eso, el propio número se reemplaza por un "+" en hover
     (circleHover, ya trackeado por el botón interno) mientras el círculo
     sigue siendo el único elemento visible, del mismo tamaño de siempre. --}}
{{-- $disabled (ver product-card.blade.php -- Product::isOutOfStock()): bloquea TODO
     el círculo con un solo pointer-events:none en el wrapper (ver
     .product-card-add--disabled en style.css) en vez de tocar el x-data de abajo --
     ni el @click.stop del wrapper ni el @mouseenter/@mouseleave llegan a disparar
     mientras está deshabilitado, así que no hace falta un @disabled/:disabled por
     botón interno ni duplicar el guard en cada acción de Alpine (addFirstTime/reopen/
     changeQty). El cursor:not-allowed en hover SÍ necesita su propio hit-testing (ver
     el ::after dedicado, acotado al círculo exacto, en la misma regla de style.css) --
     ese pseudo-elemento no tiene ningún x-on enganchado, así que reactivar su
     pointer-events no reabre ninguna interacción real. --}}
{{-- --pill-w: mismo valor que el "width" de al lado, expuesto como variable CSS --
     la card horizontal de mobile (ver @media max-width:575.98px en style.css) la
     usa para calcular un inset simétrico (mismo espacio a la derecha/abajo/izquierda
     del pill expandido) contra el ancho real de la imagen, que en esa card es
     responsivo (clamp()) y no se puede adivinar de antemano en CSS puro. --}}
<div class="product-card-add {{ $disabled ? 'product-card-add--disabled' : '' }}" style="width: {{ $addPillWidth }}; height: {{ $favSize }}; --pill-w: {{ $addPillWidth }};"
    @click.stop
    @mouseenter="if (qty > 0 && !hasMultipleVariants) { expanded = true; pendingCollapse = false }"
    @mouseleave="if (qty > 0 && !hasMultipleVariants) { if (loading) { pendingCollapse = true } else { expanded = false } }"
    x-data="{
    qty: {{ $initialQty }},
    hasQty: {{ $initialQty > 0 ? 'true' : 'false' }},
    maxQty: {{ $maxQty }},
    expanded: false,
    loading: false,
    pendingCollapse: false,
    circleHover: false,
    timer: null,
    productId: @js($product->id),
    quickAddCartId: @js($quickAddCartId),
    hasMultipleVariants: {{ $hasMultipleVariants ? 'true' : 'false' }},
    // Solo se usa con hasMultipleVariants -- mapea cartId real (id-variante)
    // a qty, para poder sumar/restar por línea de carrito sin perder el
    // conteo de las demás variantes ya agregadas cuando llega un evento de
    // una sola de ellas. Ver el cast a objeto en el bloque @php de arriba.
    variantQuantities: @js($initialVariantQuantitiesObj),
    // Evitan que el listener de window de más abajo vuelva a aplicar la propia
    // mutación que esta misma instancia ya hizo localmente (Livewire.dispatch()
    // llega también a esta instancia como evento de window, no solo a las demás).
    suppressNextAdd: false,
    suppressNextRemove: false,

    // Suma todas las líneas de variantQuantities -- el número que ve el
    // usuario en el círculo es cuántas unidades de este producto (en
    // cualquier presentación) hay en el carrito, no de una variante puntual.
    recalcQtyFromVariants() {
        this.qty = Object.values(this.variantQuantities).reduce((sum, n) => sum + n, 0);
        this.hasQty = this.qty > 0;
    },

    // window.dispatchEvent (NO Livewire.dispatch) a propósito -- el modal
    // (variant-picker.blade.php) ya no es un componente Livewire que vuelve a
    // consultar el producto al abrir; escucha este mismo evento de window y
    // pinta con el payload que ya viaja acá, calculado una sola vez en el
    // server al renderizar ESTA card (ver Product::quickViewPayload()). Así
    // abre al instante, sin esperar ningún roundtrip -- Livewire.dispatch()
    // sí implicaría uno (cualquier acción Livewire es una request).
    //
    // qtyInCart de cada variante SÍ se refresca acá antes de despachar --
    // ese campo del payload es correcto recién al cargar la página, pero
    // queda desactualizado si el cliente agrega/quita algo (de esta misma
    // presentación o de otra) DESPUÉS, sin recargar (ej. reabre este mismo
    // modal tras agregar una presentación una primera vez). variantQuantities
    // de este círculo ya se mantiene sincronizado en vivo con el carrito real
    // (ver los 3 listeners de window más abajo) -- se reusa esa MISMA fuente
    // en vez de duplicarla, solo para pisar qtyInCart con el valor vigente
    // justo antes de abrir.
    openVariantPicker() {
        const payload = @js($quickViewPayload);
        if (payload) {
            payload.variants = payload.variants.map((variant) => ({
                ...variant,
                qtyInCart: this.variantQuantities[this.productId + '-' + variant.name.replace(/ /g, '')] || 0,
            }));
        }
        window.dispatchEvent(new CustomEvent('open-variant-picker', { detail: payload }));
    },

    addFirstTime() {
        this.qty = 1;
        this.hasQty = true;
        this.expanded = true;
        this.suppressNextAdd = true;
        // dispatchId único por clic (no por instancia): deja que CartCounter
        // descarte la segunda aplicación cuando sus 2 instancias montadas
        // reciben este mismo evento -- ver nota en CartCounter::add().
        const dispatchId = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
        Livewire.dispatch('addToCart', { productId: this.quickAddCartId, qty: 1, dispatchId });
    },

    reopen() {
        this.expanded = true;
    },

    changeQty(amount) {
        // Tope real (ver maxQty arriba, Product::stockParaListado()): el botón
        // de incrementar no debe pedir más de lo que hay -- respaldo del
        // :disabled nativo (ver el markup más abajo), por si igual llega el
        // click (estado de Alpine desfasado, DevTools). OJO al editar este
        // comentario: todo este objeto x-data vive dentro de un atributo HTML
        // entre comillas dobles, así que ninguna comilla doble literal puede
        // aparecer acá adentro (ni en código ni en comentarios) -- cierra ese
        // atributo antes de tiempo para el parser del navegador. BUG real ya
        // encontrado y confirmado en vivo (screenshot: el resto del objeto
        // x-data se pintaba como texto suelto encima de la card).
        if (amount > 0 && this.qty >= this.maxQty) return;

        const next = this.qty + amount;
        clearTimeout(this.timer);

        if (next < 1) {
            this.timer = setTimeout(() => {
                this.loading = true;
                this.suppressNextRemove = true;
                Livewire.dispatch('removeFromCart', { productId: this.quickAddCartId });
                setTimeout(() => {
                    this.expanded = false; // inicia el leave del pill; loading sigue en true, el spinner tapa el número
                    setTimeout(() => {
                        this.hasQty = false; // circulo ya visible con el numero anterior; inicia su propio crossfade al icono mas
                        setTimeout(() => {
                            this.qty = 0;
                            this.loading = false;
                            this.pendingCollapse = false;
                        }, 150); // debe coincidir con la duración de x-transition.opacity.duration.150ms del span numérico
                    }, 250); // debe coincidir con la duración de product-card-add-pill-leave-active
                }, 700);
            }, 500);
            return;
        }

        this.qty = next;
        this.loading = true;
        this.timer = setTimeout(() => {
            Livewire.dispatch('updateCartQuantity', { productId: this.quickAddCartId, qty: this.qty });
            setTimeout(() => {
                this.loading = false;
                if (this.pendingCollapse) {
                    this.expanded = false;
                    this.pendingCollapse = false;
                }
            }, 900);
        }, 500);
    }
}"
    x-init="
        $watch('expanded', (value) => {
            if (value) { circleHover = false; }
            $dispatch('cart-pill-toggle', { show: expanded || circleHover });
        });
        $watch('circleHover', () => $dispatch('cart-pill-toggle', { show: expanded || circleHover }));

        // Mantiene sincronizado este botón cuando el carrito cambia desde otro
        // lugar (drawer, VariantPicker, u otra instancia de esta misma card en
        // otra sección de la página) -- Livewire.dispatch() llega a estos 3
        // eventos como CustomEvent en window, con los mismos campos que ya usan
        // CartCounter/CartDrawer (productId, qty).
        //
        // Con hasMultipleVariants, event.detail.productId es el cartId REAL
        // con sufijo de variante (id-variante, ver VariantPicker::cartId() y
        // VariantPicker::addToCart(), que dispara 'updateCartQuantity' al
        // agregar desde el modal) -- nunca va a ser igual a quickAddCartId
        // (que para estos productos es solo el id plano, sin variante, ver el
        // bloque PHP de arriba). Por eso se compara por PREFIJO (id + guion)
        // en vez de igualdad exacta, y se acumula por variante en
        // variantQuantities en vez de pisar qty directo -- así una variante
        // que cambia no borra el conteo de las demás ya agregadas.
        window.addEventListener('addToCart', (event) => {
            if (hasMultipleVariants) {
                if (!event.detail.productId.startsWith(productId + '-')) return;
                if (suppressNextAdd) { suppressNextAdd = false; return; }
                variantQuantities[event.detail.productId] = (variantQuantities[event.detail.productId] || 0) + event.detail.qty;
                recalcQtyFromVariants();
                return;
            }
            if (event.detail.productId !== quickAddCartId) return;
            if (suppressNextAdd) { suppressNextAdd = false; return; }
            qty += event.detail.qty;
            hasQty = qty > 0;
        });

        window.addEventListener('updateCartQuantity', (event) => {
            if (hasMultipleVariants) {
                if (!event.detail.productId.startsWith(productId + '-')) return;
                variantQuantities[event.detail.productId] = event.detail.qty;
                recalcQtyFromVariants();
                return;
            }
            if (event.detail.productId !== quickAddCartId) return;
            qty = event.detail.qty;
            hasQty = qty > 0;
        });

        window.addEventListener('removeFromCart', (event) => {
            if (hasMultipleVariants) {
                if (!event.detail.productId.startsWith(productId + '-')) return;
                delete variantQuantities[event.detail.productId];
                recalcQtyFromVariants();
                expanded = false;
                loading = false;
                pendingCollapse = false;
                return;
            }
            if (event.detail.productId !== quickAddCartId) return;
            if (suppressNextRemove) { suppressNextRemove = false; return; }
            qty = 0;
            hasQty = false;
            expanded = false;
            loading = false;
            pendingCollapse = false;
        });
    ">
    {{-- Círculo: Default (+), Completed (cantidad), o -- solo con
         hasMultipleVariants y algo ya agregado -- "+" otra vez en hover
         (circleHover), como pista de "agregar otra presentación" sin
         desplegar el stepper (ver @mouseenter/@mouseleave del wrapper, más
         arriba, que ya no expande nada para estos productos). --}}
    <button type="button" x-show="!expanded" x-transition.opacity.scale.95.duration.250ms
        @click.prevent.stop="hasMultipleVariants ? openVariantPicker() : (qty === 0 ? addFirstTime() : reopen())"
        @mouseenter="circleHover = true" @mouseleave="circleHover = false"
        class="product-card-add-circle" style="width: {{ $favSize }}; height: {{ $favSize }};" title="{{ __('producto.add_to_cart') }}">
        <span x-show="!hasQty || (hasMultipleVariants && circleHover)" x-transition.opacity.duration.150ms>
            <span class="material-symbols-rounded material-symbols-filled" style="{{ $favIconSize }}">add</span>
        </span>
        <span x-show="hasQty && !(hasMultipleVariants && circleHover)" x-cloak x-transition.opacity.duration.150ms x-text="qty" style="font-size: {{ $addQtyFontSize }};"></span>
    </button>

    {{-- Pill: Active/Loading remove (qty=1, tacho) o decrement (qty>1, menos) --}}
    <div x-show="expanded" x-cloak
        x-transition:enter="product-card-add-pill-enter-active"
        x-transition:enter-start="product-card-add-pill-enter-from"
        x-transition:enter-end="product-card-add-pill-enter-to"
        x-transition:leave="product-card-add-pill-leave-active"
        x-transition:leave-start="product-card-add-pill-leave-from"
        x-transition:leave-end="product-card-add-pill-leave-to"
        style="display: none; height: {{ $favSize }}; width: {{ $addPillWidth }};" class="product-card-add-pill">
        <button type="button" class="product-card-add-side" style="width: {{ $addSideSize }}; height: {{ $addSideSize }};"
            :disabled="loading" @click.prevent.stop="changeQty(-1)">
            <span class="material-symbols-rounded material-symbols-filled" x-show="qty > 1" style="{{ $favIconSize }}">remove</span>
            <x-icon-trash x-show="qty <= 1" style="{{ $favIconSize }}" />
        </button>

        <span x-show="!loading" x-text="qty" class="product-card-add-qty" style="font-size: {{ $addQtyFontSize }};"></span>
        <span x-show="loading" x-cloak class="product-card-add-spinner"></span>

        {{-- :disabled="loading || qty >= maxQty": tope real (ver maxQty arriba) --
             mismo criterio que .cart-qty-pill-btn--maxed en /carrito/drawer, con su
             propia clase (--maxed) para diferenciar "tope real, permanente hasta que
             cambie el stock" (cursor not-allowed) del disabled transitorio de arriba
             mientras el request está en vuelo (cursor default, ver .product-card-add-side:disabled). --}}
        <button type="button" class="product-card-add-side" :class="{ 'product-card-add-side--maxed': qty >= maxQty }"
            style="width: {{ $addSideSize }}; height: {{ $addSideSize }};"
            :disabled="loading || qty >= maxQty" @click.prevent.stop="changeQty(1)">
            <span class="material-symbols-rounded material-symbols-filled" style="{{ $favIconSize }}">add</span>
        </button>
    </div>
</div>
