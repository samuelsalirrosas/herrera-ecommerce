<?php

namespace App\Support;

use Illuminate\Http\Request;

class LocaleResolver
{
    public const COOKIE = 'locale';

    /**
     * Resolve which locale an unprefixed request should be redirected to:
     * remembered cookie, then browser Accept-Language, then the app default.
     */
    public static function resolve(Request $request): string
    {
        $available = config('app.available_locales');

        $cookie = $request->cookie(self::COOKIE);
        if ($cookie && in_array($cookie, $available, true)) {
            return $cookie;
        }

        $preferred = $request->getPreferredLanguage($available);
        if ($preferred) {
            return $preferred;
        }

        return config('app.locale');
    }
}
