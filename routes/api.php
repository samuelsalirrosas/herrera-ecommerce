<?php

use App\Http\Controllers\Api\CartPreviewController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

// throttle:30,1 (30 req/min por IP): el buscador del navbar ya hace debounce
// + AbortController en el cliente (ver public/js/search-bar.js), así que en
// uso normal esto ni se nota -- el límite existe para que alguien pegándole
// directo a /api/search con un script no pueda tumbar Meilisearch.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/search', [SearchController::class, 'search'])->name('api.search');

    // El grupo "api" (ver bootstrap/app.php) NO arranca sesión por default
    // (a propósito, en general las API no deberían depender de cookies) --
    // pero el carrito de este proyecto vive 100% en session('cart') (ver
    // CLAUDE.md), así que este endpoint puntual necesita EncryptCookies +
    // StartSession para leer la MISMA sesión que ya usa el resto del sitio
    // (CartComponent/CartCounter). No se agregan al grupo "api" completo
    // para no arrancar sesión en cada request de /api/search sin necesidad.
    Route::middleware([EncryptCookies::class, StartSession::class])
        ->get('/cart/preview', [CartPreviewController::class, 'index'])
        ->name('api.cart.preview');
});
