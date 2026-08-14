<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use App\Models\Category;
use App\Models\Order;
use App\Observers\OrderObserver;
use App\Services\ProductService;
use Filament\Infolists\Infolist;
use Filament\Tables\Table;
use Livewire\Livewire;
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

        // "defer" en el <script> de @livewireScripts (layouts/app.blade.php) --
        // mismo motivo que el resto de scripts del layout que ya lo llevan: sin
        // esto, livewire.js bloqueaba el parser hasta terminar de descargarse
        // (síncrono, al final del body), y en una conexión lenta wire:click no
        // respondía todavía cuando el usuario ya podía ver e interactuar con la
        // página. Con "defer" se descarga en paralelo con el resto de assets y
        // se ejecuta justo antes de DOMContentLoaded -- Livewire ya está pensado
        // para arrancar en ese momento, no hace falta que sea el primer script
        // síncrono del documento.
        Livewire::useScriptTagAttributes(['defer' => true]);

        // Las columnas ->money()/->numeric() de las tablas de Filament formatean
        // usando el locale de la app (config('app.locale') = 'es') cuando no se
        // pasa un $locale explícito -- con locale "es", "1234.5" se muestra como
        // "1.234,50 PEN" (coma decimal, sin símbolo S/). El negocio pidió punto
        // decimal siempre (10.50, no 10,50). Probé "en" primero, pero ese locale
        // tampoco conoce el símbolo de soles y muestra el código "PEN" en vez de
        // "S/" (typo doble con el ->prefix('S/ ') manual que ya tenía la columna
        // de precio de ProductResource). "es_PE" (español de Perú) es el único
        // que da los tres a la vez: punto decimal, coma de miles y símbolo S/
        // correcto. No se toca config('app.locale') (afectaría traducciones de
        // la UI, un alcance mayor); se pisa solo el locale de formato numérico
        // de Filament con este default estático. Table y Infolist tienen cada
        // uno su propio static ->money()/->numeric() (ProductResource/ShippingZone
        // usan columnas de tabla; el detalle de un pedido en OrderResource usa
        // TextEntry de infolist) -- hay que pisar los dos.
        Table::$defaultNumberLocale = 'es_PE';
        Infolist::$defaultNumberLocale = 'es_PE';
    }
}
