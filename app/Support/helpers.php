<?php

use Illuminate\Support\Facades\Route;

if (! function_exists('localized_url')) {
    /**
     * URL of the current page in another locale, preserving route parameters
     * (e.g. the same product slug, not the homepage). Used by the navbar
     * language switcher and the <head> hreflang tags.
     */
    function localized_url(string $locale): string
    {
        $route = Route::current();

        if (! $route || ! $route->getName() || $route->getName() === 'locale.redirect') {
            return url('/' . $locale);
        }

        // Every route uses one fixed Spanish slug regardless of locale, so only
        // the {locale} prefix actually changes here.
        //
        // parameters() also merges in Route::view()'s internal defaults
        // (view/data/status/headers), which aren't real URI segments — keep
        // only actual named URI parameters or they leak into the URL as
        // bogus query-string params (?view=contacto&status=200).
        $params = array_intersect_key($route->parameters(), array_flip($route->parameterNames()));

        return route($route->getName(), array_merge($params, ['locale' => $locale]));
    }
}
