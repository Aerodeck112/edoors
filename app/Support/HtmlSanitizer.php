<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitizare pe listă albă pentru conținut importat sau editat în panou.
 * Nu păstrează scripturi, stiluri, atribute de eveniment, iframe-uri sau URL-uri cu scheme nepermise.
 */
class HtmlSanitizer
{
    private const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'a', 'table', 'thead', 'tbody',
        'tr', 'td', 'th', 'blockquote', 'sup', 'sub'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'noscript', 'template', 'svg', 'math',
        'link', 'meta', 'base', 'button', 'input', 'select', 'textarea'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        @$doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $root = $doc->getElementById('__root');
        if (! $root) {
            return e(strip_tags($html));
        }
        $out = self::children($root);
        $out = preg_replace('#(<br\s*/?>\s*){3,}#', '<br><br>', $out);
        $out = preg_replace('#<p>(\s|&nbsp;|<br\s*/?>)*</p>#u', '', $out);

        return trim($out);
    }

    private static function children(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= self::node($child);
        }

        return $out;
    }

    private static function node(DOMNode $n): string
    {
        if ($n->nodeType === XML_TEXT_NODE || $n->nodeType === XML_CDATA_SECTION_NODE) {
            return htmlspecialchars($n->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (! $n instanceof DOMElement) {
            return '';
        }
        $tag = strtolower($n->tagName);
        if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
            return '';
        }
        $inner = self::children($n);
        if ($tag === 'h1') {
            $tag = 'h2';
        }
        if (in_array($tag, ['h5', 'h6'], true)) {
            $tag = 'h4';
        }
        if ($tag === 'div') {
            return trim($inner) === '' ? '' : $inner."\n";
        }
        if (! in_array($tag, self::ALLOWED, true)) {
            return $inner;
        }
        if ($tag === 'br') {
            return '<br>';
        }
        $attrs = '';
        if ($tag === 'a') {
            $href = self::safeUrl($n->getAttribute('href'));
            if ($href === null) {
                return $inner;
            }
            $attrs = ' href="'.htmlspecialchars($href, ENT_QUOTES, 'UTF-8').'"';
            if (preg_match('#^https?://#i', $href) && ! Urls::internalPath($href)) {
                $attrs .= ' rel="noopener nofollow" target="_blank"';
            }
        }
        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $a) {
                if (ctype_digit($n->getAttribute($a))) {
                    $attrs .= ' '.$a.'="'.min(20, (int) $n->getAttribute($a)).'"';
                }
            }
        }

        return "<$tag$attrs>$inner</$tag>";
    }

    public static function safeUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        $probe = preg_replace('/[\x00-\x20]+/', '', $url);
        if ($probe === '' || ! preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#)#i', $probe)) {
            return null;
        }
        // Linkurile interne ale site-ului vechi devin căi relative la noul site.
        $internal = Urls::internalPath($url);
        if ($internal !== null && preg_match('#^https?://#i', $url)) {
            return $internal === '' ? '/' : '/'.$internal.'/';
        }

        return $url;
    }
}
