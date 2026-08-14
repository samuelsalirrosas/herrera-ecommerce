<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

class Tienda extends Component
{
    private const PER_PAGE = 8;

    #[Url(as: 'categoria')]
    public $categoria = null;

    #[Url(as: 'orden')]
    public $orden = 'relevantes';

    // Viene del historial de búsqueda del navbar (ver selectSearchTerm() en
    // public/js/search-bar.js) -- clic ahí redirige directo a /tienda?buscar=
    // en vez de mostrar resultados dentro del dropdown.
    #[Url(as: 'buscar')]
    public string $buscar = '';

    // Cuántos productos trae la query (ver render(), ->take($this->perPage))
    // -- SIN #[Url]: a propósito, cada navegación/full-page-load a /tienda
    // arranca de nuevo en la primera tanda de 8, nunca se queda "pegado" en
    // una cantidad grande de una visita anterior. cargarMas() la suma de a
    // self::PER_PAGE; cualquier cambio de filtro (categoría/orden/búsqueda)
    // la resetea -- ver setCategoria(), updatedOrden(), updatedBuscar().
    public int $perPage = self::PER_PAGE;

    public function setCategoria($categoriaId = null)
    {
        $this->categoria = $categoriaId;
        $this->perPage = self::PER_PAGE;
    }

    public function limpiarBusqueda(): void
    {
        $this->buscar = '';
        $this->perPage = self::PER_PAGE;
    }

    // Hook automático de Livewire (updated{PropiedadEnCamelCase}) -- se
    // dispara solo cuando "orden" cambia por el propio binding reactivo del
    // selector (@entangle($model).live en x-herrera-select), sin que haga
    // falta un wire:click a mano como en setCategoria().
    public function updatedOrden(): void
    {
        $this->perPage = self::PER_PAGE;
    }

    // Mismo motivo que updatedOrden() -- "buscar" hoy solo cambia vía URL
    // (navbar) o limpiarBusqueda() de arriba, pero si en el futuro se le
    // suma un wire:model reactivo en esta misma pantalla, ya queda cubierto
    // sin acordarse de tocar este método.
    public function updatedBuscar(): void
    {
        $this->perPage = self::PER_PAGE;
    }

    public function cargarMas(): void
    {
        $this->perPage += self::PER_PAGE;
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

        // clone() ANTES de aplicar take()/get(): la cuenta total de resultados que
        // matchean los filtros (sin importar cuántos se estén mostrando ya) es lo
        // que decide si "Cargar más" (ver tienda.blade.php) sigue apareciendo --
        // contar sobre la query YA limitada siempre daría <= perPage y el botón
        // desaparecería apenas se cargara la primera tanda, aunque quedaran más.
        $totalCount = (clone $query)->count();

        return view('livewire.tienda', [
            // ->take($this->perPage) en vez de paginate(): esto es "cargar más" (la
            // tanda ya mostrada se queda en pantalla, se le suma la próxima), no
            // paginación de páginas separadas -- por eso perPage crece de a
            // self::PER_PAGE en vez de cambiar un número de página.
            'products' => $query->take($this->perPage)->get(),
            'categories' => Category::all(),
            'hasMoreProducts' => $totalCount > $this->perPage,
        ]);
    }
}
