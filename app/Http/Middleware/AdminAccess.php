<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Acces în panou: cont activ, sesiune nerevocată, expirare la inactivitate și MFA obligatoriu configurat. */
class AdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $issued = (int) $request->session()->get('panou.login_at', 0);
        $seen = (int) $request->session()->get('panou.seen_at', $issued);
        $idle = config('edoors.security.admin_session_minutes') * 60;
        $revoked = $user && $user->sessions_valid_from && $issued < $user->sessions_valid_from->getTimestamp();
        if (! $user || ! $user->is_active || $revoked || ($seen && time() - $seen > $idle)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson() ? response()->json(['message' => 'Sesiune expirată.'], 401) : redirect()->route('panou.login')->with('status', 'Sesiunea a expirat. Autentifică-te din nou.');
        }
        $request->session()->put('panou.seen_at', time());
        if (! $user->mfa_enabled_at && ! $request->routeIs('panou.mfa.*', 'panou.logout')) {
            return redirect()->route('panou.mfa.setup');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
