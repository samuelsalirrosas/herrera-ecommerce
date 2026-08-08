<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

class Tienda extends Component
{
    #[Url(as: 'categoria')]
    public $categoria = null;

    #[Url(as: 'orden')]
    public $orden = 'relevantes';

    // Viene del historial de búsqueda del navbar (ver selectSearchTerm() en
    // public/js/search-bar.js) -- clic ahí redirige directo a /tienda?buscar=
    // en vez de mostrar resultados dentro del dropdown.
    #[Url(as: 'buscar')]
    public string $buscar = '';

    public function setCategoria($categoriaId = null)
    {
        $this->categoria = $categoriaId;
    }

    public function limpiarBusqueda(): void
    {
        $this->buscar = '';
    }

    #[Layout('layouts.app')]
    public function render()
    {
        // with('stocks') -- eager-load de TODAS las filas de stock del producto
        // (todo punto de venta × variante) en un par de queries para TODA la
        // grilla, en vez de una por card: alimenta Product::stockParaListado()
        // (suma en PHP) y, para productos CON variantes,
        // Product::todasLasVariantesSinStock() (agrupa por variant_name en PHP
        // -- necesita las filas individuales, no solo el total, para saber si
        // ALGUNA variante puntual todavía tiene stock aunque otras ya no). Esto
        // decide el badge automático "Agotado"/"Últimas unidades", la imagen en
        // grises y el botón circular deshabilitado (ver product-card.blade.php).
        // Mismo criterio que totalStock() (suma cruda, sin descontar reservas)
        // -- acá es solo señal de listado, no la validación dura que sí vive en
        // /carrito y Checkout. Antes esto era ->withSum('stocks','quantity')
        // (un solo entero agregado) -- no alcanzaba para el desglose por
        // variante que necesita la excepción de arriba, así que se reemplazó
        // por el eager-load completo.
        $query = Product::query()->where('is_active', true)
            ->with(['principalBadges', 'secundarioBadges', 'stocks']);

        if ($this->categoria) {
            $query->where('category_id', $this->categoria);
        }

        // Mismo motor (Meilisearch/Scout) que el buscador del navbar -- así
        // "cafe orgnico" (con typo) filtra acá igual que en las sugerencias
        // en vivo, en vez de un LIKE literal que no toleraría el error.
        // ->keys() trae solo los IDs (sin rehidratar modelos) porque acá
        // igual se re-consulta con category_id/con badges precargados.
        if (trim($this->buscar) !== '') {
            $query->whereIn('id', Product::search($this->buscar)->keys());
        }

        switch ($this->orden) {
            case 'precio_bajo':
                $query->orderBy('price', 'asc');
                break;
            case 'precio_alto':
                $query->orderBy('price', 'desc');
                break;
            case 'nuevos':
                $query->orderBy('created_at', 'desc');
                break;
            default:
                // 'relevantes': no existe columna is_featured en products todavía,
                // así que caemos al mismo orden por defecto (evita el error de columna).
                $query->orderBy('created_at', 'desc');
                break;
        }

        return view('livewire.tienda', [
            'products' => $query->get(),
            'categories' => Category::all(),
        ]);
    }
}
