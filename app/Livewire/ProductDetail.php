<?php

namespace App\Livewire;

use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ShippingFreeRule;
use App\Models\ShippingZone;
use App\Support\Ubigeo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Attributes\Layout;

class ProductDetail extends Component
{
    public Product $product;
    public $selectedVariant = null;
    public $currentPrice;
    public $currentOriginalPrice = null;
    public $currentHasDiscount = false;
    public $quantity = 1;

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

        if ($product->hasVariants()) {
            if (count($product->variants) === 1) {
                // Una sola presentación: no hay nada que elegir, se autoselecciona.
                $this->selectVariant($product->variants[0]['name']);
            } else {
                // No preseleccionamos presentación: se muestra "Desde" hasta que el usuario elija una.
                $this->selectedVariant = null;
                $this->currentPrice = null;
            }
        } else {
            $info = $product->basePriceInfo();
            $this->currentPrice = $info['effective'];
            $this->currentOriginalPrice = $info['has_discount'] ? $info['original'] : null;
            $this->currentHasDiscount = $info['has_discount'];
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
            qty: (int)$this->quantity,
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
            $this->cartQuantities[$cartItemId] = ($this->cartQuantities[$cartItemId] ?? 0) + (int) $this->quantity;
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
