<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        Vite::useCspNonce();
        $response = $next($request);
        $nonce = Vite::cspNonce();
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce' https://www.googletagmanager.com",
            "style-src 'self' 'nonce-$nonce'",
            "img-src 'self' data: https://www.googletagmanager.com https://www.google-analytics.com",
            "font-src 'self'",
            "connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com",
            'frame-src https://www.google.com https://www.youtube-nocookie.com',
            "frame-ancestors 'none'", "base-uri 'self'", "form-action 'self'", "object-src 'none'",
        ]);
        // CSP pornește în mod raportare; se trece în mod blocare din .env după verificarea în producție.
        $response->headers->set(config('edoors.security.csp_report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        if (config('edoors.security.hsts') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->is('panou*', 'estimare*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
