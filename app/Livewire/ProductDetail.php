<?php

namespace App\Livewire;

use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ShippingFreeRule;
use App\Models\ShippingZone;
use App\Services\Inventory\StockService;
use App\Support\Ubigeo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

class ProductDetail extends Component
{
    public Product $product;
    public $selectedVariant = null;
    public $currentPrice;
    public $currentOriginalPrice = null;
    public $currentHasDiscount = false;
    public $quantity = 1;

    // Chequeo de stock de la presentación ACTUALMENTE elegida (o del producto
    // sin variantes) -- mismo chequeo "suave" que ya usa CartComponent::loadCart()
    // (StockService::availableQuantity(), excluyendo el hold de esta propia
    // sesión), no Product::isOutOfStock()/stockParaListado(): esos dos son para
    // el listado de /tienda, donde todavía no hay una variante puntual elegida
    // (suman TODAS las presentaciones) y no descuentan reservas activas -- acá,
    // con una presentación ya resuelta, availableQuantity() da el número real
    // de ESA línea, reserva de otras sesiones incluida. Se recalcula en
    // refreshStock(), llamado desde mount()/selectVariant()/addToCart().
    public int $availableQty = 0;
    public bool $isOutOfStock = false;

    // "Pocas unidades": tiene stock (isOutOfStock ya cubre el caso 0) pero
    // por debajo de Product::LOW_STOCK_THRESHOLD -- mismo umbral que /tienda,
    // mismo criterio "de la presentación actual", no del producto agregado.
    // Gatea el badge "Últimas unidades" del detalle (ver
    // Product::principalBadgesParaListado()) -- nunca bloquea nada por sí
    // solo, "Agregar al carrito" sigue activo en este caso.
    public bool $isLowStock = false;

    // Stock de CADA variante del producto (name => unidades disponibles),
    // para pintar el estado "Agotado" en cada tarjeta de la grilla de
    // presentaciones (ver product-buybox-core.blade.php) -- independiente de
    // $availableQty/$isOutOfStock (que son solo de la variante ELEGIDA).
    // Se calcula UNA vez en mount() (ver refreshStockPorVariante()): las
    // demás presentaciones no cambian de stock solo porque el cliente elige
    // otra, así que no hace falta recalcular esto en cada selectVariant()
    // -- a diferencia de refreshStock(), que sí se recalcula fresco en cada
    // acción (elegir presentación, agregar al carrito) porque ESE valor sí
    // gatea de verdad la compra.
    public array $stockPorVariante = [];

    // Cuánto de CADA presentación puntual ya hay en el carrito (session('cart'),
    // ver CLAUDE.md) -- keyed por el mismo cart_id "{id}-{variante sin espacios}"
    // que usan ProductDetail::addToCart()/VariantPicker::cartId(). Se muestra
    // como badge en cada tarjeta de presentación (ver product-buybox-core.blade.php),
    // mismo criterio que "qtyInCart" en Product::quickViewPayload() (usado por el
    // modal de vista rápida) -- pero acá no hace falta ese método porque este
    // componente ya vive en una request normal (no en el payload de un evento de
    // window), así que se lee session('cart') directo en mount().
    public array $cartQuantities = [];

    // Calculadora de costo de envío del modal "¿A dónde lo enviamos?" -- misma
    // jerarquía departamento/provincia/distrito (por nombre) que usa el Repeater
    // de ShippingZoneResource en Filament, para que ambos lados busquen igual.
    public array $modalDepartamentos = [];
    public array $modalProvincias = [];
    public array $modalDistritos = [];
    public ?string $modalDepartamento = null;
    public ?string $modalProvincia = null;
    public ?string $modalDistrito = null;
    public ?ShippingZone $modalShippingZone = null;

    // Modal "Selecciona una sede" (retiro en tienda) -- puntos reales del mismo
    // módulo PickupPointResource de Filament, ya no la lista inventada del JS.
    public Collection $pickupPoints;
    public ?PickupPoint $selectedPickupPoint = null;

    // Banner "Envío gratis" de la sección de envío -- monto de la regla global
    // `min_order_amount` activa (ver ShippingFreeRule/ShippingFreeRuleResolver),
    // usado solo como fallback cuando el producto en sí no trae envío gratis
    // (Product::tieneEnvioGratis()). Null si no hay ninguna regla de ese tipo activa.
    public ?float $freeShippingThreshold = null;

    public function mount(Product $product)
    {
        $this->product = $product;
        $this->product->load(['principalBadges', 'secundarioBadges']);
        $this->modalDepartamentos = Ubigeo::departamentos();
        $this->pickupPoints = PickupPoint::where('active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $minOrderRule = ShippingFreeRule::where('type', 'min_order_amount')
            ->where('active', true)
            ->first();
        $this->freeShippingThreshold = $minOrderRule ? (float) $minOrderRule->value : null;

        foreach (session('cart', []) as $cartKey => $item) {
            if (is_string($cartKey) && str_starts_with($cartKey, $product->id . '-')) {
                $this->cartQuantities[$cartKey] = (int) ($item['qty'] ?? 0);
            }
        }

        $this->refreshStockPorVariante();

        if ($product->hasVariants()) {
            if (count($product->variants) === 1) {
                // Una sola presentación: no hay nada que elegir, se autoselecciona.
                $this->selectVariant($product->variants[0]['name']);
            } else {
                // No preseleccionamos presentación: se muestra "Desde" hasta que el usuario elija una.
                $this->selectedVariant = null;
                $this->currentPrice = null;
                $this->refreshStock();
            }
        } else {
            $info = $product->basePriceInfo();
            $this->currentPrice = $info['effective'];
            $this->currentOriginalPrice = $info['has_discount'] ? $info['original'] : null;
            $this->currentHasDiscount = $info['has_discount'];
            $this->refreshStock();
        }
    }

    /**
     * Stock disponible de CADA presentación (ver $stockPorVariante arriba) --
     * mismo chequeo "suave" que refreshStock() (StockService::availableQuantity(),
     * excluyendo el hold de esta propia sesión), una query por variante. Se
     * llama UNA sola vez desde mount(); nunca desde selectVariant(), esas
     * demás presentaciones no cambian de stock por elegir otra.
     */
    private function refreshStockPorVariante(): void
    {
        if (! $this->product->hasVariants()) {
            return;
        }

        $stockService = app(StockService::class);

        foreach ($this->product->variantNames() as $variantName) {
            $this->stockPorVariante[$variantName] = $stockService->availableQuantity(
                $this->product,
                $variantName,
                null,
                session()->getId()
            );
        }
    }

    /**
     * Mantiene $cartQuantities (badge de la esquina de cada tarjeta de
     * presentación) sincronizado en tiempo real cuando el carrito cambia
     * desde OTRO componente Livewire -- CartComponent/CartDrawer (stepper
     * +/-, "Quitar", "Vaciar carrito") o VariantPicker (agregar rápido de
     * una presentación de este mismo producto desde la grilla de
     * recomendados). Sin este listener, el número se quedaba pegado al
     * último valor optimista que puso addToCart() hasta un F5 -- addToCart()
     * solo sabe INCREMENTAR lo que ella misma acaba de agregar, nunca se
     * entera si el carrito bajó o se vació desde otro lado.
     *
     * Usa el payload del evento directo ($qty ya resuelto por quien lo
     * dispara), no una relectura de session('cart') -- evita depender del
     * orden en que Livewire procese los listeners de varios componentes
     * dentro de la misma request para saber quién ya escribió la sesión.
     *
     * $qty === null identifica al listener de "removeFromCart" (ese evento
     * no manda cantidad, ver CartComponent::removeItem()) -- "Vaciar
     * carrito" reusa ese mismo evento una vez por ítem (ver
     * CartComponent::clearCart()), así que este único método ya cubre
     * también "vaciar todo el carrito" sin código aparte.
     */
    #[On('updateCartQuantity')]
    #[On('removeFromCart')]
    public function onCartMutated($productId, $qty = null): void
    {
        if (! is_string($productId) || ! str_starts_with($productId, $this->product->id . '-')) {
            return;
        }

        if ($qty === null || (int) $qty <= 0) {
            unset($this->cartQuantities[$productId]);
        } else {
            $this->cartQuantities[$productId] = (int) $qty;
        }
    }

    public function selectVariant($name)
    {
        foreach ($this->product->variants as $variant) {
            if ($variant['name'] === $name) {
                $info = $this->product->variantPriceInfo($variant);
                $this->selectedVariant = $name;
                $this->currentPrice = $info['effective'];
                $this->currentOriginalPrice = $info['has_discount'] ? $info['original'] : null;
                $this->currentHasDiscount = $info['has_discount'];
                break;
            }
        }

        $this->refreshStock();
    }

    /**
     * Recalcula $availableQty/$isOutOfStock para la presentación actualmente
     * elegida (o el producto sin variantes) -- ver el comentario largo de
     * $availableQty arriba. También autoajusta $quantity hacia abajo si ya
     * pedía más de lo que en verdad hay disponible (mismo criterio que el
     * autoajuste de $stockIssues['partial'] en CartComponent::loadCart()):
     * el cliente pudo haber llegado a esta cantidad con más stock disponible
     * (otra presentación, o el mismo stock bajando mientras tenía la página
     * abierta) y el paso "+"/"-" de la vista no vuelve a chequear esto solo,
     * necesita un valor de partida ya correcto.
     */
    private function refreshStock(): void
    {
        if ($this->product->hasVariants() && !$this->selectedVariant) {
            // Sin presentación elegida todavía: no hay una línea de stock
            // puntual que consultar. "Agregar al carrito" ya queda bloqueado
            // por el @disabled existente (variante sin elegir, ver la vista)
            // sin importar esto -- el selector de cantidad se deja libre para
            // que el cliente pueda jugar con el número mientras decide.
            $this->availableQty = PHP_INT_MAX;
            $this->isOutOfStock = false;
            $this->isLowStock = false;

            return;
        }

        $this->availableQty = app(StockService::class)->availableQuantity(
            $this->product,
            $this->selectedVariant,
            null,
            session()->getId()
        );
        $this->isOutOfStock = $this->availableQty <= 0;
        $this->isLowStock = ! $this->isOutOfStock && $this->availableQty < Product::LOW_STOCK_THRESHOLD;

        if ($this->availableQty > 0 && $this->quantity > $this->availableQty) {
            $this->quantity = $this->availableQty;
        }
    }

    public function updatedModalDepartamento($value)
    {
        $this->modalProvincia = null;
        $this->modalDistrito = null;
        $this->modalProvincias = Ubigeo::provinciasDeNombre($value);
        $this->modalDistritos = [];
        $this->modalShippingZone = null;
    }

    public function updatedModalProvincia($value)
    {
        $this->modalDistrito = null;
        $this->modalDistritos = Ubigeo::distritosDeNombre($value, $this->modalDepartamento);
        $this->modalShippingZone = null;
    }

    public function updatedModalDistrito($value)
    {
        $this->modalShippingZone = $value
            ? ShippingZone::resolverPara($this->modalDepartamento, $this->modalProvincia, $value)
            : null;
    }

    public function selectPickupPoint($pickupPointId)
    {
        $this->selectedPickupPoint = $this->pickupPoints->firstWhere('id', (int) $pickupPointId);
    }

    public function addToCart()
    {
        if ($this->product->hasVariants() && !$this->selectedVariant) {
            return;
        }

        // Respaldo server-side del @disabled del botón y del tope del
        // selector de cantidad (ver refreshStock()) -- por si igual llega un
        // wire:click con el botón "debería" estar deshabilitado (DevTools,
        // estado de Alpine desfasado). Se recalcula fresco acá, no se confía
        // en el valor que ya tenía el componente: el stock pudo bajar
        // mientras el cliente tenía la página abierta.
        $this->refreshStock();

        if ($this->isOutOfStock) {
            return;
        }

        $qty = min((int) $this->quantity, $this->availableQty);

        $cartItemId = $this->selectedVariant
            ? $this->product->id . '-' . str_replace(' ', '', $this->selectedVariant)
            : $this->product->id;

        // dispatchId único por clic (no por instancia): deja que CartCounter
        // descarte la segunda aplicación cuando sus 2 instancias montadas
        // (topbar mobile/desktop) reciben este mismo evento -- ver nota en
        // CartCounter::add().
        $this->dispatch(
            'addToCart',
            productId: $cartItemId,
            qty: $qty,
            dispatchId: (string) Str::uuid()
        );

        $this->dispatch('cart-updated');

        // "cartQuantities" (badge de cada tarjeta de presentación) se actualiza
        // acá mismo, optimista -- el "addToCart" de arriba recién muta
        // session('cart') en la request APARTE de CartCounter (ver su
        // #[On('addToCart')]), que esta misma instancia de ProductDetail no
        // vuelve a escuchar. Sumar acá directo evita esperar ese roundtrip para
        // que el badge refleje lo que el usuario recién agregó.
        if ($this->product->hasVariants()) {
            $this->cartQuantities[$cartItemId] = ($this->cartQuantities[$cartItemId] ?? 0) + $qty;
        }
    }

    #[Layout('layouts.app')]
    public function render()
    {
        // 1. Consultamos los productos recomendados
        $recommendedProducts = Product::where('id', '!=', $this->product->id) // Excluir el producto actual
            ->where('is_active', true)
            // ->where('category_id', $this->product->category_id) // Opcional: Misma categoría
            ->with(['principalBadges', 'secundarioBadges'])
            ->inRandomOrder() // Los mostramos al azar
            ->take(10) // Tomamos 10 productos
            ->get();

        // 2. Los enviamos a la vista
        return view('livewire.product-detail', [
            'recommendedProducts' => $recommendedProducts
        ]);
    }
}
