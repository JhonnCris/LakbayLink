<?php

namespace App\Domains\Administration;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight first-party visitor analytics middleware.
 * Skips admin routes, health checks, API endpoints, static assets, and bots.
 */
class TrackVisitorMiddleware
{
    public function __construct(
        private readonly VisitorAnalyticsService $analytics,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($request->cookie('ll_analytics') !== 'accept') {
                if ($request->cookies->has('ll_vid')) {
                    $response->headers->setCookie(cookie()->forget('ll_vid'));
                }

                return $response;
            }

            if ($response->isOk()) {
                $newToken = $this->analytics->recordPageView($request, $request->attributes->get('viewed_destination'));
                if ($newToken !== null) {
                    $response->headers->setCookie(cookie(
                        'll_vid',
                        $newToken,
                        60 * 24 * 90, // 90 days
                        '/',
                        null,
                        $request->isSecure(),
                        true,  // HttpOnly
                        false,
                        'Lax'
                    ));
                }
            }
        } catch (\Throwable) {
            // Analytics must never interrupt tourist-facing responses
        }

        return $response;
    }
}
