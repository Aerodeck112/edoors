<?php

namespace App\Services\Assistant;

use App\Models\Collection;
use App\Models\KbChunk;
use App\Models\KbDocument;
use App\Models\Page;
use App\Models\Product;
use App\Support\Text;
use App\Support\Urls;
use Illuminate\Support\Facades\DB;

/**
 * Bază de cunoștințe compatibilă cu găzduirea partajată: fragmente + termeni normalizați în baza de date,
 * fără servicii externe. Doar documentele aprobate, publice și valabile sunt indexate și returnate.
 */
class KnowledgeBase
{
    private const STOP = ['si', 'sau', 'de', 'la', 'in', 'cu', 'pe', 'un', 'o', 'este', 'sunt', 'ce', 'care', 'cum', 'cat', 'pentru', 'din', 'am', 'ai', 'are', 'nu', 'da', 'se', 'sa', 'mai', 'imi', 'va', 'vreau', 'the', 'a', 'an', 'is', 'are', 'do', 'does', 'what', 'how', 'for', 'of', 'to', 'and', 'or', 'i', 'you', 'my', 'can', 'es', 'egy', 'az', 'hogy', 'van', 'nem', 'mit', 'mi', 'ez', 'meg', 'vagy', 'hogyan', 'mennyi', 'kell'];

    /** Sincronizează documentele derivate din conținutul publicat. Întoarce [create/actualizate, retrase]. */
    public function syncContent(): array
    {
        $seen = [];
        $changed = 0;
        $put = function (string $origin, $model, string $locale, string $title, string $path, string $body, int $priority) use (&$seen, &$changed) {
            $body = trim($body);
            if (mb_strlen($body) < 40) {
                return;
            }
            $doc = KbDocument::firstOrNew(['origin' => $origin, 'source_type' => $model::class, 'source_id' => $model->id, 'locale' => $locale]);
            $seen[] = [$model::class, $model->id, $locale];
            $hash = hash('sha256', $title."\n".$body);
            if ($doc->exists && $doc->body_hash === $hash && $doc->status === 'aprobat') {
                return;
            }
            // Conținutul deja publicat pe site este considerat aprobat; documentele manuale trec prin aprobare în panou.
            $doc->fill(['title' => $title, 'url' => Urls::path($path, $locale), 'body' => $body, 'visibility' => 'public', 'status' => 'aprobat',
                'priority' => $doc->priority ?: $priority, 'version' => ($doc->version ?? 0) + 1, 'approved_at' => now()])->save();
            $changed++;
        };
        foreach (array_keys(config('edoors.locales')) as $locale) {
            foreach (Page::where('status', 'published')->get() as $p) {
                if ($locale !== 'ro' && ! $p->hasTranslation($locale)) {
                    continue;
                }
                $put('pagina', $p, $locale, $p->tr('title', $locale) ?: 'eDoors', $p->path, self::blocksText($p->blocksFor($locale)), $p->template === 'legal' ? 30 : 60);
            }
            foreach (Collection::where('status', 'published')->get() as $c) {
                if ($locale !== 'ro' && ! $c->hasTranslation($locale)) {
                    continue;
                }
                $names = $c->products()->published()->limit(80)->get()->map(fn ($x) => $x->tr('name', $locale))->implode(', ');
                $put('colectie', $c, $locale, $c->tr('name', $locale), $c->path,
                    Text::plain($c->tr('intro', $locale))."\n".self::blocksText($c->blocks[$locale] ?? $c->blocks['ro'] ?? [])."\n".($names ? 'Modele: '.$names : ''), 55);
            }
            foreach (Product::published()->with('collection')->get() as $p) {
                if ($locale !== 'ro' && ! $p->hasTranslation($locale)) {
                    continue;
                }
                $specs = collect($p->specs ?? [])->map(fn ($s) => $s['label'].': '.$s['value'].(! empty($s['unit']) ? ' '.$s['unit'] : ''))->implode("\n");
                $put('produs', $p, $locale, $p->tr('name', $locale), $p->path,
                    trim($p->fullName($locale)."\n".($p->collection ? 'Colecție: '.$p->collection->tr('name', $locale) : '')."\n".Text::plain($p->tr('description', $locale))."\n".$specs), 50);
            }
        }
        // Retragere imediată: conținutul nepublicat dispare din index.
        $retired = 0;
        $keys = array_flip(array_map(fn ($s) => implode('|', $s), $seen));
        foreach (KbDocument::whereIn('origin', ['pagina', 'colectie', 'produs'])->where('status', 'aprobat')->get() as $doc) {
            if (! isset($keys[$doc->source_type.'|'.$doc->source_id.'|'.$doc->locale])) {
                $doc->update(['status' => 'retras']);
                $retired++;
            }
        }

        return [$changed, $retired, $this->reindex()];
    }

    /** Reindexare incrementală: doar documentele al căror conținut s-a schimbat; cele retrase își pierd fragmentele. */
    public function reindex(bool $force = false): int
    {
        $n = 0;
        foreach (KbDocument::query()->cursor() as $doc) {
            $n += (int) $this->reindexDocument($doc, $force);
        }

        return $n;
    }

    public function reindexDocument(KbDocument $doc, bool $force = false): bool
    {
        if (! $doc->isServable()) {
            $had = $doc->chunks()->exists();
            $doc->chunks()->delete();
            if ($had) {
                $doc->forceFill(['indexed_at' => null])->save();
            }

            return $had;
        }
        $hash = hash('sha256', $doc->title."\n".$doc->body);
        if (! $force && $doc->indexed_at && $doc->body_hash === $hash && $doc->chunks()->exists()) {
            return false;
        }
        DB::transaction(function () use ($doc, $hash) {
            $doc->chunks()->delete();
            foreach (self::chunk($doc->body) as $i => $text) {
                KbChunk::create(['kb_document_id' => $doc->id, 'locale' => $doc->locale, 'text' => $text,
                    'terms' => implode(' ', Text::terms($doc->title.' '.$text)), 'position' => $i, 'created_at' => now()]);
            }
            $doc->forceFill(['body_hash' => $hash, 'indexed_at' => now()])->save();
        });

        return true;
    }

    /**
     * @return array<int, array{text:string,title:string,url:?string,score:float,doc_id:int}>
     */
    public function search(string $query, string $locale, int $limit = 4): array
    {
        $terms = array_values(array_unique(array_filter(Text::terms($query), fn ($t) => mb_strlen($t) > 2 && ! in_array($t, self::STOP, true))));
        if ($terms === []) {
            return [];
        }
        $terms = array_slice($terms, 0, 10);
        $today = now()->toDateString();
        $rows = KbChunk::query()->join('kb_documents as d', 'd.id', '=', 'kb_chunks.kb_document_id')
            ->where('kb_chunks.locale', $locale)->where('d.status', 'aprobat')->where('d.visibility', 'public')
            ->where(fn ($q) => $q->whereNull('d.valid_from')->orWhere('d.valid_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('d.valid_until')->orWhere('d.valid_until', '>=', $today))
            ->where(function ($q) use ($terms) {
                foreach ($terms as $t) {
                    $q->orWhere('kb_chunks.terms', 'like', '%'.addcslashes(self::stem($t), '%_\\').'%');
                }
            })
            ->limit(400)->get(['kb_chunks.text', 'kb_chunks.terms', 'd.id as doc_id', 'd.title', 'd.url', 'd.priority']);
        $out = [];
        foreach ($rows as $r) {
            $hay = ' '.$r->terms.' ';
            $title = ' '.implode(' ', Text::terms($r->title)).' ';
            $score = 0;
            $matched = 0;
            foreach ($terms as $t) {
                $s = self::stem($t);
                if (str_contains($hay, ' '.$s)) {
                    $matched++;
                    $score += 1 + min(mb_strlen($s), 10) / 10 + (str_contains($title, ' '.$s) ? 1.5 : 0);
                }
            }
            if ($matched === 0) {
                continue;
            }
            $score *= ($matched / count($terms)) * (0.6 + $r->priority / 125);
            $out[] = ['text' => $r->text, 'title' => $r->title, 'url' => $r->url, 'score' => round($score, 3), 'doc_id' => (int) $r->doc_id];
        }
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);
        // Cel mult un fragment per document, ca sursele să fie diverse.
        $uniq = [];
        foreach ($out as $o) {
            $uniq[$o['doc_id']] ??= $o;
        }

        return array_slice(array_values($uniq), 0, $limit);
    }

    /** Rădăcină simplă: taie terminațiile frecvente, ca „ușile”, „uși” și „ușă” să se potrivească. */
    public static function stem(string $t): string
    {
        return mb_strlen($t) > 5 ? mb_substr($t, 0, mb_strlen($t) - 2) : (mb_strlen($t) > 3 ? mb_substr($t, 0, mb_strlen($t) - 1) : $t);
    }

    public static function chunk(string $body, int $size = 520): array
    {
        $parts = preg_split('/\n\s*\n|\r\n\r\n|(?<=[.!?])\s{2,}/u', trim($body)) ?: [];
        $chunks = [];
        $cur = '';
        foreach ($parts as $p) {
            $p = Text::squash($p);
            if ($p === '') {
                continue;
            }
            while (mb_strlen($p) > $size * 1.6) {
                $cut = mb_strrpos(mb_substr($p, 0, $size), ' ') ?: $size;
                $chunks[] = trim($cur.' '.mb_substr($p, 0, $cut));
                $cur = '';
                $p = mb_substr($p, $cut);
            }
            if ($cur !== '' && mb_strlen($cur) + mb_strlen($p) > $size) {
                $chunks[] = $cur;
                $cur = '';
            }
            $cur = trim($cur."\n".$p);
        }
        if ($cur !== '') {
            $chunks[] = $cur;
        }

        return $chunks;
    }

    public static function blocksText(array $blocks): string
    {
        $out = [];
        array_walk_recursive($blocks, function ($v, $k) use (&$out) {
            if (is_string($v) && in_array($k, ['text', 'html', 'title', 'question', 'answer', 'caption', 'label'], true) && trim($v) !== '') {
                $out[] = $k === 'html' ? preg_replace('/[ \t]+/', ' ', trim(html_entity_decode(strip_tags(preg_replace('#</(p|li|h\d|div|tr)>|<br\s*/?>#i', "\n\n", $v)), ENT_QUOTES | ENT_HTML5))) : $v;
            }
        });

        return implode("\n\n", $out);
    }
}
