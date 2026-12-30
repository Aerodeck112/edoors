<?php

namespace App\Services\Update;

use App\Models\UpdateRun;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * Actualizare din pachet ZIP semnat (Ed25519) cu manifest SHA-256.
 *
 * Structura pachetului: manifest.json, manifest.sig, payload/<fișierele aplicației>.
 * Pași: verificare → copie de siguranță (fișiere + bază de date) → înlocuire → migrări (în cererea următoare, cu noul cod) → revenire automată la eroare.
 * Nu se execută nimic din pachet înainte de verificarea semnăturii și a amprentelor.
 */
class Updater
{
    private string $work;

    public function __construct(private DatabaseBackup $db)
    {
        $this->work = storage_path('app/actualizari');
    }

    /** Chei publice acceptate. Cheia de test este refuzată în producție. */
    public function trustedKeys(): array
    {
        $keys = config('edoors.updates.trusted_keys', []);
        if (! app()->environment('production') && ($t = config('edoors.updates.test_key'))) {
            $keys[] = $t;
        }

        return array_values(array_unique(array_filter($keys)));
    }

    /** Verifică pachetul fără a-l aplica. @return array manifestul validat */
    public function verify(string $zipPath): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::RDONLY) !== true) {
            throw new UpdateException('Fișierul nu este o arhivă ZIP validă.');
        }
        try {
            $cfg = config('edoors.updates');
            if ($zip->numFiles > $cfg['max_files']) {
                throw new UpdateException('Arhiva conține prea multe fișiere.');
            }
            $manifestRaw = $zip->getFromName('manifest.json');
            $sig = base64_decode(trim((string) $zip->getFromName('manifest.sig')), true);
            if ($manifestRaw === false || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
                throw new UpdateException('Pachetul nu are manifest semnat.');
            }
            $keys = $this->trustedKeys();
            if (! $keys) {
                throw new UpdateException('Nu este configurată nicio cheie publică de încredere (EDOORS_UPDATE_PUBLIC_KEYS).');
            }
            $ok = false;
            foreach ($keys as $k) {
                $pk = base64_decode($k, true);
                if ($pk !== false && strlen($pk) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && sodium_crypto_sign_verify_detached($sig, $manifestRaw, $pk)) {
                    $ok = true;
                    break;
                }
            }
            if (! $ok) {
                throw new UpdateException('Semnătura pachetului nu corespunde niciunei chei de încredere.');
            }
            $m = json_decode($manifestRaw, true);
            if (! is_array($m) || ($m['product'] ?? '') !== 'edoors' || ! preg_match('/^\d+\.\d+\.\d+$/', (string) ($m['version'] ?? '')) || ! is_array($m['files'] ?? null) || ! $m['files']) {
                throw new UpdateException('Manifest nevalid.');
            }
            $current = config('edoors.version');
            if (preg_match('/^\d+\.\d+\.\d+$/', $current) && version_compare($m['version'], $current, '<=')) {
                throw new UpdateException("Pachetul ({$m['version']}) nu este mai nou decât versiunea instalată ($current).");
            }
            if (! empty($m['requires_from']) && preg_match('/^\d+\.\d+\.\d+$/', $current) && version_compare($current, $m['requires_from'], '<')) {
                throw new UpdateException("Pachetul cere cel puțin versiunea {$m['requires_from']}.");
            }
            if (! empty($m['php']) && version_compare(PHP_VERSION, $m['php'], '<')) {
                throw new UpdateException("Pachetul cere PHP {$m['php']} sau mai nou.");
            }
            $managed = $cfg['managed_paths'];
            $total = 0;
            $seen = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $name = $st['name'];
                if ($name === 'manifest.json' || $name === 'manifest.sig' || str_ends_with($name, '/')) {
                    continue;
                }
                $zip->getExternalAttributesIndex($i, $opsys, $attr);
                if ($opsys === \ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                    throw new UpdateException('Arhiva conține legături simbolice.');
                }
                if (! str_starts_with($name, 'payload/') || str_contains($name, '\\') || str_contains($name, "\0") || preg_match('#(^|/)\.\.?(/|$)#', $name) || str_contains($name, '//')) {
                    throw new UpdateException('Cale nepermisă în arhivă: '.mb_substr($name, 0, 120));
                }
                $rel = substr($name, 8);
                if (! $this->isManaged($rel, $managed)) {
                    throw new UpdateException('Fișier în afara zonelor actualizabile: '.mb_substr($rel, 0, 120));
                }
                if (! isset($m['files'][$rel])) {
                    throw new UpdateException('Fișier nedeclarat în manifest: '.mb_substr($rel, 0, 120));
                }
                $total += $st['size'];
                if ($total > $cfg['max_bytes'] || ($st['comp_size'] > 0 && $st['size'] / $st['comp_size'] > $cfg['max_ratio'] && $st['size'] > 1048576)) {
                    throw new UpdateException('Arhiva depășește limitele de mărime sau de compresie.');
                }
                $seen[$rel] = true;
            }
            if (count($seen) !== count($m['files'])) {
                throw new UpdateException('Lipsesc fișiere declarate în manifest.');
            }
            // Amprentele se verifică citind în flux, fără a scrie nimic pe disc.
            foreach ($m['files'] as $rel => $hash) {
                $s = $zip->getStream('payload/'.$rel);
                if (! $s) {
                    throw new UpdateException('Fișier ilizibil: '.mb_substr($rel, 0, 120));
                }
                $ctx = hash_init('sha256');
                hash_update_stream($ctx, $s);
                fclose($s);
                if (! hash_equals((string) $hash, hash_final($ctx))) {
                    throw new UpdateException('Amprentă SHA-256 greșită pentru: '.mb_substr($rel, 0, 120));
                }
            }

            return $m;
        } finally {
            $zip->close();
        }
    }

    private function isManaged(string $rel, array $managed): bool
    {
        foreach ($managed as $p) {
            if ($rel === $p || str_starts_with($rel, $p.'/')) {
                return true;
            }
        }

        return false;
    }

    public function pending(): ?array
    {
        $f = $this->work.'/in-curs.json';

        return is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    }

    /** Înlocuiește fișierele. Migrările rulează în cererea următoare (finalize), când este încărcat codul nou. */
    public function apply(string $zipPath, ?int $userId = null): UpdateRun
    {
        if ($this->pending()) {
            throw new UpdateException('Există deja o actualizare în curs.');
        }
        $lock = fopen($this->ensure($this->work).'/blocare', 'c');
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new UpdateException('O altă actualizare rulează chiar acum.');
        }
        $m = $this->verify($zipPath);
        $from = config('edoors.version');
        $run = UpdateRun::create(['from_version' => $from, 'to_version' => $m['version'], 'status' => 'in-curs', 'log' => [], 'user_id' => $userId, 'created_at' => now()]);
        $log = [];
        $stamp = date('Ymd-His').'-'.$m['version'];
        $backup = $this->ensure(storage_path('app/backup/'.$stamp));
        $stage = $this->work.'/pregatire-'.$stamp;
        $swapped = [];
        try {
            @set_time_limit(600);
            $this->needSpace($zipPath);
            $this->db->dump($backup.'/baza-de-date.bak');
            $log[] = 'Copie a bazei de date creată.';
            $zip = new \ZipArchive;
            $zip->open($zipPath, \ZipArchive::RDONLY);
            foreach (array_keys($m['files']) as $rel) {
                $target = $stage.'/'.$rel;
                $this->ensure(dirname($target));
                $in = $zip->getStream('payload/'.$rel);
                $out = fopen($target, 'wb');
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
                if (! hash_equals($m['files'][$rel], hash_file('sha256', $target))) {
                    throw new UpdateException('Fișier alterat la despachetare: '.$rel);
                }
            }
            $zip->close();
            $log[] = count($m['files']).' fișiere despachetate și verificate.';
            file_put_contents(storage_path('framework/down'), json_encode(['retry' => 120, 'status' => 503, 'template' => null, 'except' => ['/panou', '/panou/*']]));
            // Fiecare zonă gestionată prezentă în pachet se înlocuiește integral prin redenumire (rapid și reversibil).
            foreach (config('edoors.updates.managed_paths') as $p) {
                if (! file_exists($stage.'/'.$p)) {
                    continue;
                }
                $cur = base_path($p);
                $bak = $backup.'/fisiere/'.$p;
                $this->ensure(dirname($bak));
                if (file_exists($cur) && ! @rename($cur, $bak)) {
                    throw new UpdateException('Nu pot muta '.$p.' în copia de siguranță (permisiuni?).');
                }
                $swapped[] = $p;
                $this->ensure(dirname($cur));
                if (! @rename($stage.'/'.$p, $cur)) {
                    throw new UpdateException('Nu pot instala '.$p.'.');
                }
            }
            $log[] = 'Fișiere înlocuite: '.implode(', ', $swapped).'.';
            $this->clearCompiled();
            file_put_contents($this->work.'/in-curs.json', json_encode(['run' => $run->id, 'backup' => $backup, 'swapped' => $swapped, 'from' => $from, 'to' => $m['version']]));
            $run->update(['status' => 'de-finalizat', 'log' => $log]);
        } catch (\Throwable $e) {
            $this->restoreFiles($backup, $swapped);
            @unlink(storage_path('framework/down'));
            $log[] = 'EROARE: '.$e->getMessage().' Fișierele au fost readuse la versiunea anterioară.';
            $run->update(['status' => 'esuat', 'log' => $log]);
            throw $e instanceof UpdateException ? $e : new UpdateException('Actualizarea a eșuat: '.$e->getMessage(), 0, $e);
        } finally {
            File::deleteDirectory($stage);
            flock($lock, LOCK_UN);
        }

        return $run;
    }

    /** Rulează migrările cu noul cod; la eroare revine complet (fișiere + bază de date). */
    public function finalize(): ?UpdateRun
    {
        $p = $this->pending();
        if (! $p) {
            return null;
        }
        $run = UpdateRun::find($p['run']);
        $log = $run?->log ?? [];
        try {
            Artisan::call('migrate', ['--force' => true]);
            $log[] = 'Migrări aplicate.';
            $this->clearCompiled();
            @unlink($this->work.'/in-curs.json');
            @unlink(storage_path('framework/down'));
            file_put_contents($this->work.'/ultima.json', json_encode($p));
            $run?->update(['status' => 'reusit', 'log' => $log]);
            $this->prune();
        } catch (\Throwable $e) {
            $log[] = 'EROARE la migrări: '.$e->getMessage();
            $this->rollbackTo($p, $log, $run);
            throw new UpdateException('Migrările au eșuat; am revenit la versiunea '.$p['from'].'.', 0, $e);
        }

        return $run;
    }

    /** Revenire manuală la versiunea dinaintea ultimei actualizări reușite. */
    public function rollback(?int $userId = null): UpdateRun
    {
        $f = $this->work.'/ultima.json';
        $p = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (! $p || ! is_dir($p['backup'])) {
            throw new UpdateException('Nu există o copie de siguranță la care să revin.');
        }
        $run = UpdateRun::create(['from_version' => $p['to'], 'to_version' => $p['from'], 'status' => 'in-curs', 'log' => [], 'user_id' => $userId, 'created_at' => now()]);
        $this->rollbackTo($p, ['Revenire cerută din panou.'], $run, 'revenire');
        @unlink($f);

        return $run;
    }

    private function rollbackTo(array $p, array $log, ?UpdateRun $run, string $status = 'esuat-revenit'): void
    {
        $this->restoreFiles($p['backup'], $p['swapped']);
        $this->clearCompiled();
        $this->db->restore($p['backup'].'/baza-de-date.bak');
        @unlink($this->work.'/in-curs.json');
        @unlink(storage_path('framework/down'));
        $log[] = 'Fișierele și baza de date au fost readuse la versiunea '.$p['from'].'.';
        // Rândul din jurnal se rescrie după restaurarea bazei (care a șters starea curentă).
        try {
            UpdateRun::updateOrCreate(['id' => $run?->id], ['from_version' => $run?->from_version ?? $p['to'], 'to_version' => $run?->to_version ?? $p['from'],
                'status' => $status, 'log' => $log, 'user_id' => $run?->user_id, 'created_at' => $run?->created_at ?? now()]);
        } catch (\Throwable) {
        }
    }

    private function restoreFiles(string $backup, array $swapped): void
    {
        foreach ($swapped as $p) {
            $cur = base_path($p);
            $bak = $backup.'/fisiere/'.$p;
            if (! file_exists($bak)) {
                continue;
            }
            if (file_exists($cur)) {
                is_dir($cur) ? File::deleteDirectory($cur) : @unlink($cur);
            }
            @rename($bak, $cur);
        }
    }

    private function clearCompiled(): void
    {
        foreach (array_merge(glob(storage_path('framework/views/*.php')) ?: [], glob(base_path('bootstrap/cache/*.php')) ?: []) as $f) {
            @unlink($f);
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function needSpace(string $zipPath): void
    {
        $free = @disk_free_space(storage_path());
        if ($free !== false && $free < filesize($zipPath) * 6 + 50 * 1048576) {
            throw new UpdateException('Spațiu insuficient pe disc pentru actualizare și copia de siguranță.');
        }
    }

    /** Păstrează ultimele 3 copii de siguranță. */
    private function prune(): void
    {
        $dirs = glob(storage_path('app/backup/*'), GLOB_ONLYDIR) ?: [];
        sort($dirs);
        foreach (array_slice($dirs, 0, -3) as $d) {
            File::deleteDirectory($d);
        }
    }

    private function ensure(string $dir): string
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new UpdateException('Nu pot crea directorul '.$dir);
        }

        return $dir;
    }
}
