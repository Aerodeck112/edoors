<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Models\UrlEntry;
use App\Support\Urls;

/** Sitemap index pe tipuri și limbi: doar URL-uri canonice, indexabile, publicate; lastmod real; imagini incluse. */
class SitemapBuilder
{
    public const TYPES = ['pagini' => Page::class, 'colectii' => Collection::class, 'produse' => Product::class];

    public function index(): string
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (array_keys(self::TYPES) as $type) {
            foreach (array_keys(config('edoors.locales')) as $locale) {
                $rows = $this->rows($type, $locale);
                if ($rows) {
                    $last = max(array_column($rows, 'lastmod'));
                    $out .= '  <sitemap><loc>'.e(rtrim(config('app.url'), '/')."/sitemap-$type-$locale.xml").'</loc><lastmod>'.$last.'</lastmod></sitemap>'."\n";
                }
            }
        }

        return $out.'</sitemapindex>'."\n";
    }

    public function section(string $type, string $locale): ?string
    {
        if (! isset(self::TYPES[$type]) || ! isset(config('edoors.locales')[$locale])) {
            return null;
        }
        $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($this->rows($type, $locale) as $r) {
            $out .= '  <url><loc>'.e($r['loc']).'</loc><lastmod>'.$r['lastmod'].'</lastmod>';
            foreach ($r['images'] as $img) {
                $out .= '<image:image><image:loc>'.e($img).'</image:loc></image:image>';
            }
            $out .= '</url>'."\n";
        }

        return $out.'</urlset>'."\n";
    }

    /** @return array<int, array{loc:string,lastmod:string,images:array}> */
    public function rows(string $type, string $locale): array
    {
        $class = self::TYPES[$type];
        $excluded = UrlEntry::where('locale', 'ro')->where(fn ($q) => $q->where('indexable', false)->orWhere('in_sitemap', false))->pluck('path')->flip();
        $query = $class::query()->where('status', 'published');
        if ($class === Product::class) {
            $query->with('mainMedia');
        }
        if ($class === Collection::class) {
            $query->with('cover');
        }
        $rows = [];
        foreach ($query->orderBy('id')->get() as $m) {
            if (isset($excluded[$m->path]) || ! Seo::localeApproved($locale, $m)) {
                continue;
            }
            $img = $class === Product::class ? $m->mainMedia?->url() : ($class === Collection::class ? $m->cover?->url() : null);
            $rows[] = ['loc' => Urls::path($m->path, $locale), 'images' => array_filter([$img]),
                'lastmod' => ($m->locally_edited_at ?? $m->source_modified_at ?? $m->updated_at)->toAtomString()];
        }

        return $rows;
    }
}
