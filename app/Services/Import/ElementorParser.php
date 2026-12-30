<?php

namespace App\Services\Import;

use App\Support\HtmlSanitizer;
use App\Support\Text;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Transformă HTML-ul randat de Elementor (din exportul REST public sau din backup) în blocuri de date.
 * Nu copiază scripturi, stiluri sau HTML activ: textul trece prin HtmlSanitizer, imaginile devin referințe media.
 */
class ElementorParser
{
    /** @return array<int, array> blocuri în ordinea din pagină */
    public function parse(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        @$doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xp = new DOMXPath($doc);
        $widgets = $xp->query('//*[@data-widget_type][not(ancestor::*[@data-widget_type])]');
        $blocks = [];
        if ($widgets->length === 0) {
            // Pagină fără Elementor (editor clasic): un singur bloc de text.
            $clean = HtmlSanitizer::clean($html);

            return $clean === '' ? [] : [['type' => 'text', 'html' => $clean]];
        }
        foreach ($widgets as $w) {
            $block = $this->widget($w, $xp, $doc);
            if ($block === null) {
                continue;
            }
            $last = count($blocks) - 1;
            if ($block['type'] === 'cards' && $last >= 0 && $blocks[$last]['type'] === 'cards' && $blocks[$last]['style'] === $block['style']) {
                $blocks[$last]['items'] = array_merge($blocks[$last]['items'], $block['items']);

                continue;
            }
            $blocks[] = $block;
        }

        return $blocks;
    }

    private function widget(DOMElement $w, DOMXPath $xp, DOMDocument $doc): ?array
    {
        $type = explode('.', $w->getAttribute('data-widget_type'))[0];
        $text = fn (?\DOMNode $n) => $n ? Text::squash($n->textContent) : '';
        $first = fn (string $q) => $xp->query($q, $w)->item(0);
        $inner = function (?\DOMNode $n) use ($doc) {
            $h = '';
            foreach ($n?->childNodes ?? [] as $c) {
                $h .= $doc->saveHTML($c);
            }

            return $h;
        };

        switch ($type) {
            case 'heading':
            case 'moore_elementor_heading':
                $h = $first('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6');
                $t = $text($h ?: $w);
                if ($t === '') {
                    return null;
                }
                $a = $h ? $xp->query('.//a[@href]', $h)->item(0) : null;

                return ['type' => 'heading', 'level' => $h ? min(4, max(2, (int) substr($h->nodeName, 1))) : 2, 'text' => $t,
                    'href' => $a ? HtmlSanitizer::safeUrl($a->getAttribute('href')) : null];

            case 'text-editor':
                $clean = HtmlSanitizer::clean($inner($w));

                return $clean === '' ? null : ['type' => 'text', 'html' => $clean];

            case 'image':
                $img = $first('.//img');
                if (! $img) {
                    return null;
                }
                $a = $first('.//a[@href]');

                return ['type' => 'image', 'image' => $this->img($img), 'href' => $a ? HtmlSanitizer::safeUrl($a->getAttribute('href')) : null];

            case 'image-gallery':
                $items = [];
                foreach ($xp->query('.//img', $w) as $img) {
                    $ref = $this->img($img);
                    $link = $img->parentNode instanceof DOMElement && $img->parentNode->nodeName === 'a' ? $img->parentNode->getAttribute('href') : '';
                    if (preg_match('#/wp-content/uploads/.+\.(jpe?g|png|webp|gif|bmp)$#i', $link)) {
                        $ref['src'] = $link;       // originalul către care trimite miniatura
                    }
                    $cap = $xp->query('ancestor::figure//figcaption', $img)->item(0);
                    $ref['caption'] = $cap ? $text($cap) : null;
                    $items[] = $ref;
                }

                return $items ? ['type' => 'gallery', 'items' => $items] : null;

            case 'moore_elementor_box_feature2':
            case 'moore_elementor_gallery_category':
            case 'moore_elementor_text_list':
                $a = $first('.//a[@href]');
                $img = $first('.//img');
                $title = $first('.//*[contains(@class,"title")]');
                $sub = $first('.//*[contains(@class,"sub-title") or contains(@class,"subtitle") or contains(@class,"sub_title") or contains(@class,"desc")]');
                $full = $text($w);
                $t = $title ? $text($title) : $full;
                $s = $sub ? $text($sub) : '';
                if ($s === '' && $t !== '' && $full !== $t && str_starts_with($full, $t)) {
                    $s = trim(mb_substr($full, mb_strlen($t)));
                }
                if ($s !== '' && str_ends_with($t, $s) && $t !== $s) {
                    $t = trim(mb_substr($t, 0, mb_strlen($t) - mb_strlen($s)));
                }

                return ['type' => 'cards', 'style' => $type === 'moore_elementor_text_list' ? 'links' : 'products', 'items' => [[
                    'href' => $a ? HtmlSanitizer::safeUrl(trim($a->getAttribute('href'))) : null,
                    'image' => $img ? $this->img($img) : null, 'title' => $t, 'subtitle' => $s ?: null,
                ]]];

            case 'button':
                $a = $first('.//a[@href]');
                $href = $a ? HtmlSanitizer::safeUrl($a->getAttribute('href')) : null;

                return $href && $text($a) !== '' ? ['type' => 'button', 'href' => $href, 'label' => $text($a)] : null;

            case 'video':
                $settings = json_decode(html_entity_decode($w->getAttribute('data-settings')), true) ?: [];
                $url = $settings['youtube_url'] ?? $settings['vimeo_url'] ?? ($settings['hosted_url']['url'] ?? null);
                if (! $url && ($v = $first('.//video[@src]|.//source[@src]|.//iframe[@src]'))) {
                    $url = $v->getAttribute('src');
                }

                return $url && preg_match('#^https://#', $url) ? ['type' => 'video', 'url' => $url] : null;

            case 'google_maps':
                $iframe = $first('.//iframe');
                $q = null;
                if ($iframe && preg_match('/[?&]q=([^&]+)/', $iframe->getAttribute('src'), $m)) {
                    $q = urldecode($m[1]);
                }

                return ['type' => 'map', 'query' => $q, 'title' => $iframe?->getAttribute('title') ?: null];

            case 'counter':
                $num = $first('.//*[contains(@class,"elementor-counter-number")][@data-to-value]');
                $prefix = $text($first('.//*[contains(@class,"elementor-counter-number-prefix")]'));
                $suffix = $text($first('.//*[contains(@class,"elementor-counter-number-suffix")]'));
                $label = $text($first('.//*[contains(@class,"elementor-counter-title")]'));

                return ['type' => 'counter', 'value' => trim($prefix.($num ? $num->getAttribute('data-to-value') : '').$suffix), 'label' => $label];

            case 'moore_elementor_testimonial':
                $items = [];
                foreach ($xp->query('.//*[contains(@class,"item")][.//h2 or .//h3]', $w) as $item) {
                    $h = $xp->query('.//h2|.//h3', $item)->item(0);
                    $clone = $item->cloneNode(true);
                    foreach (iterator_to_array($clone->getElementsByTagName($h->nodeName)) as $rm) {
                        $rm->parentNode->removeChild($rm);
                    }
                    $body = HtmlSanitizer::clean($inner($clone));
                    $key = md5($text($h).$body);
                    $items[$key] = ['title' => $text($h), 'html' => $body];
                }

                return $items ? ['type' => 'guide', 'items' => array_values($items)] : $this->fallback($w, $inner);

            case 'shortcode':
                if ($first('.//*[contains(@class,"edhp")]')) {
                    return ['type' => 'hero'];
                }
                if ($first('.//*[contains(@class,"edmc-shell")]')) {
                    return ['type' => 'lead_form'];
                }

                return $this->fallback($w, $inner);

            case 'spacer':
            case 'divider':
                return null;

            default:
                return $this->fallback($w, $inner);
        }
    }

    /** Widget necunoscut: păstrăm textul sanitizat și imaginile, marcat pentru verificare manuală. */
    private function fallback(DOMElement $w, callable $inner): ?array
    {
        $clean = HtmlSanitizer::clean($inner($w));
        $imgs = [];
        foreach ($w->getElementsByTagName('img') as $img) {
            $imgs[] = $this->img($img);
        }
        if ($clean === '' && ! $imgs) {
            return null;
        }

        return ['type' => 'text', 'html' => $clean, 'images' => $imgs, 'source_widget' => $w->getAttribute('data-widget_type')];
    }

    private function img(DOMElement $img): array
    {
        $src = $img->getAttribute('data-src') ?: $img->getAttribute('src');
        $id = preg_match('/wp-image-(\d+)/', $img->getAttribute('class'), $m) ? (int) $m[1] : null;

        return ['src' => html_entity_decode($src), 'wp_id' => $id, 'alt' => trim($img->getAttribute('alt')) ?: null];
    }

    /** Text simplu al blocurilor, pentru comparația de conținut și baza de cunoștințe. */
    public static function blocksToText(array $blocks): string
    {
        $out = [];
        foreach ($blocks as $b) {
            switch ($b['type']) {
                case 'heading': $out[] = $b['text']; break;
                case 'text': $out[] = Text::plain($b['html']); break;
                case 'cards': foreach ($b['items'] as $i) { $out[] = trim($i['title'].' '.($i['subtitle'] ?? '')); } break;
                case 'button': $out[] = $b['label']; break;
                case 'counter': $out[] = trim($b['value'].' '.$b['label']); break;
                case 'guide': foreach ($b['items'] as $i) { $out[] = $i['title']; $out[] = Text::plain($i['html']); } break;
                case 'gallery': foreach ($b['items'] as $i) { if (! empty($i['caption'])) { $out[] = $i['caption']; } } break;
            }
        }

        return implode("\n", array_filter($out, fn ($s) => $s !== ''));
    }
}
