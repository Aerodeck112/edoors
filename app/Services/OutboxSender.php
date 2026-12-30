<?php

namespace App\Services;

use App\Mail\LeadConfirmationMail;
use App\Mail\LeadNotificationMail;
use App\Models\NotificationOutbox;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Coadă persistentă de notificări: reîncercări limitate cu pauze crescătoare; cererea rămâne vizibilă dacă SMTP cade. */
class OutboxSender
{
    public function processDue(int $limit = 20): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'dead' => 0];
        $lock = Cache::lock('edoors-outbox', 120);
        if (! $lock->get()) {
            return $stats + ['skipped' => 'blocat de altă rulare'];
        }
        try {
            $rows = NotificationOutbox::whereIn('status', ['pending', 'failed'])
                ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
                ->orderBy('id')->limit($limit)->get();
            foreach ($rows as $row) {
                $stats[$this->send($row)]++;
            }
        } finally {
            $lock->release();
        }

        return $stats;
    }

    public function send(NotificationOutbox $row): string
    {
        $row->attempts++;
        try {
            $lead = $row->lead;
            $mailable = match ($row->type) {
                'echipa.cerere-noua' => new LeadNotificationMail($lead),
                'client.confirmare' => new LeadConfirmationMail($lead),
                'client.oferta' => new \App\Mail\EstimateMail($lead, \App\Models\Estimate::findOrFail($row->payload['estimate_id'])),
                default => throw new \RuntimeException('Tip de notificare necunoscut: '.$row->type),
            };
            Mail::to($row->recipient)->send($mailable->subject($row->subject));
            $row->fill(['status' => 'sent', 'sent_at' => now(), 'last_error' => null, 'next_attempt_at' => null])->save();
            $lead?->log('email', ['tip' => $row->type, 'rezultat' => 'trimis']);

            return 'sent';
        } catch (\Throwable $e) {
            $max = config('edoors.leads.max_attempts');
            $dead = $row->attempts >= $max;
            $delays = config('edoors.leads.retry_minutes');
            $row->fill([
                'status' => $dead ? 'dead' : 'failed',
                // Fără date personale în jurnal: doar clasa și mesajul tehnic al erorii.
                'last_error' => mb_substr(class_basename($e).': '.preg_replace('/[\w.+-]+@[\w.-]+/', '[adresă]', $e->getMessage()), 0, 480),
                'next_attempt_at' => $dead ? null : now()->addMinutes($delays[min($row->attempts - 1, count($delays) - 1)]),
            ])->save();
            Log::warning('Notificare netrimisă', ['outbox_id' => $row->id, 'tip' => $row->type, 'incercari' => $row->attempts, 'eroare' => class_basename($e)]);
            $row->lead?->log('email', ['tip' => $row->type, 'rezultat' => $dead ? 'abandonat după '.$row->attempts.' încercări' : 'eșuat, se reîncearcă']);

            return $dead ? 'dead' : 'failed';
        }
    }

    /** Retrimitere controlată din panou. */
    public function retry(NotificationOutbox $row): void
    {
        $row->fill(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'last_error' => null])->save();
    }
}
