<?php

namespace App\Console\Commands;

use App\Models\ImportRun;
use App\Services\Import\ContentImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportContent extends Command
{
    protected $signature = 'edoors:import-content {dir : Directorul de migrare (cu wpjson/pages*.json)}
        {--dry-run : Simulare: rulează integral într-o tranzacție anulată la final}
        {--limit= : Lot: număr maxim de pagini procesate} {--id= : Doar pagina WordPress cu acest ID}';

    protected $description = 'Import selectiv și repetabil al paginilor, colecțiilor și produselor din exportul WordPress';

    public function handle(ContentImporter $importer): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        $count = $importer->load($dir);
        if ($count === 0) {
            $this->error('Nu am găsit pagini în '.$dir.'/wpjson/');

            return self::FAILURE;
        }
        $dry = (bool) $this->option('dry-run');
        DB::beginTransaction();
        $run = ImportRun::create(['command' => 'import-content', 'dry_run' => $dry, 'started_at' => now()]);
        try {
            $importer->run($run, $this->option('limit') ? (int) $this->option('limit') : null, $this->option('id') ? (int) $this->option('id') : null);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $missing = array_keys(app(\App\Services\Import\MediaResolver::class)->missing);
        $stats = $importer->stats + ['pagini-sursa' => $count, 'imagini-nerezolvate' => count($missing)];
        $run->update(['stats' => $stats, 'errors' => $importer->errors, 'finished_at' => now()]);
        if ($dry) {
            DB::rollBack();
        } else {
            DB::commit();
        }
        @mkdir(storage_path('app/private/migrare'), 0775, true);
        file_put_contents(storage_path('app/private/migrare/ultimul-import.json'), json_encode(
            ['dry_run' => $dry, 'at' => now()->toIso8601String(), 'stats' => $stats, 'errors' => $importer->errors, 'log' => $importer->log, 'missing_media' => $missing],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if ($missing && ! $dry) {
            // Fișiere referite în pagini dar absente din biblioteca media: se descarcă la următoarea rulare tools/migrare/media.php
            $extra = "$dir/media-extra.txt";
            $all = array_unique(array_merge(is_file($extra) ? file($extra, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [], $missing));
            file_put_contents($extra, implode("\n", $all)."\n");
        }
        $this->table(array_keys($stats), [array_values($stats)]);
        foreach (array_slice($importer->errors, 0, 20) as $e) {
            $this->warn("  #{$e['id']} /{$e['path']}/: {$e['error']}");
        }
        $this->info($dry ? 'SIMULARE — tranzacția a fost anulată, baza de date este neschimbată.' : 'Import conținut încheiat.');

        return $importer->stats['eroare'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
