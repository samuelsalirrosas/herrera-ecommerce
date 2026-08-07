<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class CartPreviewController extends Controller
{
    /**
     * Productos del carrito de la sesión actual, para la fila "Seguir
     * comprando" del zero-state del buscador (ver search-dropdown.blade.php
     * y searchBar() en public/js/search-bar.js). El carrito vive 100% en
     * session('cart') -- ver CLAUDE.md -- no hay tabla en BD que consultar.
     *
     * Resolución de variante simplificada respecto a CartComponent::loadCart():
     * esto es solo una vista previa de lectura para el dropdown, así que un
     * ítem huérfano (variante renombrada/eliminada) simplemente se omite en
     * vez de limpiarse de la sesión -- esa limpieza real la sigue haciendo
     * CartComponent cuando el usuario visita /carrito.
     */
    public function index(): JsonResponse
    {
        $sessionCart = session()->get('cart', []);

        if (empty($sessionCart)) {
            return response()->json(['data' => []]);
        }

        $productIds = collect(array_keys($sessionCart))
            ->map(fn ($cartId) => explode('-', $cartId, 2)[0])
            ->unique()
            ->values();

        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $locale = app()->getLocale();

        $data = collect($sessionCart)
            ->map(function (array $item, string $cartId) use ($products, $locale) {
                $productId = explode('-', $cartId, 2)[0];
                $product = $products->get($productId);

                if (! $product) {
                    return null;
                }

                $image = $product->image
                    ?: (is_array($product->images) ? ($product->images[0] ?? null) : null);

                $priceInfo = $product->catalogPriceInfo();

                return [
                    'id' => $product->id,
                    'name' => $product->getTranslation('name', $locale),
                    'slug' => $product->slug,
                    'qty' => (int) ($item['qty'] ?? 1),
                    'price' => $priceInfo['price'],
                    'price_from' => $priceInfo['from'],
                    'image_url' => $image ? asset('storage/' . $image) : asset('images/producto-cafe.png'),
                    'url' => route('product.show', ['locale' => $locale, 'product' => $product->slug]),
                ];
            })
            ->filter()
            // Últimos agregados primero -- coincide con cómo se ve "seguir
            // comprando" en Amazon (lo más reciente al frente).
            ->reverse()
            ->values();

        return response()->json(['data' => $data]);
    }
}
