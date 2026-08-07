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
        $query = Product::query()->where('is_active', true)->with(['principalBadges', 'secundarioBadges']);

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
