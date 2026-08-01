<?php

namespace App\Http\Middleware;

use App\Support\LocaleResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        App::setLocale($locale);

        // Every bare route('tienda'), route('cart.index'), etc. across the app
        // picks up the current locale automatically without passing it explicitly.
        URL::defaults(['locale' => $locale]);

        $response = $next($request);

        Cookie::queue(LocaleResolver::COOKIE, $locale, 60 * 24 * 365);

        return $response;
    }
}
