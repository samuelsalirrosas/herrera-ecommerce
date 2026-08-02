@props(['product', 'compact' => false])

@php
    $favSize = $compact ? '38px' : '42px';
    $favIconSize = $compact ? 'font-size: var(--icon-sm);' : '';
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
    $initialQty = (int) (session('cart')[$quickAddCartId]['qty'] ?? 0);
@endphp

{{-- Botón circular flotante de agregar/cantidad -- componente compartido: cualquier
     fix acá aplica automáticamente en todos los lugares que lo usan (card de
     /tienda, sliders, panel de Categorías). Reemplaza por completo al botón
     "Agregar" + stepper que vivía debajo de la foto. --}}
<div class="product-card-add" style="width: {{ $addPillWidth }}; height: {{ $favSize }};"
    @click.stop
    @mouseenter="if (qty > 0) { expanded = true; pendingCollapse = false }"
    @mouseleave="if (qty > 0) { if (loading) { pendingCollapse = true } else { expanded = false } }"
    x-data="{
    qty: {{ $initialQty }},
    hasQty: {{ $initialQty > 0 ? 'true' : 'false' }},
    expanded: false,
    loading: false,
    pendingCollapse: false,
    circleHover: false,
    timer: null,
    productId: @js($product->id),
    quickAddCartId: @js($quickAddCartId),
    hasMultipleVariants: {{ $hasMultipleVariants ? 'true' : 'false' }},
    // Evitan que el listener de window de más abajo vuelva a aplicar la propia
    // mutación que esta misma instancia ya hizo localmente (Livewire.dispatch()
    // llega también a esta instancia como evento de window, no solo a las demás).
    suppressNextAdd: false,
    suppressNextRemove: false,

    openVariantPicker() {
        Livewire.dispatch('open-variant-picker', { productId: this.productId });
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
        window.addEventListener('addToCart', (event) => {
            if (event.detail.productId !== quickAddCartId) return;
            if (suppressNextAdd) { suppressNextAdd = false; return; }
            qty += event.detail.qty;
            hasQty = qty > 0;
        });

        window.addEventListener('updateCartQuantity', (event) => {
            if (event.detail.productId !== quickAddCartId) return;
            qty = event.detail.qty;
            hasQty = qty > 0;
        });

        window.addEventListener('removeFromCart', (event) => {
            if (event.detail.productId !== quickAddCartId) return;
            if (suppressNextRemove) { suppressNextRemove = false; return; }
            qty = 0;
            hasQty = false;
            expanded = false;
            loading = false;
            pendingCollapse = false;
        });
    ">
    {{-- Círculo: Default (+) o Completed (cantidad) --}}
    <button type="button" x-show="!expanded" x-transition.opacity.scale.95.duration.250ms
        @click.prevent.stop="hasMultipleVariants ? openVariantPicker() : (qty === 0 ? addFirstTime() : reopen())"
        @mouseenter="circleHover = true" @mouseleave="circleHover = false"
        class="product-card-add-circle" style="width: {{ $favSize }}; height: {{ $favSize }};" title="{{ __('producto.add_to_cart') }}">
        <span x-show="!hasQty" x-transition.opacity.duration.150ms>
            <i class="fas fa-plus" style="{{ $favIconSize }}"></i>
        </span>
        <span x-show="hasQty" x-cloak x-transition.opacity.duration.150ms x-text="qty" style="font-size: {{ $addQtyFontSize }};"></span>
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
            <i class="fas fa-minus" x-show="qty > 1" style="{{ $favIconSize }}"></i>
            <x-icon-trash x-show="qty <= 1" style="{{ $favIconSize }}" />
        </button>

        <span x-show="!loading" x-text="qty" class="product-card-add-qty" style="font-size: {{ $addQtyFontSize }};"></span>
        <span x-show="loading" x-cloak class="product-card-add-spinner"></span>

        <button type="button" class="product-card-add-side" style="width: {{ $addSideSize }}; height: {{ $addSideSize }};"
            :disabled="loading" @click.prevent.stop="changeQty(1)">
            <i class="fas fa-plus" style="{{ $favIconSize }}"></i>
        </button>
    </div>
</div>
