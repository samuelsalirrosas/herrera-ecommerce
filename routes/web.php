<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\HomeSlide;
use App\Models\Category;
use App\Models\PickupPoint;
use App\Models\Story;
use App\Models\Testimonial;
use App\Livewire\ProductDetail;
use App\Livewire\Checkout;
use App\Http\Controllers\ReclamoController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Support\LocaleResolver;

Route::pattern('locale', 'es|en');

// Todas las rutas públicas del ecommerce viven bajo un prefijo de idioma
// (/es/..., /en/...). El middleware "setlocale" fija App::setLocale() y
// URL::defaults(['locale' => ...]) para esa request, así que cualquier
// route('tienda'), route('cart.index'), etc. en controllers/Livewire sigue
// funcionando sin pasar locale explícitamente.
Route::prefix('{locale}')->middleware('setlocale')->group(function () {
    // 1. Ruta para la Página de Inicio
    Route::get('/', function () {
        $products = Product::where('is_active', true)->with(['principalBadges', 'secundarioBadges'])->latest()->get();
        $homeSlides = HomeSlide::where('is_active', true)->orderBy('sort_order')->get();
        $homeCategories = Category::where('is_active', true)->where('is_featured_home', true)->orderBy('sort_order')->get();
        $stories = Story::where('is_active', true)->with('items.media')->orderBy('sort_order')->get();
        $testimonials = Testimonial::where('is_active', true)->with('media')->orderBy('sort_order')->get();
        return view('welcome', compact('products', 'homeSlides', 'homeCategories', 'stories', 'testimonials'));
    })->name('home');

    // Un solo slug en español por ruta, reutilizado bajo /es y /en — solo el
    // prefijo {locale} cambia (mismo patrón que kukosa.com: /es/butterflies,
    // /en/butterflies). Nada de slugs traducidos por idioma.
    Route::get('/producto/{product:slug}', ProductDetail::class)->name('product.show');

    Route::get('/encuentra-tu-match', function () {
        return view('matchmaker');
    })->name('matchmaker.index');

    Route::get('/carrito', \App\Livewire\CartComponent::class)->name('cart.index');

    Route::get('/checkout', Checkout::class)
        ->middleware(['auth', 'onboarding.completed'])
        ->name('checkout');
    Route::get('/perfil', \App\Livewire\Profile::class)
        ->middleware('auth')
        ->name('profile.show');
    Route::get('/mis-pedidos', \App\Livewire\MisPedidos::class)
        ->middleware('auth')
        ->name('orders.index');
    Route::view('/terminos-y-condiciones', 'terminos')->name('terminos');
    Route::view('/nuestra-historia', 'nosotros')->name('nosotros');
    Route::get('/contactanos', function () {
        $pickupPoints = PickupPoint::where('active', true)
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get(['name', 'address', 'schedule_text', 'lat', 'lng', 'is_headquarters']);
        return view('contacto', compact('pickupPoints'));
    })->name('contacto');
    Route::get('/tienda', \App\Livewire\Tienda::class)->name('tienda');

    Route::view('/envios-y-devoluciones', 'envios')->name('envios');
    Route::view('/libro-de-reclamaciones', 'reclamaciones')->name('reclamaciones');
    Route::post('/libro-de-reclamaciones', [ReclamoController::class, 'store'])->name('reclamaciones.store');
    Route::view('/preguntas-frecuentes', 'faq')->name('faq');
    Route::view('/recetas', 'recetas')->name('recetas');

    // Autenticación de clientes: Google OAuth + email/contraseña
    // El login SOLO existe como modal (AuthModal, montado en layouts.app) — no hay página /login.
    Route::middleware('guest')->group(function () {
        Route::get('/registro', [RegisterController::class, 'show'])->name('register.show');
        Route::post('/registro', [RegisterController::class, 'register'])->name('register.store');

        Route::get('/olvide-mi-contrasena', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
        Route::post('/olvide-mi-contrasena', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
        Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
        Route::post('/restablecer-contrasena', [PasswordResetController::class, 'reset'])->name('password.update');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

        Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
        Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
    });
});

// Ruta para VER la lista de reclamos (Panel Admin) -- guard "admin" (mismo
// que Filament), no el guard "web" del ecommerce. El controller valida
// is_admin explícitamente, "auth:admin" solo exige estar autenticado en ese
// guard, sin importar si el usuario es admin o no.
// Queda fuera del prefijo de idioma: es admin-facing, no parte del storefront.
Route::get('/admin/reclamos', [App\Http\Controllers\ReclamoController::class, 'index'])
    ->name('admin.reclamos')
    ->middleware('auth:admin');

// El redirect_uri de Google OAuth es una URL fija registrada en Google Cloud
// Console; no puede llevar prefijo de idioma. La verificación de email usa un
// link firmado (signed route) — mismo motivo, se queda fuera del grupo.
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
});

// Catch-all: cualquier URL pública sin prefijo de idioma válido (dominio raíz,
// o un link directo tipo /tienda sin /es o /en) se redirige a la versión con
// prefijo explícito, eligiendo idioma por cookie -> Accept-Language -> default.
// Excluye explícitamente "admin" y "up" (health check) por si el panel de
// Filament o la ruta de salud se registran después de web.php — un catch-all
// de "/{any?}" sin esta guarda podría interceptarlas antes de que se resuelvan.
//
// También excluye assets estáticos (storage/, build/, images/, css/, js/,
// fonts/, scss/, y cualquier path terminado en una extensión de archivo, ej.
// favicon.ico, robots.txt). Sin esto, cualquier request a un asset que Apache
// no sirve directamente (archivo inexistente o typo de nombre) cae en este
// catch-all y se redirige (302) agregándole un prefijo de idioma que nunca
// va a resolver — nunca deben llevar prefijo de idioma.
//
// "livewire" agregado a la exclusión -- bug real encontrado en vivo probando
// el login desde /carrito (no relacionado a ningún cambio de esta sesión):
// /livewire/update (endpoint interno del propio paquete Livewire, sin
// prefijo de idioma porque LivewireServiceProvider lo registra aparte, fuera
// del grupo "{locale}" de arriba) caía en este catch-all y se redirigía (302)
// a "/es/livewire/update" -- que este mismo catch-all volvía a interceptar
// (sigue sin tener prefijo válido reconocido) y redirigía otra vez a
// "/es/es/livewire/update", y así indefinidamente. Confirmado en vivo: el
// login (AuthModal, cuya acción de servidor responde con un redirect real,
// no el JSON normal de Livewire) quedaba atrapado en ese loop hasta que el
// navegador tira ERR_TOO_MANY_REDIRECTS -- checkout completo bloqueado para
// cualquier invitado que necesite loguearse. Cualquier otra acción Livewire
// que NO redirija (la mayoría) no lo disparaba, por eso no se había notado
// antes en el resto del sitio.
Route::get('/{any?}', function (Request $request, $any = null) {
    $locale = LocaleResolver::resolve($request);
    $target = '/' . $locale . ($any ? '/' . ltrim($any, '/') : '');
    $query = $request->getQueryString();

    return redirect($target . ($query ? '?' . $query : ''));
})->where('any', '^(?!admin(?:/|$)|up(?:/|$)|storage(?:/|$)|build(?:/|$)|images(?:/|$)|css(?:/|$)|js(?:/|$)|fonts(?:/|$)|scss(?:/|$)|livewire(?:/|$))(?!.*\.[a-zA-Z0-9]{1,6}$).*$')->name('locale.redirect');
