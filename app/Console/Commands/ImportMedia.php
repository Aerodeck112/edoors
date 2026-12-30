<?php

namespace App\Console\Commands;

use App\Models\ImportRun;
use App\Models\Media;
use App\Services\MediaProcessor;
use Illuminate\Console\Command;

class ImportMedia extends Command
{
    protected $signature = 'edoors:import-media {dir : Directorul de migrare (cu media-index.jsonl și media-originale/)}
        {--dry-run : Simulare, fără scrieri} {--no-variants : Nu genera versiunile responsive} {--limit= : Număr maxim de fișiere}';

    protected $description = 'Importă originalele media (păstrate neschimbate) și generează separat versiuni responsive WebP';

    public function handle(MediaProcessor $processor): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        $index = "$dir/media-index.jsonl";
        if (! is_file($index)) {
            $this->error("Lipsește $index");

            return self::FAILURE;
        }
        $dry = (bool) $this->option('dry-run');
        $run = $dry ? null : ImportRun::create(['command' => 'import-media', 'started_at' => now()]);
        $stats = ['creat' => 0, 'neschimbat' => 0, 'duplicat-continut' => 0, 'lipsa-fisier' => 0, 'eroare' => 0, 'variante' => 0];
        $errors = [];
        $n = 0;
        foreach (file($index, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if ($this->option('limit') && $n >= (int) $this->option('limit')) {
                break;
            }
            $it = json_decode($line, true);
            $n++;
            if (empty($it['file']) || ! is_file("$dir/media-originale/{$it['file']}")) {
                $stats['lipsa-fisier']++;
                $errors[] = ['url' => $it['url'] ?? '?', 'error' => $it['error'] ?? 'fișier lipsă'];

                continue;
            }
            $src = "$dir/media-originale/{$it['file']}";
            try {
                $same = null;
                $existing = Media::where('source_url', $it['url'])->first();
                if ($existing) {
                    $stats['neschimbat']++;
                    $media = $existing;
                } elseif ($same = Media::where('sha256', $it['sha256'])->first()) {
                    // Același conținut publicat sub alt URL: păstrăm o singură copie, înregistrăm referința în raport.
                    $stats['duplicat-continut']++;
                    $media = $same;
                } else {
                    $stats['creat']++;
                    if ($dry) {
                        continue;
                    }
                    $media = $processor->storeOriginal($src, 'originale/'.preg_replace('#^wp-content/(uploads/)?#', '', $it['file']), [
                        'original_name' => basename($it['file']), 'source_url' => $it['url'], 'source_id' => $it['wp_id'],
                        'alt' => ($it['alt'] ?? '') !== '' ? ['ro' => $it['alt']] : null, 'caption' => $it['caption'] ?: null,
                    ]);
                }
                if (! $dry) {
                    // Fiecare URL și ID vechi rămâne rezolvabil, inclusiv duplicatele de conținut păstrate o singură dată.
                    foreach ([['media', $it['url']], ['media-id', (string) ($it['wp_id'] ?? '')]] as [$type, $key]) {
                        if ($key !== '') {
                            \App\Models\ImportItem::updateOrCreate(['source_type' => $type, 'source_key' => mb_substr($key, 0, 191)],
                                ['target_type' => Media::class, 'target_id' => $media->id, 'source_hash' => $it['sha256'], 'import_run_id' => $run?->id,
                                    'last_action' => $existing ? 'neschimbat' : (isset($same) && $same ? 'duplicat-continut' : 'creat')]);
                        }
                    }
                }
                if (! $dry && ! $this->option('no-variants') && $media->kind === 'image' && empty($media->variants)) {
                    $stats['variante'] += count($processor->makeVariants($media));
                }
            } catch (\Throwable $e) {
                $stats['eroare']++;
                $errors[] = ['url' => $it['url'], 'error' => $e->getMessage()];
            }
            if ($n % 100 === 0) {
                $this->line("  $n fișiere…");
            }
        }
        $run?->update(['stats' => $stats, 'errors' => $errors, 'finished_at' => now()]);
        $this->table(array_keys($stats), [array_values($stats)]);
        foreach (array_slice($errors, 0, 15) as $e) {
            $this->warn("  {$e['url']}: {$e['error']}");
        }
        $this->info($dry ? 'SIMULARE — nu s-a scris nimic.' : 'Import media încheiat.');

        return self::SUCCESS;
    }
}
