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

    public function setCategoria($categoriaId = null)
    {
        $this->categoria = $categoriaId;
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $query = Product::query()->where('is_active', true)->with(['principalBadges', 'secundarioBadges']);

        if ($this->categoria) {
            $query->where('category_id', $this->categoria);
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
