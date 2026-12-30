<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\NotificationOutbox;
use App\Support\Settings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeadService
{
    public const DOOR_COUNTS = ['1' => '1 ușă', '2-3' => '2–3 uși', '4-6' => '4–6 uși', '7+' => '7+ uși'];

    public const STYLES = ['modern' => 'Modern / minimalist', 'natural' => 'Cald / natural', 'clasic' => 'Clasic / elegant', 'recomandare' => 'Nu sunt hotărât(ă)'];

    public const SERVICES = ['usi' => 'Doar ușile', 'masuratori' => 'Uși + măsurători', 'montaj' => 'Uși + montaj', 'complet' => 'Soluție completă'];

    public const TIMES = ['oricand' => 'Oricând', 'dimineata' => 'Dimineața', 'dupa-amiaza' => 'După-amiaza', 'seara' => 'Seara'];

    /** Localități → județ, doar pentru raportare (nu afirmă acoperire de servicii). */
    private const COUNTIES = [
        'Mureș' => ['targu mures', 'tirgu mures', 'tg mures', 'marosvasarhely', 'reghin', 'sighisoara', 'tarnaveni', 'ludus', 'sovata', 'mures', 'santana de mures', 'sancraiu de mures', 'ungheni', 'iernut'],
        'Bistrița-Năsăud' => ['bistrita', 'nasaud', 'beclean', 'sangeorz'],
        'Cluj' => ['cluj', 'kolozsvar', 'turda', 'dej', 'floresti', 'gherla', 'campia turzii', 'huedin'],
        'Alba' => ['alba iulia', 'alba', 'sebes', 'aiud', 'blaj', 'cugir'],
        'Harghita' => ['miercurea ciuc', 'csikszereda', 'odorheiu secuiesc', 'szekelyudvarhely', 'gheorgheni', 'toplita', 'harghita', 'cristuru secuiesc'],
    ];

    /**
     * Salvează cererea și evenimentul de notificare în aceeași tranzacție. Reîncercările cu aceeași cheie de
     * idempotență întorc cererea existentă, fără dubluri.
     *
     * @return array{lead: Lead, created: bool}
     */
    public function submit(array $data, string $idempotencyKey): array
    {
        if ($existing = Lead::where('idempotency_key', $idempotencyKey)->first()) {
            return ['lead' => $existing, 'created' => false];
        }
        try {
            $lead = DB::transaction(function () use ($data, $idempotencyKey) {
                $phoneNorm = self::normalizePhone($data['phone']);
                $duplicate = Lead::where('phone_normalized', $phoneNorm)->where('created_at', '>=', now()->subDays(30))
                    ->whereNull('anonymized_at')->orderByDesc('id')->first();
                $lead = Lead::create(array_merge($data, [
                    'uuid' => (string) Str::uuid(), 'idempotency_key' => $idempotencyKey, 'status' => 'noua',
                    'phone_normalized' => $phoneNorm, 'county' => self::county($data['location'] ?? null),
                    'duplicate_of' => $duplicate?->id, 'submitted_at' => now(),
                    'consent_version' => config('edoors.leads.consent_version'), 'consent_evidence' => 'formular-web',
                ]));
                $lead->log('creata', ['origine' => $lead->origin, 'pagina' => $lead->source_url, 'posibil_duplicat' => $duplicate?->id]);
                NotificationOutbox::create([
                    'lead_id' => $lead->id, 'type' => 'echipa.cerere-noua', 'status' => 'pending', 'next_attempt_at' => now(),
                    'recipient' => Settings::get('leads_recipient', config('edoors.leads.recipient')),
                    'subject' => 'Cerere nouă eDoors — '.$lead->name.($lead->door_count ? ' — '.$lead->door_count : ''),
                ]);
                // Confirmare către client doar cu adresă validă și doar pentru cererile completate de el.
                if ($lead->email && filter_var($lead->email, FILTER_VALIDATE_EMAIL) && in_array($lead->kind, ['cerere', 'configurator', 'asistent'], true)) {
                    NotificationOutbox::create([
                        'lead_id' => $lead->id, 'type' => 'client.confirmare', 'status' => 'pending', 'next_attempt_at' => now(),
                        'recipient' => $lead->email, 'subject' => trans('mail.confirm_subject', [], $lead->locale),
                    ]);
                }

                return $lead;
            });
        } catch (UniqueConstraintViolationException) {
            // Dublu clic / reîncercare concurentă: cealaltă cerere a câștigat cursa.
            return ['lead' => Lead::where('idempotency_key', $idempotencyKey)->firstOrFail(), 'created' => false];
        }

        return ['lead' => $lead, 'created' => true];
    }

    public static function normalizePhone(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($d, '0040')) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 10 && $d[0] === '0') {
            $d = '40'.substr($d, 1);
        }

        return substr($d, 0, 20);
    }

    public static function county(?string $location): ?string
    {
        $n = ' '.\App\Support\Text::normalize($location).' ';
        if (trim($n) === '') {
            return null;
        }
        foreach (self::COUNTIES as $county => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($n, ' '.$needle.' ') || str_contains($n, ' '.$needle)) {
                    return $county;
                }
            }
        }

        return null;
    }

    public function setStatus(Lead $lead, string $status, ?int $userId): void
    {
        $valid = array_column(Settings::leadStatuses(), 'key');
        abort_unless(in_array($status, $valid, true), 422);
        if ($lead->status === $status) {
            return;
        }
        $from = $lead->status;
        $lead->status = $status;
        if ($lead->first_response_at === null && $status !== 'noua') {
            $lead->first_response_at = now();
        }
        $lead->save();
        $lead->log('stare', ['din' => $from, 'in' => $status], $userId);
    }

    /** Anonimizare la cererea persoanei sau la expirarea retenției: păstrează doar agregatele pentru rapoarte. */
    public function anonymize(Lead $lead, ?int $userId): void
    {
        $lead->forceFill(['name' => '[anonimizat]', 'phone' => '', 'phone_normalized' => null, 'email' => null, 'message' => null,
            'ip_hash' => null, 'attribution' => null, 'anonymized_at' => now()])->save();
        $lead->events()->where('type', 'nota')->delete();
        $lead->log('anonimizata', [], $userId);
    }
}
