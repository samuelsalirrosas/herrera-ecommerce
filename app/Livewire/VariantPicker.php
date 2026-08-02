<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Selector de presentación para productos con 2+ variantes, abierto desde el
 * botón circular de "agregar rápido" (product-add-circle.blade.php) en /tienda,
 * sliders y el panel de Categorías. Ese botón nunca supo manejar variantes, así
 * que para productos con una sola presentación (o ninguna) sigue agregando
 * directo -- esto solo cubre el caso ambiguo de 2+ presentaciones, donde no se
 * puede asumir cuál quiso el usuario.
 *
 * Montado una sola vez en el layout (igual que <livewire:auth-modal />), y
 * abierto desde cualquier card vía el evento "open-variant-picker".
 */
class VariantPicker extends Component
{
    public bool $show = false;
    public ?Product $product = null;
    public ?string $selectedVariant = null;
    public $currentPrice = null;
    public $currentOriginalPrice = null;
    public $currentHasDiscount = false;
    public $quantity = 1;

    #[On('open-variant-picker')]
    public function open($productId): void
    {
        $this->product = Product::with(['principalBadges', 'secundarioBadges'])->find($productId);
        $this->selectedVariant = null;
        $this->currentPrice = null;
        $this->currentOriginalPrice = null;
        $this->currentHasDiscount = false;
        $this->quantity = 1;
        $this->show = (bool) $this->product;
    }

    // Misma lógica que ProductDetail::selectVariant() -- el precio mostrado en
    // el buy box (pd-price-block) sigue a la variante elegida, no al agregado
    // "Desde" del catálogo.
    public function selectVariant(string $name): void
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

    public function close(): void
    {
        $this->show = false;
    }

    public function addToCart(): void
    {
        if (! $this->product || ! $this->selectedVariant) {
            return;
        }

        $newQty = $this->mergeIntoSessionCart($this->cartId(), (int) $this->quantity);

        // Reusa el listener ya existente de CartCounter (fija la cantidad, no la
        // suma) solo para forzar su re-render con el total correcto -- la propia
        // mutación del carrito ya quedó hecha arriba, síncrona, en esta misma
        // request. No usamos el evento "addToCart" acá para no sumarla dos veces.
        $this->dispatch('updateCartQuantity', productId: $this->cartId(), qty: $newQty);
        $this->close();
    }

    public function buyNow(): void
    {
        if (! $this->product || ! $this->selectedVariant) {
            return;
        }

        $this->mergeIntoSessionCart($this->cartId(), (int) $this->quantity);
        $this->redirect(route('cart.index'));
    }

    // Mismo formato que ProductDetail::addToCart() -- "{id}-{variante sin espacios}".
    private function cartId(): string
    {
        return $this->product->id . '-' . str_replace(' ', '', $this->selectedVariant);
    }

    /**
     * Suma la cantidad al carrito en sesión de forma síncrona, en la misma
     * request que dispara la acción -- a diferencia de despachar "addToCart" y
     * confiar en que CartCounter (otro componente Livewire) lo procese en una
     * request aparte. Ese enfoque fire-and-forget dejaba una carrera real:
     * buyNow() hace redirect() apenas responde esta request, y el redirect del
     * navegador podía ganarle a la request de CartCounter, dejando el carrito
     * sin el ítem recién agregado (o sumándolo tarde, después de que /carrito ya
     * había cargado). Escribir la sesión acá mismo lo vuelve atómico: para
     * cuando el redirect ocurre, el carrito ya quedó guardado.
     */
    private function mergeIntoSessionCart(string $cartId, int $qty): int
    {
        $cart = session()->get('cart', []);
        $newQty = ($cart[$cartId]['qty'] ?? 0) + $qty;
        $cart[$cartId] = ['id' => $cartId, 'qty' => $newQty];
        session()->put('cart', $cart);

        return $newQty;
    }

    public function render()
    {
        return view('livewire.variant-picker');
    }
}
