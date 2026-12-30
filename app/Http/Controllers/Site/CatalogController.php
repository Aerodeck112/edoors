<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Services\Seo;
use App\Support\Text;
use App\Support\Urls;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request, ?Page $page = null)
    {
        $path = $page?->path ?? 'usi';
        $f = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 80),
            'colectie' => (string) $request->query('colectie', ''),
            'tip' => (string) $request->query('tip', ''),
            'model' => (string) $request->query('model', ''),
            'finisaj' => (string) $request->query('finisaj', ''),
            'sticla' => (string) $request->query('sticla', ''),
        ];
        $query = Product::published()->with(['mainMedia', 'collection']);
        // Căutare tolerantă la diacritice: fiecare termen normalizat trebuie să apară în textul normalizat al produsului.
        foreach (array_slice(Text::terms($f['q']), 0, 6) as $term) {
            $query->where('search_text', 'like', '%'.addcslashes($term, '%_\\').'%');
        }
        $collections = Collection::where('status', 'published')->whereHas('products')->orderBy('sort')->orderBy('id')->get();
        if ($f['colectie'] !== '' && ($col = $collections->firstWhere('path', $f['colectie']))) {
            $query->where('collection_id', $col->id);
        }
        if ($f['tip'] !== '') {
            $query->where('type', $f['tip']);
        }
        // Fațetele reflectă doar valorile reale din catalog, în funcție de colecția/tipul ales.
        $facetBase = (clone $query);
        $families = (clone $facetBase)->whereNotNull('family')->distinct()->orderBy('family')->pluck('family');
        $finishes = (clone $facetBase)->whereNotNull('finish')->distinct()->orderBy('finish')->pluck('finish');
        if ($f['model'] !== '') {
            $query->where('family', $f['model']);
        }
        if ($f['finisaj'] !== '') {
            $query->where('finish', $f['finisaj']);
        }
        if (in_array($f['sticla'], ['da', 'nu'], true)) {
            $query->where('has_glass', $f['sticla'] === 'da');
        }
        $products = $query->orderBy('collection_id')->orderBy('sort')->orderBy('id')->paginate(24)->withQueryString();
        $active = array_filter($f, fn ($v) => $v !== '');
        $title = $page?->tr('title') ?: __('site.catalog_title');
        $seo = Seo::build($path, __('site.catalog_title'), null, $page, ['indexable' => ! $active, 'jsonld' => [Seo::breadcrumbs([[__('site.home'), ''], [$title, $path]])]]);
        // Filtrele, căutările și paginile de rezultate nu se indexează; canonical rămâne pagina de catalog.
        $seo['canonical'] = Urls::path($path, Seo::localeApproved(app()->getLocale(), $page) ? app()->getLocale() : 'ro');

        return view('site.catalog', [
            'page' => $page, 'products' => $products, 'filters' => $f, 'active' => $active, 'collections' => $collections,
            'allCollections' => Collection::with('cover')->where('status', 'published')->orderBy('sort')->orderBy('id')->get(),
            'families' => $families, 'finishes' => $finishes,
            'types' => Product::published()->distinct()->pluck('type'), 'seo' => $seo, 'path' => $path,
        ]);
    }

    /** Comparație de până la trei modele; identificatorii vin din URL (?p=1,2,3), pagina nu se indexează. */
    public function compare(Request $request)
    {
        $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', (string) $request->query('p', ''))))), 0, 3);
        $products = Product::published()->with(['mainMedia', 'collection', 'media'])->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values();
        $request->attributes->set('content_path', 'compara');

        return view('site.compare', ['products' => $products, 'seo' => Seo::build('compara', __('site.compare_title'), null, null, ['indexable' => false])]);
    }

    public function favorites(Request $request)
    {
        $request->attributes->set('content_path', 'favorite');

        return view('site.favorites', ['seo' => Seo::build('favorite', __('site.favorites'), null, null, ['indexable' => false])]);
    }

    /** Carduri pentru favoritele păstrate local în browser. */
    public function cards(Request $request)
    {
        $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))))), 0, 60);
        $products = Product::published()->with(['mainMedia', 'collection'])->whereIn('id', $ids)->get();

        return response()->view('site.partials.cards', ['products' => $products])->header('X-Robots-Tag', 'noindex');
    }
}
