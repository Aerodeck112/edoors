<?php
/**
 * Descarcă originalele din biblioteca media publică (lista REST) + fișierele suplimentare referite în pagini.
 * Utilizare: php tools/migrare/media.php <dir-migrare> [--delay-ms=250]
 * Reluabil: fișierele existente cu dimensiunea corectă nu se descarcă din nou.
 */
declare(strict_types=1);
$base = rtrim($argv[1] ?? '', '/'); if (!$base) exit("dir lipsă\n");
$delay = 250; foreach ($argv as $a) if (preg_match('/^--delay-ms=(\d+)/', $a, $m)) $delay = (int) $m[1];
const UA = 'Mozilla/5.0 (compatible; eDoorsMigrationInventory/1.0; inventar autorizat pentru migrare)';
$dest = "$base/media-originale"; @mkdir($dest, 0775, true);
function get(string $url, string $to): int {
    @mkdir(dirname($to), 0775, true);
    $fp = fopen($to . '.part', 'w'); $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => 180, CURLOPT_USERAGENT => UA, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
    curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch); fclose($fp);
    if ($code === 200) rename($to . '.part', $to); else @unlink($to . '.part');
    return $code;
}
$items = [];
foreach (glob("$base/wpjson/media*.json") as $f) foreach (json_decode(file_get_contents($f), true) ?: [] as $m) {
    $items[$m['source_url']] = ['wp_id' => $m['id'], 'url' => $m['source_url'], 'mime' => $m['mime_type'], 'alt' => $m['alt_text'] ?? '',
        'title' => html_entity_decode($m['title']['rendered'] ?? ''), 'caption' => trim(strip_tags($m['caption']['rendered'] ?? '')),
        'width' => $m['media_details']['width'] ?? null, 'height' => $m['media_details']['height'] ?? null,
        'declared_size' => $m['media_details']['filesize'] ?? null, 'parent' => $m['post'] ?? null, 'date' => $m['date_gmt'] ?? null];
}
// fișiere suplimentare (ex. imagini din module, miniaturi Elementor) listate de importator
if (is_file("$base/media-extra.txt")) foreach (file("$base/media-extra.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $u) {
    $items[$u] ??= ['wp_id' => null, 'url' => $u, 'mime' => null, 'alt' => '', 'title' => '', 'caption' => '', 'width' => null, 'height' => null, 'declared_size' => null, 'parent' => null, 'date' => null];
}
$out = fopen("$base/media-index.jsonl", 'w'); $n = 0; $fail = 0;
foreach ($items as $it) {
    $path = parse_url($it['url'], PHP_URL_PATH);
    if (parse_url($it['url'], PHP_URL_HOST) !== 'edoors.ro' || str_contains($path, '..')) continue;
    $rel = ltrim(rawurldecode($path), '/'); $to = "$dest/$rel"; $n++;
    if (!is_file($to)) { $code = get($it['url'], $to); usleep($delay * 1000); if ($code !== 200) { $fail++; $it['error'] = "HTTP $code"; fwrite(STDERR, "EȘEC $code {$it['url']}\n"); } }
    if (is_file($to)) {
        $it['file'] = $rel; $it['bytes'] = filesize($to); $it['sha256'] = hash_file('sha256', $to);
        $info = @getimagesize($to); if ($info) { $it['width'] = $info[0]; $it['height'] = $info[1]; $it['mime'] ??= $info['mime']; }
        $it['mime'] ??= mime_content_type($to);
        $it['size_matches_source'] = $it['declared_size'] === null ? null : ($it['declared_size'] === $it['bytes']);
    }
    fwrite($out, json_encode($it, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    if ($n % 50 === 0) fwrite(STDERR, "$n / " . count($items) . "\n");
}
fwrite(STDERR, "Gata: $n fișiere, $fail eșecuri\n");
