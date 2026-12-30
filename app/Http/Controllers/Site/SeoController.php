<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SitemapBuilder;

class SeoController extends Controller
{
    public function index(SitemapBuilder $builder)
    {
        return response($builder->index(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function section(SitemapBuilder $builder, string $type, string $locale)
    {
        $xml = $builder->section($type, $locale);
        abort_if($xml === null, 404);

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $base = rtrim(config('app.url'), '/');
        // Mediile de test nu se indexează deloc.
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Allow: /', 'Disallow: /panou/', 'Disallow: /estimare/', 'Disallow: /compara/', 'Disallow: /favorite/', 'Disallow: /asistent/',
                'Disallow: /*?q=', '', 'Sitemap: '.$base.'/sitemap.xml']
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
