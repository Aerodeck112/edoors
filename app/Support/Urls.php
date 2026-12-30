<?php

namespace App\Support;

class Urls
{
    /** URL public cu prefix de limbă și slash final (convenția existentă a site-ului). */
    public static function path(string $path = '', ?string $locale = null, bool $absolute = true): string
    {
        $locale ??= app()->getLocale();
        $path = trim($path, '/');
        $prefix = $locale === config('edoors.default_locale') ? '' : $locale;
        $full = '/'.implode('/', array_filter([$prefix, $path], fn ($p) => $p !== ''));
        $full = $full === '/' ? '/' : $full.'/';

        return $absolute ? rtrim(config('app.url'), '/').$full : $full;
    }

    /** Aceeași pagină în altă limbă, păstrând query-ul (produsul și configurația rămân selectate). */
    public static function switchLocale(string $locale): string
    {
        $path = request()->attributes->get('content_path', trim(request()->path(), '/'));
        $qs = request()->getQueryString();

        return self::path($path, $locale).($qs ? '?'.$qs : '');
    }

    /** Transformă un URL absolut al site-ului vechi în cale internă; null pentru URL-uri externe. */
    public static function internalPath(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $url = trim($url);
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return trim(parse_url($url, PHP_URL_PATH) ?? '', '/');
        }
        $host = parse_url($url, PHP_URL_HOST);
        if (in_array($host, ['edoors.ro', 'www.edoors.ro'], true)) {
            return trim(rawurldecode(parse_url($url, PHP_URL_PATH) ?? ''), '/');
        }

        return null;
    }
}
