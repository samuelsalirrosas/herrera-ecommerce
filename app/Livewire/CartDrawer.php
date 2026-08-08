<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\Inventory\StockService;
use App\Support\ShippingFreeRules\ShippingFreeRuleResolver;
use Livewire\Attributes\On;
use Livewire\Component;

// Panel lateral del carrito, montado una sola vez en layouts/app.blade.php
// (igual que AuthModal/VariantPicker). El abrir/cerrar es 100% Alpine (ver
// cart-drawer.blade.php) para que la animación de deslizamiento sea instantánea
// -- este componente solo se encarga de mantener $cartItems/$cartTotal al día.
// La lectura de session('cart') se duplica a propósito respecto a
// CartComponent::loadCart(): es el mismo patrón que ya usan CartComponent y
// CartCounter (ver nota en CLAUDE.md), cada uno con su propia copia,
// sincronizados entre sí vía los eventos addToCart/updateCartQuantity/removeFromCart.
class CartDrawer extends Component
{
    public $cartItems = [];
    public $cartTotal = 0;
    public $totalUnits = 0;

    // Suma de precios "de lista" (sin descuento) de todos los items -- para el
    // renglón "Subtotal" del footer. $discountTotal es simplemente la resta
    // contra $cartTotal (ya con descuento aplicado).
    public $originalTotal = 0;
    public $discountTotal = 0;

    // Misma fuente de verdad que CartComponent::envioGratisAplica y
    // Checkout::envioGratisPromoActiva (ver ShippingFreeRuleResolver).
    public bool $envioGratisAplica = false;

    // Tope real de cada línea (cart_id => unidades disponibles), mismo chequeo
    // SUAVE que CartComponent::$stockIssues (StockService::availableQuantity(),
    // excluyendo el hold de esta propia sesión) pero simplificado: acá no hace
    // falta todo el mecanismo de 'out'/'partial' con autoajuste ni la sección
    // "No disponibles" -- el drawer no es donde se resuelve un carrito sin
    // stock (para eso está /carrito), solo necesita saber hasta dónde puede
    // llegar el "+" de <x-cart-qty-pill> para no dejarlo pedir de más. Se
    // reusa tal cual en updateQuantity() como respaldo server-side del
    // :disabled nativo del botón.
    public array $stockCaps = [];

    public function mount()
    {
        $this->loadCart();
    }

    public function loadCart()
    {
        $sessionCart = session()->get('cart', []);
        $this->cartItems = [];
        $this->cartTotal = 0;
        $this->totalUnits = 0;
        $this->originalTotal = 0;
        $this->stockCaps = [];
        // Solo para el resolver de envío gratis (ver abajo) -- no se manda a la vista.
        $shippingRuleItems = [];
        $stockService = app(StockService::class);

        foreach ($sessionCart as $cartId => $data) {
            $parts = explode('-', $cartId, 2);
            $productId = $parts[0];
            $variantNameSinEspacios = $parts[1] ?? null;

            $product = Product::with('secundarioBadges')->find($productId);

            if (! $product) {
                continue;
            }

            $displayVariant = null;
            $matchedVariant = null;

            if ($variantNameSinEspacios && $product->variants) {
                foreach ($product->variants as $variant) {
                    if (str_replace(' ', '', $variant['name']) === $variantNameSinEspacios) {
                        $matchedVariant = $variant;
                        $displayVariant = $variant['name'];
                        break;
                    }
                }
            }

            if ($product->hasVariants() && ! $matchedVariant) {
                if (count($product->variants) === 1) {
                    $matchedVariant = $product->variants[0];
                    $displayVariant = $matchedVariant['name'];
                } else {
                    // Item huérfano (variante renombrada/eliminada desde que se agregó):
                    // se omite en silencio -- CartComponent ya avisa de esto con
                    // $orphanNotice cuando el usuario entra a /carrito.
                    continue;
                }
            }

            $priceDetails = $matchedVariant
                ? $product->variantPriceInfo($matchedVariant)
                : $product->basePriceInfo();
            $price = $priceDetails['effective'];

            $qty = (int) ($data['qty'] ?? 1);
            $subtotal = $price * $qty;
            $originalSubtotal = $priceDetails['has_discount'] ? $priceDetails['original'] * $qty : $subtotal;
            $this->cartTotal += $subtotal;
            $this->originalTotal += $originalSubtotal;
            $this->totalUnits += $qty;

            // excludeReservationToken = session()->getId(): mismo motivo que
            // CartComponent::loadCart() -- si el cliente ya pasó por "Ir a
            // pagar" (hold de su propia sesión activo sobre este producto),
            // ese hold no debe restarse contra sí mismo.
            $this->stockCaps[$cartId] = $stockService->availableQuantity($product, $displayVariant, null, session()->getId());

            $this->cartItems[] = [
                'cart_id' => $cartId,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->image ? 'storage/' . $product->image : 'images/producto-cafe.png',
                'variant' => $displayVariant,
                'price' => $price,
                'qty' => $qty,
                'subtotal' => $subtotal,
                // Subtotal "de lista" (sin descuento) para el tachado -- null si no
                // hay descuento, mismo criterio que CartComponent::loadCart().
                'original_subtotal' => $priceDetails['has_discount'] ? $originalSubtotal : null,
            ];

            $shippingRuleItems[] = ['tiene_envio_gratis' => $product->tieneEnvioGratis()];
        }

        $this->discountTotal = $this->originalTotal - $this->cartTotal;
        $this->envioGratisAplica = ShippingFreeRuleResolver::envioGratisAplica($shippingRuleItems, $this->cartTotal);
    }

    public function updateQuantity($cartId, $action)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$cartId])) {
            if ($action === 'increase') {
                // Respaldo server-side del :disabled nativo de <x-cart-qty-pill>
                // (ver $stockCaps arriba) -- mismo criterio que
                // CartComponent::updateQuantity(), por si igual llega un
                // wire:click con el botón "debería" estar deshabilitado.
                $cap = $this->stockCaps[$cartId] ?? null;
                if ($cap !== null && $cart[$cartId]['qty'] >= $cap) {
                    return;
                }

                $cart[$cartId]['qty']++;
            } elseif ($action === 'decrease' && $cart[$cartId]['qty'] > 1) {
                $cart[$cartId]['qty']--;
            }

            session()->put('cart', $cart);

            $this->dispatch('updateCartQuantity', productId: $cartId, qty: $cart[$cartId]['qty']);
            $this->loadCart();
        }
    }

    public function removeItem($cartId)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$cartId])) {
            unset($cart[$cartId]);
            session()->put('cart', $cart);

            $this->dispatch('removeFromCart', productId: $cartId);
            $this->loadCart();
        }
    }

    // Vacía el carrito de una sola vez. Reusa el evento "removeFromCart" ya
    // sincronizado (uno por cada item que había) en vez de inventar un evento
    // nuevo -- así CartCounter/CartComponent/los botones circulares de /tienda
    // se actualizan exactamente igual que si el usuario los hubiera quitado
    // uno por uno.
    public function clearCart()
    {
        $cart = session()->get('cart', []);
        session()->forget('cart');

        foreach (array_keys($cart) as $cartId) {
            $this->dispatch('removeFromCart', productId: $cartId);
        }

        $this->loadCart();
    }

    #[On('addToCart')]
    #[On('updateCartQuantity')]
    #[On('removeFromCart')]
    #[On('cart-updated')]
    public function refreshCart()
    {
        $this->loadCart();
    }

    public function render()
    {
        return view('livewire.cart-drawer');
    }
}
