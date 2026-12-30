<?php

namespace App\Services\Update;

use Illuminate\Support\Facades\DB;

/** Copie de siguranță a bazei de date fără utilitare de linie de comandă (potrivită pentru cPanel fără SSH). */
class DatabaseBackup
{
    public function dump(string $file): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
            if (! copy(DB::connection()->getDatabaseName(), $file)) {
                throw new UpdateException('Copia bazei de date nu a putut fi scrisă.');
            }

            return;
        }
        $pdo = DB::connection()->getPdo();
        $out = gzopen($file, 'wb6');
        gzwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n-- @@\n");
        foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM) as [$table]) {
            $q = '`'.str_replace('`', '``', $table).'`';
            $create = $pdo->query("SHOW CREATE TABLE $q")->fetch(\PDO::FETCH_NUM)[1];
            gzwrite($out, "DROP TABLE IF EXISTS $q;\n-- @@\n$create;\n-- @@\n");
            $stmt = $pdo->query("SELECT * FROM $q", \PDO::FETCH_NUM);
            $batch = [];
            $flush = function () use (&$batch, $out, $q) {
                if ($batch) {
                    gzwrite($out, "INSERT INTO $q VALUES\n".implode(",\n", $batch).";\n-- @@\n");
                    $batch = [];
                }
            };
            while ($row = $stmt->fetch()) {
                $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)).')';
                if (count($batch) >= 200) {
                    $flush();
                }
            }
            $flush();
        }
        gzwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n-- @@\n");
        gzclose($out);
    }

    public function restore(string $file): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $target = DB::connection()->getDatabaseName();
            DB::disconnect();
            @unlink($target.'-wal');
            @unlink($target.'-shm');
            if (! copy($file, $target)) {
                throw new UpdateException('Baza de date nu a putut fi restaurată.');
            }

            return;
        }
        $pdo = DB::connection()->getPdo();
        // Tabelele create de versiunea nouă dispar și ele: baza revine exact la starea copiei.
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM) as [$table]) {
            $pdo->exec('DROP TABLE IF EXISTS `'.str_replace('`', '``', $table).'`');
        }
        $in = gzopen($file, 'rb');
        $sql = '';
        while (($line = gzgets($in)) !== false) {
            if (rtrim($line) === '-- @@') {
                if (trim($sql) !== '') {
                    $pdo->exec($sql);
                }
                $sql = '';
            } else {
                $sql .= $line;
            }
        }
        gzclose($in);
    }
}
