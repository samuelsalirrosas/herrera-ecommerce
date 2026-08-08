<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\Inventory\StockService;
use Livewire\Component;

/**
 * Selector de presentación para productos con 2+ variantes, abierto desde el
 * botón circular de "agregar rápido" (product-add-circle.blade.php) en /tienda,
 * sliders y el panel de Categorías. Ese botón nunca supo manejar variantes, así
 * que para productos con una sola presentación (o ninguna) sigue agregando
 * directo -- esto solo cubre el caso ambiguo de 2+ presentaciones, donde no se
 * puede asumir cuál quiso el usuario.
 *
 * Montado una sola vez en el layout (igual que <livewire:auth-modal />).
 *
 * A diferencia de la versión anterior, este componente YA NO guarda el
 * producto/presentación elegida como estado de Livewire -- abrir el modal,
 * elegir presentación y ver el precio actualizado es 100% Alpine en
 * variant-picker.blade.php, usando el payload que product-add-circle.blade.php
 * ya manda en el evento de window "open-variant-picker" (ver
 * Product::quickViewPayload()). Eso evita un roundtrip al servidor solo para
 * ABRIR el modal -- antes, open($productId) volvía a consultar el producto
 * completo (con sus 2 relaciones de badges) en cada clic, aunque esos mismos
 * datos ya estaban en el HTML del grid.
 *
 * Lo único que sigue siendo Livewire de verdad son "addToCart"/"buyNow" --
 * mutan session('cart'), que es server-side por definición, no hay forma de
 * evitar ESE roundtrip en particular (ver mergeIntoSessionCart()).
 */
class VariantPicker extends Component
{
    /**
     * Igual que ProductDetail::addToCart()/selectVariant(), pero recibiendo la
     * presentación elegida como parámetro (viene de Alpine, no de una
     * propiedad ya validada por un selectVariant() previo) -- por eso se
     * revalida acá que "$variantName" sea de verdad una presentación real de
     * este producto antes de tocar el carrito, en vez de confiar ciegamente
     * en lo que mandó el cliente.
     */
    public function addToCart($productId, $variantName, $quantity = 1): array
    {
        $product = Product::find($productId);
        $variant = $this->variantValidado($product, $variantName);

        if (! $variant) {
            return ['ok' => false];
        }

        // Respaldo server-side del stock ya resuelto en Product::quickViewPayload()
        // (variant.outOfStock/available, ver variant-picker.blade.php) -- ese
        // payload viaja una sola vez al abrir el modal y puede quedar
        // desactualizado mientras el cliente lo tiene abierto (otra sesión
        // compró lo último, o esta misma ya lo reservó al pasar por
        // /carrito). Se recalcula fresco acá, mismo criterio "suave" que
        // ProductDetail::addToCart().
        $available = app(StockService::class)->availableQuantity($product, $variantName, null, session()->getId());

        if ($available <= 0) {
            return ['ok' => false];
        }

        $cartId = $this->cartId($product->id, $variantName);
        $newQty = $this->mergeIntoSessionCart($cartId, min($available, max(1, (int) $quantity)));

        // Reusa el listener ya existente de CartCounter/product-add-circle
        // (fija la cantidad, no la suma) solo para forzar su re-render con el
        // total correcto -- la propia mutación del carrito ya quedó hecha
        // arriba, síncrona, en esta misma request. No usamos el evento
        // "addToCart" acá para no sumarla dos veces.
        $this->dispatch('updateCartQuantity', productId: $cartId, qty: $newQty);

        return ['ok' => true];
    }

    public function buyNow($productId, $variantName, $quantity = 1)
    {
        $product = Product::find($productId);
        $variant = $this->variantValidado($product, $variantName);

        if (! $variant) {
            return;
        }

        // Mismo respaldo server-side que addToCart() -- ver ese comentario.
        $available = app(StockService::class)->availableQuantity($product, $variantName, null, session()->getId());

        if ($available <= 0) {
            return;
        }

        $this->mergeIntoSessionCart($this->cartId($product->id, $variantName), min($available, max(1, (int) $quantity)));

        return $this->redirect(route('cart.index'));
    }

    /** Null si el producto no existe o "$variantName" no es una presentación real suya. */
    private function variantValidado(?Product $product, string $variantName): ?array
    {
        if (! $product) {
            return null;
        }

        foreach ($product->variants ?? [] as $variant) {
            if ($variant['name'] === $variantName) {
                return $variant;
            }
        }

        return null;
    }

    // Mismo formato que ProductDetail::addToCart() -- "{id}-{variante sin espacios}".
    private function cartId(int $productId, string $variantName): string
    {
        return $productId . '-' . str_replace(' ', '', $variantName);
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
