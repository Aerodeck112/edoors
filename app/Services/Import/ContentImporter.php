<?php

namespace App\Services\Import;

use App\Models\Collection;
use App\Models\ImportItem;
use App\Models\ImportRun;
use App\Models\Page;
use App\Models\Product;
use App\Models\UrlEntry;
use App\Support\Text;
use Illuminate\Support\Carbon;

/**
 * Import selectiv, repetabil, din exportul REST public al WordPress (wpjson/pages*.json) + inventarul parcurs.
 * Identificatori stabili: ID-ul paginii WordPress. A doua rulare nu dublează nimic; editările locale nu sunt suprascrise.
 */
class ContentImporter
{
    public const LISTING_KINDS = [
        'usi-interior-edoors' => 'usi-interior', 'usi-interior-polonia' => 'usi-interior', 'porta-doors' => 'usi-interior',
        'usi-turenwerke' => 'usi-interior', 'usi-aplot-metalice-pentru-intrare-in-apartament' => 'usi-metalice-apartament',
        'clante' => 'feronerie', 'parchet' => 'pardoseli', 'spc' => 'pardoseli', 'panouri-decorative' => 'panouri', 'riflaje-2' => 'riflaje',
    ];

    public const TEMPLATES = ['' => 'home', 'contact' => 'contact', 'cere-o-oferta' => 'oferta', 'configurator' => 'configurator', 'usi' => 'catalog'];

    public const LEGAL = ['politica-de-confidentialitate', 'politica-de-retur-si-garantie', 'politica-de-livrare-si-ridicare',
        'politica-de-rambursari-si-returnari', 'termeni-si-conditii'];

    /** Pagini de sistem WooCommerce: magazinul nu are produse publice (0 în wc/store la 30.12.2026). Decizie de rutare în DECIZII.md. */
    public const RETIRED = ['cos' => 'cere-o-oferta', 'finalizare' => 'cere-o-oferta', 'contul-meu' => 'cere-o-oferta', 'magazin' => 'usi',
        'blog' => null, 'parchet-2' => 'parchet'];

    private const EDOORS_FAMILIES = ['mira-2-dungi' => 'Mira 2 dungi', 'mira' => 'Mira', 'epica' => 'Epica', 'greta' => 'Greta', 'linneya' => 'Linneya'];

    private ?int $mediaFingerprint = null;

    public array $stats = ['creat' => 0, 'actualizat' => 0, 'neschimbat' => 0, 'protejat-editare-locala' => 0, 'eroare' => 0];

    public array $errors = [];

    public array $log = [];

    private array $pages = [];

    private array $cardIndex = [];   // path produs => [collection path, title, subtitle, sort]

    public function __construct(private ElementorParser $parser, private MediaResolver $media) {}

    public function load(string $dir): int
    {
        foreach (glob(rtrim($dir, '/').'/wpjson/pages*.json') as $f) {
            foreach (json_decode(file_get_contents($f), true) ?: [] as $p) {
                $p['_path'] = trim(rawurldecode(parse_url($p['link'], PHP_URL_PATH) ?? ''), '/');
                $this->pages[$p['id']] = $p;
            }
        }
        ksort($this->pages);

        return count($this->pages);
    }

    public function run(ImportRun $run, ?int $limit = null, ?int $onlyId = null): void
    {
        // 1. Analiză: blocuri pentru fiecare pagină, apoi identificarea listărilor și a produselor.
        $parsed = [];
        foreach ($this->pages as $id => $p) {
            $parsed[$id] = $this->parser->parse($p['content']['rendered'] ?? '');
        }
        $listings = [];
        foreach ($this->pages as $id => $p) {
            $cards = 0;
            foreach ($parsed[$id] as $b) {
                if ($b['type'] === 'cards' && $b['style'] === 'products') {
                    $cards += count($b['items']);
                }
            }
            if (isset(self::LISTING_KINDS[$p['_path']]) || ($cards >= 3 && $p['_path'] !== '')) {
                $listings[$id] = true;
            }
        }
        foreach (array_keys($listings) as $id) {
            $sort = 0;
            foreach ($parsed[$id] as $b) {
                if ($b['type'] !== 'cards') {
                    continue;
                }
                foreach ($b['items'] as $item) {
                    $target = \App\Support\Urls::internalPath($item['href'] ?? '');
                    if ($target !== null && $target !== '' && ! isset($this->cardIndex[$target])) {
                        $this->cardIndex[$target] = ['collection' => $this->pages[$id]['_path'], 'title' => $item['title'], 'subtitle' => $item['subtitle'], 'sort' => $sort++];
                    }
                }
            }
        }

        // 2. Colecții întâi (produsele au nevoie de ele), apoi produse și pagini.
        $order = array_merge(array_keys($listings), array_diff(array_keys($this->pages), array_keys($listings)));
        $done = 0;
        foreach ($order as $id) {
            if ($onlyId && $id !== $onlyId) {
                continue;
            }
            if ($limit && $done >= $limit) {
                break;
            }
            $p = $this->pages[$id];
            try {
                $blocks = $this->media->resolveBlocks($parsed[$id]);
                $kind = isset($listings[$id]) ? 'collection' : ($this->isProduct($p) ? 'product' : 'page');
                $action = match ($kind) {
                    'collection' => $this->importCollection($p, $blocks, $run),
                    'product' => $this->importProduct($p, $blocks, $run),
                    default => $this->importPage($p, $blocks, $run),
                };
                $this->stats[$action]++;
                $this->log[] = [$id, $p['_path'], $kind, $action];
                $done++;
            } catch (\Throwable $e) {
                $this->stats['eroare']++;
                $this->errors[] = ['id' => $id, 'path' => $p['_path'], 'error' => $e->getMessage()];
            }
        }
    }

    private function isProduct(array $p): bool
    {
        $path = $p['_path'];
        if (isset(self::TEMPLATES[$path]) || isset(self::RETIRED[$path]) || in_array($path, self::LEGAL, true)) {
            return false;
        }
        if (isset($this->cardIndex[$path])) {
            return true;
        }
        $parent = $this->pages[$p['parent']]['_path'] ?? null;
        if (in_array($parent, ['usi-interior-edoors', 'usi-interior-polonia'], true)) {
            return true;
        }

        return (bool) preg_match('#^(manere-usi-|maner-|butoni-usi-|parchet-spc-|panou-|profil-j-|previous-next-profil)#', $path);
    }

    private function sourceHash(array $p): string
    {
        return hash('sha256', json_encode([$p['title']['rendered'], $p['content']['rendered'], $p['status'], $p['link'], $this->cardIndex[$p['_path']] ?? null, 'v3',
            // Biblioteca media face parte din sursă: fișierele recuperate ulterior se atașează la următorul import.
            $this->mediaFingerprint ??= \App\Models\ImportItem::where('source_type', 'media')->count()]));
    }

    /** @return array{0: ?string, 1: ?\Illuminate\Database\Eloquent\Model} [acțiune dacă se oprește aici, model existent] */
    private function gate(string $type, array $p, string $hash, ?\Illuminate\Database\Eloquent\Model $existing): ?string
    {
        if (! $existing) {
            return null;
        }
        if ($existing->source_hash === $hash) {
            return 'neschimbat';
        }
        if ($existing->locally_edited_at !== null) {
            // Sursa s-a schimbat, dar înregistrarea a fost editată în panou: nu suprascriem, doar semnalăm.
            $this->errors[] = ['id' => $p['id'], 'path' => $p['_path'], 'error' => 'Sursa s-a modificat după o editare locală; verificați manual (nu a fost suprascris).'];

            return 'protejat-editare-locala';
        }

        return null;
    }

    private function track(string $type, array $p, $model, string $hash, string $action, ImportRun $run): void
    {
        ImportItem::updateOrCreate(['source_type' => $type, 'source_key' => (string) $p['id']], [
            'target_type' => $model->getMorphClass(), 'target_id' => $model->getKey(), 'source_hash' => $hash,
            'last_action' => $action, 'import_run_id' => $run->id,
        ]);
        $this->urlEntry($p, $model);
    }

    private function importCollection(array $p, array $blocks, ImportRun $run): string
    {
        $hash = $this->sourceHash($p);
        $existing = Collection::where('source_id', $p['id'])->first();
        if ($stop = $this->gate('wp-page', $p, $hash, $existing)) {
            return $stop;
        }
        $title = $this->title($p);
        $cover = null;
        $intro = null;
        $rest = [];
        foreach ($blocks as $b) {
            if ($b['type'] === 'cards' && $b['style'] === 'products') {
                $cover ??= $b['items'][0]['image']['media_id'] ?? null;

                continue; // cardurile devin produse; ordinea lor se păstrează în products.sort
            }
            if ($b['type'] === 'heading' && Text::normalize($b['text']) === Text::normalize($title)) {
                continue; // titlul paginii este redat ca H1
            }
            if ($intro === null && $b['type'] === 'text' && ! $rest) {
                $intro = $b['html'];

                continue;
            }
            if ($b['type'] === 'image') {
                $cover ??= $b['image']['media_id'] ?? null;
            }
            $rest[] = $b;
        }
        $data = [
            'path' => $p['_path'], 'kind' => self::LISTING_KINDS[$p['_path']] ?? 'usi-interior', 'name' => ['ro' => $title],
            'intro' => $intro ? ['ro' => $intro] : null, 'blocks' => ['ro' => $rest], 'cover_media_id' => $cover,
            'status' => 'published', 'source_id' => $p['id'], 'source_hash' => $hash, 'source_modified_at' => Carbon::parse($p['modified_gmt'], 'UTC'),
            'seo' => ['description' => ['ro' => $this->excerpt($p)]],
        ];
        $c = $existing ?? new Collection;
        $c->fill($data)->save();
        $this->track('wp-page', $p, $c, $hash, $existing ? 'actualizat' : 'creat', $run);

        return $existing ? 'actualizat' : 'creat';
    }

    private function importProduct(array $p, array $blocks, ImportRun $run): string
    {
        $hash = $this->sourceHash($p);
        $existing = Product::where('source_id', $p['id'])->first();
        if ($stop = $this->gate('wp-page', $p, $hash, $existing)) {
            return $stop;
        }
        $title = $this->title($p);
        $path = $p['_path'];
        $card = $this->cardIndex[$path] ?? null;
        $parentPath = $this->pages[$p['parent']]['_path'] ?? null;
        $collection = Collection::where('path', $card['collection'] ?? $parentPath ?? $this->guessCollection($path))->first();

        $main = null;
        $gallery = [];
        $html = '';
        foreach ($blocks as $b) {
            if ($b['type'] === 'image' && $main === null) {
                $main = $b['image'];
            } elseif ($b['type'] === 'image') {
                $gallery[] = $b['image'] + ['role' => 'gallery'];
            } elseif ($b['type'] === 'gallery') {
                foreach ($b['items'] as $i) {
                    $gallery[] = $i + ['role' => 'gallery'];
                }
            } elseif ($b['type'] === 'text') {
                $html .= $b['html'];
            } elseif ($b['type'] === 'heading' && Text::normalize($b['text']) !== Text::normalize($title)) {
                $html .= '<h3>'.e($b['text']).'</h3>';
            }
        }
        [$type, $family, $finish] = $this->classify($path, $title, $card, $collection?->path);
        // La «Uși Polonia» galeria mică reprezintă finisajele disponibile ale modelului (nume din fișierul sursă).
        $isFinishGallery = $collection?->path === 'usi-interior-polonia';

        $data = [
            'collection_id' => $collection?->id, 'path' => $path, 'name' => ['ro' => $title],
            'subtitle' => null, 'family' => $family, 'finish' => $finish, 'type' => $type,
            'has_glass' => $type === 'usa-interior' ? (bool) preg_match('/sticl/i', $path.' '.$title) : null,
            'description' => ['ro' => $html], 'main_media_id' => $main['media_id'] ?? null,
            'sort' => $card['sort'] ?? 1000, 'status' => 'published',
            'source_id' => $p['id'], 'source_hash' => $hash, 'source_modified_at' => Carbon::parse($p['modified_gmt'], 'UTC'),
            'seo' => ['description' => ['ro' => $this->excerpt($p)], 'card_title' => $card['title'] ?? null, 'card_subtitle' => $card['subtitle'] ?? null],
        ];
        $prod = $existing ?? new Product;
        $prod->fill($data)->save();
        $sync = [];
        foreach ($gallery as $i => $g) {
            if (! empty($g['media_id']) && ! isset($sync[$g['media_id']])) {
                $label = $isFinishGallery ? $this->finishLabel($g['src']) : ($g['caption'] ?? null);
                $sync[$g['media_id']] = ['role' => $isFinishGallery ? 'finish' : 'gallery', 'sort' => $i, 'label' => $label];
            }
        }
        $prod->media()->sync($sync);
        $this->track('wp-page', $p, $prod, $hash, $existing ? 'actualizat' : 'creat', $run);

        return $existing ? 'actualizat' : 'creat';
    }

    private function importPage(array $p, array $blocks, ImportRun $run): string
    {
        $hash = $this->sourceHash($p);
        $existing = Page::where('source_id', $p['id'])->first();
        if ($stop = $this->gate('wp-page', $p, $hash, $existing)) {
            return $stop;
        }
        $path = $p['_path'];
        $retired = array_key_exists($path, self::RETIRED);
        $data = [
            'path' => $path, 'template' => self::TEMPLATES[$path] ?? (in_array($path, self::LEGAL, true) ? 'legal' : 'standard'),
            'title' => ['ro' => $this->title($p)], 'blocks' => ['ro' => $blocks],
            'status' => $retired ? 'retired' : 'published', 'legal_review' => in_array($path, self::LEGAL, true),
            'source_id' => $p['id'], 'source_hash' => $hash, 'source_modified_at' => Carbon::parse($p['modified_gmt'], 'UTC'),
            'seo' => ['description' => ['ro' => $this->excerpt($p)]],
        ];
        $page = $existing ?? new Page;
        $page->fill($data)->save();
        $this->track('wp-page', $p, $page, $hash, $existing ? 'actualizat' : 'creat', $run);

        return $existing ? 'actualizat' : 'creat';
    }

    private function urlEntry(array $p, $model): void
    {
        $path = $p['_path'];
        $retired = array_key_exists($path, self::RETIRED);
        $target = self::RETIRED[$path] ?? null;
        $entry = UrlEntry::firstOrNew(['path' => $path, 'locale' => 'ro']);
        $entry->fill([
            'type' => match (true) { $model instanceof Product => 'produs', $model instanceof Collection => 'colectie', default => 'pagina' },
            'subject_type' => $model->getMorphClass(), 'subject_id' => $model->getKey(),
            'old_url' => $p['link'], 'source_id' => $p['id'], 'title' => $this->title($p),
            'old_status' => 200, 'lastmod' => Carbon::parse($p['modified_gmt'], 'UTC'),
        ]);
        if (! $entry->exists) {
            $entry->fill([
                'action' => $retired ? ($target ? 'redirect' : 'retras') : 'pastrat',
                'redirect_to' => $retired && $target ? '/'.$target.'/' : null,
                'indexable' => ! $retired, 'in_sitemap' => ! $retired,
                'reason' => $retired ? 'Pagină de sistem WooCommerce/goală; magazin fără produse publice — decizie de confirmat' : 'URL păstrat identic',
            ]);
        }
        $entry->save();
    }

    private function title(array $p): string
    {
        return Text::squash(html_entity_decode($p['title']['rendered'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function excerpt(array $p): ?string
    {
        $t = Text::squash(Text::plain(preg_replace('/\[&hellip;\]|\[…\]/u', '', $p['excerpt']['rendered'] ?? '')));

        return $t === '' ? null : mb_substr($t, 0, 300);
    }

    private function guessCollection(string $path): ?string
    {
        return match (true) {
            (bool) preg_match('#^(manere-usi-|maner-|butoni-usi-)#', $path) => 'clante',
            str_starts_with($path, 'parchet-spc-rigid') => 'parchet',
            str_starts_with($path, 'parchet-spc') => 'spc',
            (bool) preg_match('#^(panou-|profil-j-|previous-next-profil)#', $path) => 'panouri-decorative',
            default => null,
        };
    }

    /** @return array{0:string,1:?string,2:?string} tip, familie (model), finisaj — derivate doar din slug/titlu/card */
    private function classify(string $path, string $title, ?array $card, ?string $collection): array
    {
        $slug = basename($path);
        if (preg_match('#^(manere-usi-|maner-|butoni-usi-)#', $slug) || $collection === 'clante' || ($collection === 'usi-interior-polonia' && $slug === 'clante')) {
            $family = $card['title'] ?? null;
            $family = $family ? trim(preg_replace('/^(Manere usi|Maner|Butoni usi)\s+/iu', '', $family)) : null;

            return ['feronerie', $family ?: null, $card['subtitle'] ?? null];
        }
        if (str_starts_with($slug, 'parchet-')) {
            return ['parchet-spc', null, null];
        }
        if (str_starts_with($slug, 'panou-')) {
            return ['panou', null, null];
        }
        if (preg_match('#profil-j#', $slug)) {
            return ['profil', null, null];
        }
        if (preg_match('#^usa-interioara-(.+)$#', $slug, $m)) {
            foreach (self::EDOORS_FAMILIES as $k => $name) {
                if (str_starts_with($m[1], $k.'-')) {
                    return ['usa-interior', $name, ucfirst(str_replace('-', ' ', substr($m[1], strlen($k) + 1)))];
                }
            }
        }
        if (preg_match('#^usa-de-interior-([a-z]+(?:-\d+)?)-(.+)$#', $slug, $m)) {
            return ['usa-interior', ucwords(str_replace('-', ' ', $m[1])), ucfirst(str_replace('-', ' ', preg_replace('/-(cu-sticla.*|plin)$/', '', $m[2])))];
        }
        if (preg_match('#^(.+?)-(line-)?model-#', $slug, $m)) {
            return ['usa-interior', ucwords(str_replace('-', ' ', $m[1])).(empty($m[2]) ? '' : ' line'), null];
        }

        return ['usa-interior', null, null];
    }

    private function finishLabel(string $src): ?string
    {
        $name = pathinfo(parse_url($src, PHP_URL_PATH), PATHINFO_FILENAME);
        $name = preg_replace('/(-\d+x\d+)+(-\d+)*$/', '', $name);
        $name = preg_replace('/-\d+(-\d+)*$/', '', $name);
        $name = trim(str_replace('-', ' ', $name));

        return $name === '' ? null : mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
    }
}
