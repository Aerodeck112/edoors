<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Support\Settings;
use App\Support\Text;
use App\Support\Urls;

class Seo
{
    /** O traducere este indexabilă doar dacă interfața limbii ȘI conținutul paginii au fost aprobate în panou. */
    public static function localeApproved(string $locale, $model = null): bool
    {
        if ($locale === config('edoors.default_locale')) {
            return true;
        }
        if (! (Settings::get('ui_translation_approved', [])[$locale] ?? false)) {
            return false;
        }

        return $model === null || $model->hasTranslation($locale);
    }

    public static function build(string $path, ?string $title, ?string $description, $model = null, array $extra = []): array
    {
        $locale = app()->getLocale();
        $default = config('edoors.default_locale');
        $approved = self::localeApproved($locale, $model);
        $indexable = $approved && ($extra['indexable'] ?? true) && ! request()->query();
        $alternates = [];
        foreach (array_keys(config('edoors.locales')) as $l) {
            if (self::localeApproved($l, $model)) {
                $alternates[config('edoors.hreflang')[$l]] = Urls::path($path, $l);
            }
        }
        if (count($alternates) > 1 || isset($alternates[config('edoors.hreflang')[$default]])) {
            $alternates['x-default'] = Urls::path($path, $default);
        }
        $seo = (array) ($model?->seo ?? []);
        $title = ($seo['title'][$locale] ?? null) ?: $title;
        $description = ($seo['description'][$locale] ?? null) ?: ($approved ? $description : null) ?: ($seo['description'][$default] ?? $description);

        return [
            'title' => trim(($title ? $title.' – ' : '').config('edoors.brand.name')),
            'description' => $description ? mb_substr(Text::squash($description), 0, 300) : null,
            // Pagina netradusă trimite canonical către versiunea românească și nu se indexează.
            'canonical' => Urls::path($path, $approved ? $locale : $default),
            'robots' => $indexable ? 'index, follow, max-image-preview:large' : 'noindex, follow',
            'alternates' => $approved ? $alternates : [],
            'untranslated' => $locale !== $default && $model !== null && ! $model->hasTranslation($locale),
            'jsonld' => $extra['jsonld'] ?? [],
            'image' => $extra['image'] ?? null,
        ];
    }

    public static function organization(): array
    {
        $c = Settings::contact();
        $base = rtrim(config('app.url'), '/');
        // Fără program, coordonate, recenzii sau prețuri: se adaugă din panou numai după confirmarea proprietarului.
        $data = [
            '@context' => 'https://schema.org', '@type' => 'HomeAndConstructionBusiness', '@id' => $base.'/#showroom',
            'name' => config('edoors.brand.name'), 'legalName' => $c['legal_name'] ?? null, 'url' => $base.'/',
            'logo' => $base.'/img/logo-edoors.png', 'image' => $base.'/img/hero/usi-showroom.webp',
            'telephone' => $c['phone_e164'], 'email' => $c['email'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $c['street'] ?? 'Strada Călărașilor nr. 100', 'addressLocality' => 'Târgu Mureș',
                'addressRegion' => 'Mureș', 'addressCountry' => 'RO'],
            'sameAs' => array_values(array_filter([$c['facebook'] ?? null])),
        ];
        if (! empty($c['opening_hours'])) {
            $data['openingHours'] = $c['opening_hours'];
        }
        if (! empty($c['lat']) && ! empty($c['lng'])) {
            $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $c['lat'], 'longitude' => (float) $c['lng']];
        }

        return array_filter($data);
    }

    /** @param array<int, array{0:string,1:string}> $trail [nume, cale] */
    public static function breadcrumbs(array $trail): array
    {
        $items = [];
        foreach ($trail as $i => [$name, $path]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => Urls::path($path)];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    public static function product(Product $p): array
    {
        $data = [
            '@context' => 'https://schema.org', '@type' => 'Product', '@id' => Urls::path($p->path).'#produs',
            'name' => $p->tr('name'), 'url' => Urls::path($p->path),
            'description' => mb_substr(Text::squash(Text::plain($p->tr('description'))), 0, 500) ?: null,
            'image' => $p->mainMedia?->url(), 'category' => $p->collection?->tr('name'),
            'brand' => ['@type' => 'Brand', 'name' => $p->collection?->tr('name') ?: config('edoors.brand.name')],
        ];
        if ($p->family) {
            $data['model'] = $p->family;
        }
        if ($p->finish) {
            $data['color'] = $p->finish;
        }
        // Ofertă doar când prețul este real și vizibil pe pagină.
        if ($p->price_bani !== null) {
            $data['offers'] = ['@type' => 'Offer', 'price' => number_format($p->price_bani / 100, 2, '.', ''), 'priceCurrency' => 'RON', 'url' => Urls::path($p->path)];
        }

        return array_filter($data);
    }
}
