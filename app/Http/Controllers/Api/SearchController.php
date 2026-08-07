<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Búsqueda en tiempo real para el buscador del navbar (ver
     * public/js/search-bar.js). El dropdown de sugerencias solo MUESTRA el
     * nombre del producto -- pero la respuesta sigue trayendo image_url/
     * price/price_from igual: si el usuario clickea un resultado,
     * selectProduct() lo guarda en "vistos recientemente" (ver
     * continueShoppingItems() en search-bar.js), y esa tarjeta sí necesita
     * imagen. Sacar esos campos de acá rompía silenciosamente esa tarjeta
     * (image_url quedaba undefined) -- no achicar este payload de nuevo sin
     * revisar saveRecent() primero. Construida 100% a partir del
     * documento indexado en Meilisearch (Product::toSearchableArray()) --
     * ->raw() en vez de ->paginate(), a propósito: paginate() rehidrata cada
     * resultado como modelo Eloquent (una consulta extra a la BD), y para un
     * dropdown que se dispara en cada tecla eso es trabajo de más. El costo
     * es que el nombre mostrado puede quedar un save() desactualizado frente
     * a la BD -- aceptable para sugerencias, no para la página de producto
     * (esa sigue viniendo de la BD real).
     *
     * La tolerancia a errores de tipeo la resuelve Meilisearch solo (ver
     * config/scout.php) -- no hay lógica de fuzzy-matching acá.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'locale' => ['sometimes', 'in:es,en'],
        ]);

        $locale = $validated['locale'] ?? 'es';
        // (int) explícito: 'integer' en validate() solo valida el formato,
        // no castea -- los query params siempre llegan como string, y
        // Meilisearch rechaza "6" como hitsPerPage/page (quiere un int real).
        $perPage = (int) ($validated['per_page'] ?? 6);
        $page = (int) ($validated['page'] ?? 1);

        $raw = Product::search($validated['q'])
            ->take($perPage)
            ->options([
                'page' => $page,
                // El dropdown solo muestra el nombre (ver search-dropdown.blade.php),
                // con la porción que matcheó la búsqueda resaltada en negrita --
                // igual que las sugerencias de Amazon. Meilisearch calcula el
                // resaltado solo, no hay lógica de texto a mano acá.
                'attributesToHighlight' => ['name', 'name_en'],
                'highlightPreTag' => '<mark>',
                'highlightPostTag' => '</mark>',
            ])
            ->raw();

        $hits = collect($raw['hits'] ?? []);
        $total = $raw['totalHits'] ?? $raw['estimatedTotalHits'] ?? $hits->count();

        $data = $hits->map(function (array $hit) use ($locale) {
            // Fallback a "es" si falta la traducción en inglés -- mismo
            // criterio que Translatable::fallback('es') en AppServiceProvider,
            // aplicado a mano porque acá trabajamos con el array crudo del
            // índice, no con el modelo (que ya resuelve esto solo).
            $hasEnglish = $locale === 'en' && filled($hit['name_en'] ?? null);
            $field = $hasEnglish ? 'name_en' : 'name';
            $formatted = $hit['_formatted'] ?? [];

            return [
                'id' => $hit['id'],
                'name' => $hit[$field],
                'highlight' => $formatted[$field] ?? $hit[$field],
                'slug' => $hit['slug'],
                'price' => $hit['price'],
                'price_from' => $hit['price_from'],
                'image_url' => $hit['image_url'],
                'url' => route('product.show', ['locale' => $locale, 'product' => $hit['slug']]),
            ];
        })->values();

        return response()->json([
            'query' => $validated['q'],
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'data' => $data,
        ]);
    }
}
