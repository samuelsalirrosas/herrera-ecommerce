<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;

class ProductService
{
    /**
     * "Favoritos de la semana" (panel de Categorías): cascada de prioridad,
     * cada nivel completa lo que falte del anterior sin repetir productos.
     * 1) Badge "Favorito". 2) Badge "Recomendado". 3) Más vendidos (order_items)
     * en los últimos 3 meses. 4) Fallback: catálogo general más reciente.
     */
    public static function getWeeklyFavorites(int $limit = 2): Collection
    {
        $favorites = collect();

        foreach (['Favorito', 'Recomendado'] as $badgeName) {
            $favorites = $favorites->merge(self::fillFromBadge($badgeName, $favorites, $limit));
        }

        if ($favorites->count() < $limit) {
            $favorites = $favorites->merge(self::fillFromTopSold($favorites, $limit));
        }

        if ($favorites->count() < $limit) {
            $favorites = $favorites->merge(self::fillFromCatalog($favorites, $limit));
        }

        return $favorites->take($limit)->values();
    }

    private static function fillFromBadge(string $badgeName, Collection $favorites, int $limit): Collection
    {
        if ($favorites->count() >= $limit) {
            return collect();
        }

        return Product::where('is_active', true)
            ->whereHas('principalBadges', fn ($q) => $q->where('name', $badgeName))
            ->whereNotIn('id', $favorites->pluck('id'))
            ->with(['principalBadges', 'secundarioBadges'])
            ->take($limit - $favorites->count())
            ->get();
    }

    private static function fillFromTopSold(Collection $favorites, int $limit): Collection
    {
        $needed = $limit - $favorites->count();

        $topSoldIds = OrderItem::where('created_at', '>=', now()->subMonths(3))
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->whereNotIn('product_id', $favorites->pluck('id'))
            ->selectRaw('product_id, SUM(quantity) as total_sold')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take($needed)
            ->pluck('product_id');

        if ($topSoldIds->isEmpty()) {
            return collect();
        }

        $products = Product::where('is_active', true)
            ->whereIn('id', $topSoldIds)
            ->with(['principalBadges', 'secundarioBadges'])
            ->get();

        return $products->sortBy(fn (Product $product) => $topSoldIds->search($product->id))->values();
    }

    private static function fillFromCatalog(Collection $favorites, int $limit): Collection
    {
        return Product::where('is_active', true)
            ->whereNotIn('id', $favorites->pluck('id'))
            ->with(['principalBadges', 'secundarioBadges'])
            ->latest()
            ->take($limit - $favorites->count())
            ->get();
    }
}
