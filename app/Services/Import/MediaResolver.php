<?php

namespace App\Services\Import;

use App\Models\Media;

class MediaResolver
{
    private array $byUrl = [];

    private array $byId = [];

    public array $missing = [];

    public function __construct()
    {
        foreach (Media::query()->get(['id', 'source_url', 'source_id']) as $m) {
            if ($m->source_url) {
                $this->byUrl[$this->key($m->source_url)] = $m->id;
            }
            if ($m->source_id) {
                $this->byId[$m->source_id] = $m->id;
            }
        }
        // Aliasuri: URL-uri și ID-uri vechi ale fișierelor cu același conținut (păstrate o singură dată).
        foreach (\App\Models\ImportItem::whereIn('source_type', ['media', 'media-id'])->get(['source_type', 'source_key', 'target_id']) as $a) {
            if ($a->source_type === 'media') {
                $this->byUrl[$this->key($a->source_key)] ??= $a->target_id;
            } else {
                $this->byId[(int) $a->source_key] ??= $a->target_id;
            }
        }
    }

    private function key(string $url): string
    {
        return strtolower(rawurldecode(parse_url($url, PHP_URL_PATH) ?? $url));
    }

    public function resolve(?array $ref): ?int
    {
        if (! $ref || empty($ref['src'])) {
            return null;
        }
        if (! empty($ref['wp_id']) && isset($this->byId[$ref['wp_id']])) {
            return $this->byId[$ref['wp_id']];
        }
        $k = $this->key($ref['src']);
        $candidates = [$k, preg_replace('/-\d+x\d+(\.[a-z]+)$/', '$1', $k), preg_replace('/-scaled(\.[a-z]+)$/', '$1', $k)];
        foreach ($candidates as $c) {
            if (isset($this->byUrl[$c])) {
                return $this->byUrl[$c];
            }
        }
        $this->missing[$ref['src']] = true;

        return null;
    }

    /** Înlocuiește recursiv referințele {src, wp_id, alt} cu {media_id, src, alt}. */
    public function resolveBlocks(array $blocks): array
    {
        array_walk($blocks, function (&$b) {
            foreach (['image'] as $k) {
                if (isset($b[$k]) && is_array($b[$k])) {
                    $b[$k]['media_id'] = $this->resolve($b[$k]);
                }
            }
            foreach (['items', 'images'] as $list) {
                foreach ($b[$list] ?? [] as $i => $item) {
                    if (isset($item['image']) && is_array($item['image'])) {
                        $b[$list][$i]['image']['media_id'] = $this->resolve($item['image']);
                    } elseif (isset($item['src'])) {
                        $b[$list][$i]['media_id'] = $this->resolve($item);
                    }
                }
            }
        });

        return $blocks;
    }
}
