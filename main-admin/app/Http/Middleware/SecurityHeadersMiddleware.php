<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('api/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private', true);
            $response->headers->set('Pragma', 'no-cache', true);
        }

        // Only append fallback security headers when request did not arrive via a trusted reverse proxy
        if (! $request->isFromTrustedProxy()) {
            $response->headers->set('X-Content-Type-Options', 'nosniff', false);
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
            $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)', false);
        }

        return $response;
    }
}
