<?php

namespace App\Livewire;

use App\Models\Product;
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

    public function mount(Product $product)
    {
        $this->product = $product;
        $this->product->load(['principalBadges', 'secundarioBadges']);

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
