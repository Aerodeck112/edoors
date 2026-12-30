<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Verificare de permisiune pe server, la fiecare rută din panou (nu doar ascunderea butoanelor). */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        foreach ($permissions as $p) {
            if ($user && $user->allows($p)) {
                return $next($request);
            }
        }
        abort(403, 'Nu ai permisiunea necesară pentru această acțiune.');
    }
}
