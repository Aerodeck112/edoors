<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Collection;
use App\Models\KbDocument;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\TariffVersion;
use App\Models\UrlEntry;
use App\Services\PriceCalculator;
use App\Services\Seo;
use App\Support\Text;
use App\Support\Urls;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function show(Request $request, string $path = '')
    {
        $path = trim(rawurldecode($path), '/');
        $request->attributes->set('content_path', $path);

        if ($r = Redirect::where('from_path', $path)->where('active', true)->first()) {
            $r->increment('hits');

            return redirect($this->target($r->to_path), $r->code);
        }
        if ($product = Product::with(['collection', 'mainMedia', 'media', 'accessories.mainMedia'])->where('path', $path)->first()) {
            return $product->status === 'published' ? $this->product($product) : $this->retired($path);
        }
        if ($collection = Collection::with('cover')->where('path', $path)->first()) {
            return $collection->status === 'published' ? $this->collection($request, $collection) : $this->retired($path);
        }
        if ($page = Page::where('path', $path)->first()) {
            return $page->status === 'published' ? $this->page($request, $page) : $this->retired($path);
        }

        return $this->retired($path);
    }

    private function target(string $to): string
    {
        return preg_match('#^https?://#', $to) ? $to : Urls::path($to);
    }

    private function retired(string $path)
    {
        $entry = UrlEntry::where('path', $path)->where('locale', 'ro')->first();
        if ($entry && $entry->action === 'redirect' && $entry->redirect_to) {
            return redirect($this->target($entry->redirect_to), 301);
        }
        if ($entry && $entry->action === 'retras') {
            return response()->view('site.error', ['code' => 410, 'seo' => Seo::build($path, __('site.gone_title'), null, null, ['indexable' => false])], 410);
        }
        abort(404);
    }

    private function page(Request $request, Page $page)
    {
        $blocks = $this->hydrate($page->blocksFor());
        $title = $page->tr('title');
        $desc = Text::plain(collect($blocks)->firstWhere('type', 'text')['html'] ?? '');
        $trail = [[__('site.home'), ''], [$title, $page->path]];
        $seo = fn (array $extra = []) => Seo::build($page->path, $page->path === '' ? __('site.hero_title_1').' '.__('site.hero_title_2').' '.__('site.hero_title_3') : $title, $desc, $page, $extra);

        switch ($page->template) {
            case 'home':
                return view('site.home', $this->homeData($blocks) + ['page' => $page, 'seo' => $seo(['jsonld' => [Seo::organization()], 'image' => asset('img/hero/usi-showroom.webp')])]);
            case 'catalog':
                return app(CatalogController::class)->index($request, $page);
            case 'contact':
                return view('site.contact', ['page' => $page, 'blocks' => $blocks, 'seo' => $seo(['jsonld' => [Seo::organization(), Seo::breadcrumbs($trail)]])]);
            case 'oferta':
                $selected = $request->integer('produs') ? Product::published()->with('mainMedia')->find($request->integer('produs')) : null;

                return view('site.offer', ['page' => $page, 'blocks' => $blocks, 'selected' => $selected, 'seo' => $seo(['jsonld' => [Seo::breadcrumbs($trail)]])]);
            case 'configurator':
                $tariff = TariffVersion::active();
                $rules = $tariff ? array_replace_recursive(PriceCalculator::defaultRules(), $tariff->rules ?? []) : null;
                $selected = $request->integer('produs') ? Product::published()->find($request->integer('produs')) : null;

                return view('site.configurator', ['page' => $page, 'tariff' => $tariff, 'rules' => $rules, 'selected' => $selected,
                    'products' => Product::published()->where('type', 'usa-interior')->orderBy('sort')->get(['id', 'name', 'family', 'finish', 'price_bani']),
                    'seo' => $seo(['jsonld' => [Seo::breadcrumbs($trail)]])]);
            default:
                $faq = $page->path === 'intrebari-frecvente'
                    ? KbDocument::where('show_in_faq', true)->where('status', 'aprobat')->where('visibility', 'public')->where('locale', app()->getLocale())->orderByDesc('priority')->get()
                    : collect();

                return view('site.page', ['page' => $page, 'blocks' => $blocks, 'trail' => $trail, 'faq' => $faq, 'seo' => $seo(['jsonld' => [Seo::breadcrumbs($trail)]])]);
        }
    }

    private function homeData(array $blocks): array
    {
        $collections = Collection::with('cover')->where('status', 'published')->orderBy('sort')->orderBy('id')->get();
        $families = Product::published()->with('mainMedia')->whereNotNull('family')->where('type', 'usa-interior')
            ->whereHas('collection', fn ($q) => $q->where('path', 'usi-interior-edoors'))->orderBy('sort')->get()->groupBy('family')->take(8);
        // Secțiunile sursă se împart la fiecare titlu, ca nicio secțiune a paginii existente să nu se piardă.
        $sections = [];
        $current = ['heading' => null, 'blocks' => []];
        foreach ($blocks as $b) {
            if (in_array($b['type'], ['hero', 'lead_form'], true)) {
                continue;
            }
            if ($b['type'] === 'heading') {
                if ($current['heading'] || $current['blocks']) {
                    $sections[] = $current;
                }
                $current = ['heading' => $b, 'blocks' => []];
            } else {
                $current['blocks'][] = $b;
            }
        }
        if ($current['heading'] || $current['blocks']) {
            $sections[] = $current;
        }

        return ['collections' => $collections, 'families' => $families, 'sections' => $sections,
            'campaign' => Campaign::where('enabled', true)->where('archived', false)->get()->first(fn ($c) => $c->isActive())];
    }

    private function collection(Request $request, Collection $c)
    {
        $products = $c->products()->published()->with('mainMedia')->paginate(48)->withQueryString();
        $name = $c->tr('name');
        $trail = [[__('site.home'), ''], [$name, $c->path]];
        $seo = Seo::build($c->path, $name, Text::plain($c->tr('intro')) ?: null, $c, [
            'jsonld' => [Seo::breadcrumbs($trail)], 'image' => $c->cover?->url(), 'indexable' => $products->currentPage() === 1]);
        if ($products->currentPage() > 1) {
            $seo['canonical'] = Urls::path($c->path);
            $seo['robots'] = 'noindex, follow';
        }
        $blocks = $c->blocks ?? [];
        $blocks = $this->hydrate(($c->hasTranslation(app()->getLocale()) ? ($blocks[app()->getLocale()] ?? null) : null) ?? $blocks['ro'] ?? []);

        return view('site.collection', ['collection' => $c, 'products' => $products, 'blocks' => $blocks, 'trail' => $trail, 'seo' => $seo]);
    }

    private function product(Product $p)
    {
        $name = $p->tr('name');
        $trail = [[__('site.home'), '']];
        if ($p->collection) {
            $trail[] = [$p->collection->tr('name'), $p->collection->path];
        }
        $trail[] = [$name, $p->path];
        $siblings = $p->family
            ? Product::published()->with('mainMedia')->where('family', $p->family)->where('collection_id', $p->collection_id)->where('id', '!=', $p->id)->orderBy('sort')->limit(12)->get()
            : collect();
        // Accesorii: cele legate explicit în panou; altfel, pentru uși, feroneria din catalog (fără afirmații de compatibilitate tehnică).
        $accessories = $p->accessories->where('status', 'published');
        $suggested = $accessories->isEmpty() && $p->type === 'usa-interior'
            ? Product::published()->with('mainMedia')->where('type', 'feronerie')->orderBy('sort')->limit(4)->get() : collect();

        return view('site.product', [
            'product' => $p, 'trail' => $trail, 'siblings' => $siblings, 'accessories' => $accessories, 'suggested' => $suggested,
            'finishes' => $p->media->where('pivot.role', 'finish'), 'gallery' => $p->media->where('pivot.role', '!=', 'finish'),
            'seo' => Seo::build($p->path, $name, Text::plain($p->tr('description')) ?: null, $p,
                ['jsonld' => [Seo::product($p), Seo::breadcrumbs($trail)], 'image' => $p->mainMedia?->url()]),
        ]);
    }

    /** Atașează modelele Media la blocuri (o singură interogare). */
    private function hydrate(array $blocks): array
    {
        $ids = [];
        array_walk_recursive($blocks, function ($v, $k) use (&$ids) {
            if ($k === 'media_id' && $v) {
                $ids[$v] = true;
            }
        });
        $media = Media::whereIn('id', array_keys($ids))->get()->keyBy('id');
        $attach = function (&$ref) use ($media) {
            if (is_array($ref) && ! empty($ref['media_id'])) {
                $ref['media'] = $media[$ref['media_id']] ?? null;
            }
        };
        foreach ($blocks as &$b) {
            if (isset($b['image'])) {
                $attach($b['image']);
            }
            foreach (['items', 'images'] as $list) {
                if (isset($b[$list])) {
                    foreach ($b[$list] as &$item) {
                        if (isset($item['image'])) {
                            $attach($item['image']);
                        } else {
                            $attach($item);
                        }
                    }
                    unset($item);
                }
            }
        }

        return $blocks;
    }

    /** Legăturile vechi către fișiere din biblioteca WordPress ajung direct la fișierul migrat. */
    public function legacyUpload(string $path)
    {
        $url = 'https://edoors.ro/wp-content/uploads/'.$path;
        $media = Media::where('source_url', $url)->first()
            ?? Media::where('source_url', preg_replace('/-\d+x\d+(\.[a-z]+)$/i', '$1', $url))->first();
        $media ??= Media::find(\App\Models\ImportItem::where('source_type', 'media')->whereIn('source_key', [$url, preg_replace('/-\d+x\d+(\.[a-z]+)$/i', '$1', $url)])->value('target_id'));
        abort_unless($media, 404);

        return redirect($media->url(), 301);
    }
}
