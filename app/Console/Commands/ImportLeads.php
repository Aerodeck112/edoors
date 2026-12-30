<?php

namespace App\Console\Commands;

use App\Models\ImportRun;
use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Import istoric al cererilor din tipul WordPress «edoors_lead» (chei meta cu prefix _edmc_).
 * Sursa: export JSON/CSV realizat din backupul autorizat (vezi docs/GHID-IMPORT.md pentru interogarea SQL).
 * Nu trimite notificări retroactive și nu reconstruiește dovezi de acord inexistente.
 */
class ImportLeads extends Command
{
    protected $signature = 'edoors:import-leads {file : Export JSON sau CSV al cererilor} {--dry-run} {--timezone=UTC : Fusul câmpului submitted_at din sursă}';

    protected $description = 'Importă cererile istorice edoors_lead, cu ID de origine, fără notificări';

    private const KEYS = ['door_count', 'door_style', 'service_type', 'location', 'name', 'phone', 'email', 'contact_time', 'message',
        'source_title', 'source_url', 'gdpr', 'submitted_at', 'email_status'];

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error('Fișier inexistent.');

            return self::FAILURE;
        }
        $rows = str_ends_with(strtolower($file), '.csv') ? $this->readCsv($file) : (json_decode(file_get_contents($file), true) ?: []);
        $dry = (bool) $this->option('dry-run');
        $stats = ['creat' => 0, 'existent' => 0, 'invalid' => 0, 'fara-acord-inregistrat' => 0, 'chei-necunoscute' => 0];
        $errors = [];
        $unknown = [];
        foreach ($rows as $row) {
            $id = (string) ($row['ID'] ?? $row['id'] ?? $row['post_id'] ?? '');
            $meta = $row['meta'] ?? $row;
            $d = [];
            foreach ($meta as $k => $v) {
                $k = preg_replace('/^_edmc_/', '', (string) $k, 1, $had);
                if (in_array($k, self::KEYS, true)) {
                    $d[$k] = is_array($v) ? ($v[0] ?? null) : $v;
                } elseif ($had) {
                    $unknown[$k] = true;   // versiune diferită a modulului: raportăm, nu ghicim
                }
            }
            if ($id === '' || empty($d['name']) || empty($d['phone'])) {
                $stats['invalid']++;
                $errors[] = ['id' => $id ?: '?', 'error' => 'lipsește ID-ul, numele sau telefonul'];

                continue;
            }
            if (Lead::where('origin_system', 'wordpress')->where('origin_id', $id)->exists()) {
                $stats['existent']++;

                continue;
            }
            $consent = ($d['gdpr'] ?? null) === 'Da';
            if (! $consent) {
                $stats['fara-acord-inregistrat']++;
            }
            $stats['creat']++;
            if ($dry) {
                continue;
            }
            $submitted = null;
            try {
                $raw = $d['submitted_at'] ?? ($row['post_date_gmt'] ?? null);
                $submitted = $raw ? Carbon::parse($raw, $this->option('timezone'))->utc() : null;
            } catch (\Throwable) {
                $errors[] = ['id' => $id, 'error' => 'dată invalidă: '.($d['submitted_at'] ?? '')];
            }
            $lead = new Lead;
            $lead->timestamps = false;
            $lead->forceFill([
                'uuid' => (string) Str::uuid(), 'idempotency_key' => 'wp-'.$id, 'kind' => 'import', 'status' => 'noua', 'origin' => 'import-wp',
                'origin_system' => 'wordpress', 'origin_id' => $id,
                'door_count' => $d['door_count'] ?? null, 'door_style' => $d['door_style'] ?? null, 'service_type' => $d['service_type'] ?? null,
                'location' => $d['location'] ?? null, 'county' => LeadService::county($d['location'] ?? null),
                'name' => mb_substr($d['name'], 0, 160), 'phone' => mb_substr($d['phone'], 0, 40), 'phone_normalized' => LeadService::normalizePhone($d['phone']),
                'email' => filter_var($d['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null, 'contact_time' => $d['contact_time'] ?? null,
                'message' => $d['message'] ?? null, 'source_title' => $d['source_title'] ?? null, 'source_url' => $d['source_url'] ?? null,
                'locale' => 'ro', 'consent_request' => $consent, 'consent_marketing' => false,
                'consent_evidence' => array_key_exists('gdpr', $d) ? 'import: _edmc_gdpr='.$d['gdpr'] : 'lipsă în sursă',
                'legacy_email_status' => $d['email_status'] ?? null, 'submitted_at' => $submitted,
                'created_at' => $submitted ?? now(), 'updated_at' => now(),
            ])->save();
            $lead->log('importata', ['sursa' => 'WordPress edoors_lead #'.$id, 'fus_sursa' => $this->option('timezone')]);
        }
        $stats['chei-necunoscute'] = count($unknown);
        if (! $dry) {
            ImportRun::create(['command' => 'import-leads', 'stats' => $stats, 'errors' => $errors, 'started_at' => now(), 'finished_at' => now()]);
        }
        $this->table(array_keys($stats), [array_values($stats)]);
        if ($unknown) {
            $this->warn('Chei _edmc_ necunoscute (posibilă altă versiune a modulului): '.implode(', ', array_keys($unknown)));
        }
        $this->info($dry ? 'SIMULARE — nu s-a scris nimic.' : 'Import cereri încheiat. Nu s-au generat notificări.');

        return self::SUCCESS;
    }

    private function readCsv(string $file): array
    {
        $fh = fopen($file, 'r');
        $head = fgetcsv($fh, null, ',', '"', '');
        $rows = [];
        while (($r = fgetcsv($fh, null, ',', '"', '')) !== false) {
            if (count($r) === count($head)) {
                $rows[] = array_combine($head, $r);
            }
        }
        fclose($fh);

        return $rows;
    }
}
