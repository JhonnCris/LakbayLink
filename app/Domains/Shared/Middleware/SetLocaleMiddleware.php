<?php

namespace App\Domains\Shared\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public const SUPPORTED_LOCALES = ['en', 'fil', 'ceb'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) ($request->session()->get('lakbay_locale')
            ?? $request->cookie('lakbay_locale')
            ?? config('app.locale', 'en'));

        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
