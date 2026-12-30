<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    /** Limba vine exclusiv din URL (prefix /hu, /en); nu se redirecționează după IP sau antete. */
    public function handle(Request $request, Closure $next, ?string $locale = null)
    {
        $locale = isset(config('edoors.locales')[$locale]) ? $locale : config('edoors.default_locale');
        app()->setLocale($locale);
        \Illuminate\Support\Carbon::setLocale($locale);

        return $next($request);
    }
}
