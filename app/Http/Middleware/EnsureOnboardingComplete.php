<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasCompletedOnboarding()) {
            if (! $request->expectsJson()) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            $target = url()->previous(route('tienda'));
            $separator = str_contains($target, '?') ? '&' : '?';

            return redirect($target . $separator . 'auth=onboarding');
        }

        return $next($request);
    }
}
