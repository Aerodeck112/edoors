<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TrailingSlash
{
    /** Păstrează convenția site-ului existent: URL-urile de conținut se termină cu «/» (301 direct, fără lanțuri). */
    public function handle(Request $request, Closure $next)
    {
        $path = $request->getPathInfo();
        if ($request->isMethod('GET') && $path !== '/' && ! str_ends_with($path, '/')
            && ! preg_match('#\.[a-z0-9]{2,5}$#i', $path)
            && ! preg_match('#^/(panou|estimare|up|install|_)#', $path)) {
            $qs = $request->getQueryString();

            return redirect($request->getSchemeAndHttpHost().$request->getBaseUrl().$path.'/'.($qs ? '?'.$qs : ''), 301);
        }

        return $next($request);
    }
}
