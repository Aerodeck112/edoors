<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Product;
use App\Support\Audit;
use App\Support\HtmlSanitizer;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Catalog, pagini și traduceri. Orice editare păstrează versiunea anterioară și protejează înregistrarea la importuri. */
class CatalogController extends Controller
{
    private const LOCALES = ['ro', 'hu', 'en'];

    public function products(Request $request)
    {
        $q = Product::with('collection', 'mainMedia')->orderBy('collection_id')->orderBy('sort');
        if ($t = trim((string) $request->query('q'))) {
            $q->where('search_text', 'like', '%'.addcslashes(\App\Support\Text::normalize($t), '%_\\').'%');
        }
        if ($c = $request->integer('colectie')) {
            $q->where('collection_id', $c);
        }
        if ($request->query('pret') === 'fara') {
            $q->whereNull('price_bani');
        }

        return view('panou.catalog.products', ['products' => $q->paginate(40)->withQueryString(), 'collections' => Collection::orderBy('sort')->get()]);
    }

    public function editProduct(Product $product)
    {
        return view('panou.catalog.product', ['p' => $product->load('media', 'collection'), 'collections' => Collection::orderBy('sort')->get(),
            'revisions' => $product->revisions()->limit(15)->get(), 'locales' => self::LOCALES]);
    }

    public function updateProduct(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => ['required', 'array'], 'name.ro' => ['required', 'string', 'max:200'], 'name.*' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'array'], 'description.*' => ['nullable', 'string', 'max:20000'],
            'family' => ['nullable', 'string', 'max:120'], 'finish' => ['nullable', 'string', 'max:120'],
            'has_glass' => ['nullable', Rule::in(['', '0', '1'])], 'price_lei' => ['nullable', 'string', 'max:20'],
            'collection_id' => ['nullable', 'integer', 'exists:collections,id'], 'status' => ['required', Rule::in(['published', 'draft', 'retired'])],
            'sort' => ['nullable', 'integer'], 'translation_status' => ['nullable', 'array'], 'translation_status.*' => [Rule::in(['lipsa', 'ciorna', 'aprobat'])],
            'specs' => ['nullable', 'string', 'max:5000'],
        ]);
        $price = Money::parse($data['price_lei'] ?? null);
        if (($data['price_lei'] ?? '') !== '' && $price === null) {
            return back()->withErrors(['price_lei' => 'Preț nevalid. Exemplu: 1250 sau 1250,50. Lasă gol pentru «Solicită preț».'])->withInput();
        }
        $specs = [];
        foreach (preg_split('/\R/', (string) ($data['specs'] ?? '')) as $line) {
            if (str_contains($line, ':')) {
                [$l, $v] = array_map('trim', explode(':', $line, 2));
                if ($l !== '' && $v !== '') {
                    $specs[] = ['label' => mb_substr($l, 0, 80), 'value' => mb_substr($v, 0, 200)];
                }
            }
        }
        $product->saveWithRevision([
            'name' => $this->perLocale($data['name']), 'description' => $this->perLocale($data['description'] ?? [], true),
            'family' => $data['family'] ?: null, 'finish' => $data['finish'] ?: null, 'has_glass' => ($data['has_glass'] ?? '') === '' ? null : (bool) $data['has_glass'],
            'price_bani' => $price, 'collection_id' => $data['collection_id'] ?? null, 'status' => $data['status'], 'sort' => $data['sort'] ?? 0,
            'specs' => $specs ?: null, 'translation_status' => $this->translationStatus($request, $product, $data),
        ], $request->user()->id);
        Audit::log('produs.editat', $product, ['pret_bani' => $price]);

        return back()->with('status', 'Produsul a fost salvat.');
    }

    public function collections()
    {
        return view('panou.catalog.collections', ['collections' => Collection::withCount('products')->orderBy('sort')->get()]);
    }

    public function editCollection(Collection $collection)
    {
        return view('panou.catalog.collection', ['c' => $collection, 'revisions' => $collection->revisions()->limit(15)->get(), 'locales' => self::LOCALES]);
    }

    public function updateCollection(Request $request, Collection $collection)
    {
        $data = $request->validate([
            'name' => ['required', 'array'], 'name.ro' => ['required', 'string', 'max:200'], 'name.*' => ['nullable', 'string', 'max:200'],
            'intro' => ['nullable', 'array'], 'intro.*' => ['nullable', 'string', 'max:20000'], 'usage_note' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['published', 'draft', 'retired'])], 'sort' => ['nullable', 'integer'],
            'translation_status' => ['nullable', 'array'], 'translation_status.*' => [Rule::in(['lipsa', 'ciorna', 'aprobat'])],
        ]);
        $collection->saveWithRevision([
            'name' => $this->perLocale($data['name']), 'intro' => $this->perLocale($data['intro'] ?? [], true), 'usage_note' => $data['usage_note'] ?? null,
            'status' => $data['status'], 'sort' => $data['sort'] ?? 0, 'translation_status' => $this->translationStatus($request, $collection, $data),
        ], $request->user()->id);
        Audit::log('colectie.editata', $collection);
        cache()->forget('nav.ro'); cache()->forget('nav.hu'); cache()->forget('nav.en');

        return back()->with('status', 'Colecția a fost salvată.');
    }

    public function pages()
    {
        return view('panou.catalog.pages', ['pages' => Page::orderBy('path')->get()]);
    }

    public function editPage(Page $page)
    {
        return view('panou.catalog.page', ['page' => $page, 'revisions' => $page->revisions()->limit(15)->get(), 'locales' => self::LOCALES]);
    }

    /** Editează titlul și textele blocurilor existente; structura (imagini, galerii) rămâne cea importată. */
    public function updatePage(Request $request, Page $page)
    {
        $data = $request->validate([
            'title' => ['required', 'array'], 'title.ro' => ['required', 'string', 'max:300'], 'title.*' => ['nullable', 'string', 'max:300'],
            'status' => ['required', Rule::in(['published', 'draft', 'retired'])], 'legal_review' => ['nullable', 'boolean'],
            'blocks' => ['nullable', 'array'], 'translation_status' => ['nullable', 'array'], 'translation_status.*' => [Rule::in(['lipsa', 'ciorna', 'aprobat'])],
            'seo' => ['nullable', 'array'], 'seo.*.title' => ['nullable', 'string', 'max:70'], 'seo.*.description' => ['nullable', 'string', 'max:170'],
        ]);
        $blocks = $page->blocks ?? [];
        foreach (self::LOCALES as $loc) {
            $source = $blocks[$loc] ?? ($loc === 'ro' ? [] : ($blocks['ro'] ?? []));
            $edited = false;
            foreach ($source as $i => &$b) {
                $in = $data['blocks'][$loc][$i] ?? null;
                if (! is_array($in)) {
                    continue;
                }
                if ($b['type'] === 'heading' && isset($in['text'])) {
                    $b['text'] = mb_substr(strip_tags((string) $in['text']), 0, 300);
                    $edited = true;
                } elseif ($b['type'] === 'text' && isset($in['html'])) {
                    $b['html'] = HtmlSanitizer::clean((string) $in['html']);
                    $edited = true;
                }
            }
            unset($b);
            if ($loc === 'ro' || ($edited && ($request->input("translation_status.$loc") ?? 'lipsa') !== 'lipsa')) {
                $blocks[$loc] = $source;
            }
        }
        $page->saveWithRevision([
            'title' => $this->perLocale($data['title']), 'status' => $data['status'], 'legal_review' => (bool) ($data['legal_review'] ?? false), 'blocks' => $blocks,
            'seo' => array_filter(array_map(fn ($s) => array_filter(['title' => $s['title'] ?? null, 'description' => $s['description'] ?? null]), $data['seo'] ?? [])) ?: null,
            'translation_status' => $this->translationStatus($request, $page, $data),
        ], $request->user()->id);
        Audit::log('pagina.editata', $page);
        cache()->forget('nav.ro'); cache()->forget('nav.hu'); cache()->forget('nav.en');

        return back()->with('status', 'Pagina a fost salvată.');
    }

    public function restore(Request $request, ContentRevision $revision)
    {
        $model = $revision->subject;
        abort_unless($model && method_exists($model, 'restoreRevision'), 404);
        abort_unless($request->user()->allows($model instanceof Page ? 'content.edit' : 'catalog.edit'), 403);
        $model->restoreRevision($revision, $request->user()->id);
        Audit::log('versiune.restaurata', $model, ['revizie' => $revision->id]);

        return back()->with('status', 'Versiunea din '.$revision->created_at->format('d.m.Y H:i').' a fost restaurată.');
    }

    /** Stadiul traducerilor pe tot conținutul. */
    public function translations()
    {
        $rows = collect();
        foreach ([['Pagină', Page::all(), 'title', 'panou.pages.edit'], ['Colecție', Collection::all(), 'name', 'panou.collections.edit'], ['Produs', Product::all(), 'name', 'panou.products.edit']] as [$type, $items, $field, $route]) {
            foreach ($items as $m) {
                $rows->push(['type' => $type, 'name' => $m->tr($field, 'ro'), 'url' => route($route, $m), 'hu' => $m->translationState('hu'), 'en' => $m->translationState('en')]);
            }
        }
        $counts = fn (string $l) => $rows->countBy($l);

        return view('panou.catalog.translations', ['rows' => $rows, 'hu' => $counts('hu'), 'en' => $counts('en'), 'ui' => \App\Support\Settings::get('ui_translation_approved', [])]);
    }

    private function perLocale(array $in, bool $html = false): array
    {
        $out = [];
        foreach (self::LOCALES as $l) {
            $v = trim((string) ($in[$l] ?? ''));
            if ($v !== '') {
                $out[$l] = $html ? HtmlSanitizer::clean($v) : strip_tags($v);
            }
        }

        return $out;
    }

    /** Aprobarea unei traduceri (care face pagina indexabilă în acea limbă) cere permisiunea de traducere. */
    private function translationStatus(Request $request, $model, array $data): ?array
    {
        if (! $request->user()->allows('translations.edit')) {
            return $model->translation_status;
        }
        $st = $model->translation_status ?? [];
        foreach (['hu', 'en'] as $l) {
            if (isset($data['translation_status'][$l])) {
                $st[$l] = $data['translation_status'][$l];
            }
        }

        return $st ?: null;
    }
}
