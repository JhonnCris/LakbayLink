<?php

namespace App\Domains\Shared\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->suspended_at !== null) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->header('X-Robots-Tag', 'noindex, nofollow');
        }
        if (config('app.public_access') && config('app.url') === 'https://lakbaylink.ddnsfree.com'
            && $request->getHost() === 'lakbaylink-staging-c21.onrender.com' && $request->routeIs('home')) {
            $response = redirect()->away(config('app.url').'/');
        } elseif (config('app.browse_only') && (! $request->routeIs(
            'home', 'explore', 'compare', 'destinations.show', 'business.photo',
            'api.destinations.preview', 'api.interpret', 'info.*', 'preferences.update',
            'trips.guest', 'robots', 'sitemap', 'login', 'login.submit', 'logout', 'admin.*'
        ) || $request->routeIs('admin.business.decide'))) {
            $response = response('Account services are temporarily unavailable. You can still browse LakbayLink.', 503);
        } else {
            $response = $next($request);
        }

        if (! config('app.public_access') || ! $request->routeIs('home', 'explore', 'destinations.show', 'sitemap', 'robots') || ! $response->isSuccessful()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        // Enable HSTS only on HTTPS or production so local HTTP development keeps working
        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
