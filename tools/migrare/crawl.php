<?php
/**
 * Inventar public eDoors — parcurgere moderată, doar citire (GET), fără ocolirea verificărilor de acces.
 * Utilizare: php tools/migrare/crawl.php <director-ieșire> [--max=1500] [--delay-ms=600] [--media]
 * Reluabil: paginile deja salvate nu se descarcă din nou.
 */
declare(strict_types=1);

$out = $argv[1] ?? null;
if (!$out) { fwrite(STDERR, "Lipsește directorul de ieșire\n"); exit(1); }
$opt = ['max' => 1500, 'delay-ms' => 600, 'media' => false];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) { $opt[$m[1]] = $m[2] ?? true; }
}
const HOST = 'edoors.ro';
const UA = 'Mozilla/5.0 (compatible; eDoorsMigrationInventory/1.0; inventar autorizat pentru migrare)';
@mkdir("$out/pages", 0775, true); @mkdir("$out/media", 0775, true);

function fetch(string $url, ?string $toFile = null): array {
    $ch = curl_init($url);
    $hdrs = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_USERAGENT => UA, CURLOPT_ENCODING => '',
        CURLOPT_HEADERFUNCTION => function ($ch, $h) use (&$hdrs) {
            if (strpos($h, ':') !== false) { [$k, $v] = explode(':', $h, 2); $hdrs[strtolower(trim($k))] = trim($v); }
            return strlen($h);
        },
    ]);
    $body = curl_exec($ch);
    $res = ['status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'headers' => $hdrs,
        'body' => $body === false ? '' : $body, 'error' => $body === false ? curl_error($ch) : null];
    curl_close($ch);
    if ($toFile !== null && $res['status'] === 200) { file_put_contents($toFile, $res['body']); }
    return $res;
}
function absUrl(string $href, string $base): ?string {
    $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5));
    if ($href === '' || preg_match('#^(mailto:|tel:|javascript:|data:|\#|sms:|whatsapp:)#i', $href)) return null;
    if (str_starts_with($href, '//')) $href = 'https:' . $href;
    if (!preg_match('#^https?://#i', $href)) {
        $b = parse_url($base);
        if (str_starts_with($href, '/')) $href = $b['scheme'] . '://' . $b['host'] . $href;
        else { $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/'); $href = $b['scheme'] . '://' . $b['host'] . $dir . $href; }
    }
    return preg_replace('/#.*$/', '', $href);
}
function internal(string $url): bool { $h = parse_url($url, PHP_URL_HOST); return $h === HOST || $h === 'www.' . HOST; }
function crawlable(string $url): bool {
    $p = parse_url($url, PHP_URL_PATH) ?? '/';
    if (preg_match('#^/(wp-admin|wp-json|wp-login|xmlrpc|cgi-bin|wp-includes|wp-content/plugins|wp-content/themes)#', $p)) return false;
    if (preg_match('#\.(jpe?g|png|gif|webp|avif|svg|pdf|zip|mp4|webm|mov|css|js|ico|woff2?|ttf|xml|json)$#i', $p)) return false;
    if (preg_match('#/feed/?$#', $p)) return false;
    $q = parse_url($url, PHP_URL_QUERY);
    if ($q && preg_match('#(add-to-cart|replytocom|share=|orderby=|_wpnonce|action=)#', $q)) return false;
    return true;
}
function norm(string $url): string {
    $u = parse_url($url);
    return 'https://' . HOST . ($u['path'] ?? '/') . (isset($u['query']) ? '?' . $u['query'] : '');
}

$index = "$out/index.jsonl";
$seen = []; $done = [];
if (is_file($index)) foreach (file($index, FILE_IGNORE_NEW_LINES) as $l) { $r = json_decode($l, true); if ($r) { $done[$r['url']] = $r; } }
$queue = [];
$push = function (string $u, string $from) use (&$queue, &$seen) { $u = norm($u); if (!isset($seen[$u])) { $seen[$u] = $from; $queue[] = $u; } };
$delay = fn () => usleep(((int) $opt['delay-ms']) * 1000);

// 1. robots + sitemaps
$robots = fetch('https://' . HOST . '/robots.txt'); file_put_contents("$out/robots.txt", $robots['body']);
$www = fetch('https://www.' . HOST . '/'); file_put_contents("$out/www-check.json", json_encode(['status' => $www['status'], 'location' => $www['headers']['location'] ?? null]));
$sitemaps = ['https://' . HOST . '/wp-sitemap.xml', 'https://' . HOST . '/sitemap_index.xml', 'https://' . HOST . '/sitemap.xml'];
preg_match_all('/^Sitemap:\s*(\S+)/mi', $robots['body'], $m); foreach ($m[1] as $s) $sitemaps[] = $s;
$smSeen = []; $smReport = [];
while ($sitemaps) {
    $s = array_shift($sitemaps); if (isset($smSeen[$s])) continue; $smSeen[$s] = 1;
    $r = fetch($s); $delay();
    $isXml = $r['status'] === 200 && str_contains($r['headers']['content-type'] ?? '', 'xml');
    $n = 0;
    if ($isXml) {
        file_put_contents("$out/" . preg_replace('/[^a-z0-9.-]+/i', '_', basename(parse_url($s, PHP_URL_PATH))), $r['body']);
        preg_match_all('#<loc>\s*([^<]+?)\s*</loc>#', $r['body'], $mm);
        foreach ($mm[1] as $loc) { $loc = html_entity_decode($loc); $n++; if (str_contains($r['body'], '<sitemapindex')) $sitemaps[] = $loc; else $push($loc, 'sitemap:' . basename($s)); }
    }
    $smReport[] = ['sitemap' => $s, 'status' => $r['status'], 'location' => $r['headers']['location'] ?? null, 'xml' => $isXml, 'locs' => $n];
}
file_put_contents("$out/sitemaps-report.json", json_encode($smReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
foreach (['/', '/usi/', '/usi-interior-edoors/', '/usi-interior-polonia/', '/clante/', '/porta-doors/', '/usi-turenwerke/',
    '/usi-aplot-metalice-pentru-intrare-in-apartament/', '/despre-noi/', '/contact/', '/cere-o-oferta/', '/configurator/',
    '/politica-de-confidentialitate/', '/hu/', '/en/', '/shop/', '/magazin/', '/cos/', '/cart/', '/checkout/', '/my-account/', '/contul-meu/'] as $p) $push('https://' . HOST . $p, 'seed');

// 2. pagini
$fh = fopen($index, 'a'); $count = 0;
while ($queue && $count < (int) $opt['max']) {
    $url = array_shift($queue); $count++;
    $id = sha1($url); $file = "$out/pages/$id.html";
    if (isset($done[$url]) && ($done[$url]['status'] !== 200 || is_file($file))) {
        $rec = $done[$url]; $body = is_file($file) ? file_get_contents($file) : '';
    } else {
        $r = fetch($url); $delay();
        $rec = ['url' => $url, 'id' => $id, 'status' => $r['status'], 'location' => $r['headers']['location'] ?? null,
            'content_type' => $r['headers']['content-type'] ?? null, 'bytes' => strlen($r['body']), 'from' => $seen[$url],
            'x_robots' => $r['headers']['x-robots-tag'] ?? null, 'last_modified' => $r['headers']['last-modified'] ?? null,
            'fetched_at' => gmdate('c'), 'error' => $r['error']];
        $body = $r['body'];
        if ($r['status'] === 200 && str_contains($rec['content_type'] ?? '', 'html')) file_put_contents($file, $body);
        if ($r['status'] === 404 || $r['status'] === 403) file_put_contents("$out/pages/$id.err.html", $body);
        fwrite($fh, json_encode($rec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"); $done[$url] = $rec;
        fwrite(STDERR, sprintf("[%d q=%d] %d %s\n", $count, count($queue), $rec['status'], $url));
    }
    if (in_array($rec['status'], [301, 302, 307, 308], true) && $rec['location']) {
        $t = absUrl($rec['location'], $url); if ($t && internal($t) && crawlable($t)) $push($t, 'redirect:' . $url);
    }
    if ($rec['status'] === 200 && $body !== '') {
        preg_match_all('#<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1#is', $body, $mm);
        foreach ($mm[2] as $href) { $t = absUrl($href, $url); if ($t && internal($t) && crawlable($t)) $push($t, $url); }
    }
}
fclose($fh);
fwrite(STDERR, "Pagini parcurse: $count, rămase în coadă: " . count($queue) . "\n");
file_put_contents("$out/queue-left.json", json_encode($queue));
