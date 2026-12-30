<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Acțiunile sensibile (utilizatori, actualizări, export, ștergeri) cer reconfirmarea codului MFA în ultimele minute. */
class RequireFreshMfa
{
    public function handle(Request $request, Closure $next)
    {
        $at = (int) $request->session()->get('panou.mfa_at', 0);
        if (time() - $at > config('edoors.security.mfa_reauth_minutes') * 60) {
            if ($request->isMethod('GET')) {
                $request->session()->put('panou.intended', $request->fullUrl());
            }

            return $request->expectsJson() ? response()->json(['message' => 'Reconfirmă codul de autentificare.'], 423) : redirect()->route('panou.mfa.confirm');
        }

        return $next($request);
    }
}
