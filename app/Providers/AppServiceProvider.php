<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use App\Models\Category;
use App\Models\Order;
use App\Observers\OrderObserver;
use App\Services\ProductService;
use Spatie\Translatable\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function boot(): void
    {
        // Fallback para que route('tienda'), route('cart.index'), etc. resuelvan aun
        // fuera de una request HTTP real (Livewire::test(), comandos artisan, colas) --
        // ahí SetLocale nunca corre para fijar el parámetro {locale}. En una request
        // real, SetLocale pisa este default con el locale de la URL actual.
        URL::defaults(['locale' => config('app.locale')]);

        // Contenido traducible de modelos (Product::name/description, ver
        // HasTranslations) -- si un producto no tiene traducción al inglés
        // todavía, mostrar el español en vez de un campo vacío. Español es el
        // idioma fuente: todo producto se crea ahí primero.
        //
        // A propósito NO se toca config('app.fallback_locale') (eso también
        // cambiaría el fallback de los __() de la UI estática, un alcance
        // mayor al pedido acá) -- este fallback vive aislado en el singleton
        // de spatie/laravel-translatable, solo para contenido de BD.
        app(Translatable::class)->fallback(fallbackLocale: 'es');

        // Antes esto corría en cada boot() de la app -- es decir, en CADA request,
        // incluyendo cada llamada AJAX de Livewire (irAlCheckout, completeOnboarding, etc.)
        // y hasta en `php artisan migrate` (falla en una BD nueva: consulta "categories"
        // antes de que la migración la cree). View::composer() solo dispara la consulta
        // cuando la vista que realmente usa estas variables se va a renderizar.
        View::composer(['layouts.app', 'livewire.tienda'], function ($view) {
            $view->with('categories', Category::all());
        });

        // "Favoritos de la semana" del panel de Categorías -- ver ProductService::getWeeklyFavorites()
        View::composer('layouts.app', function ($view) {
            $view->with('weeklyFavorites', ProductService::getWeeklyFavorites());
        });

        // Mantiene el stock sincronizado con cancelaciones/reactivaciones/borrados
        // de pedidos -- el descuento inicial al crear el pedido NO pasa por acá,
        // ver Checkout::guardarPedido() (StockService::sellForOrder llamado ahí
        // mismo, dentro de la misma transacción que crea el Order).
        Order::observe(OrderObserver::class);
    }
}
