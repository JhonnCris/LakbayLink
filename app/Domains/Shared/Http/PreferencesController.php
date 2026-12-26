<?php

namespace App\Domains\Shared\Http;

use App\Domains\Shared\Middleware\SetLocaleMiddleware;
use App\Domains\Shared\Support\CurrencyFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferencesController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', 'in:'.implode(',', CurrencyFormatter::SUPPORTED_CURRENCIES)],
            'locale' => ['required', 'string', 'in:'.implode(',', SetLocaleMiddleware::SUPPORTED_LOCALES)],
        ]);

        $request->session()->put('lakbay_currency', $validated['currency']);
        $request->session()->put('lakbay_locale', $validated['locale']);
        app()->setLocale($validated['locale']);

        return back()
            ->withCookie(cookie('lakbay_currency', $validated['currency'], $request->user() ? 60 * 24 * 30 : 0, '/', null, $request->isSecure(), true, false, 'Lax'))
            ->withCookie(cookie('lakbay_locale', $validated['locale'], $request->user() ? 60 * 24 * 30 : 0, '/', null, $request->isSecure(), true, false, 'Lax'));
    }
}
