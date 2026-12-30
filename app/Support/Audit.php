<?php

namespace App\Support;

use App\Models\AuditLog;

class Audit
{
    private const SENSITIVE = ['password', 'token', 'secret', 'code', 'mfa', 'key', 'phone', 'email'];

    /** Jurnal administrativ cu lanț de hash-uri (modificările ulterioare ale rândurilor devin detectabile). */
    public static function log(string $action, mixed $subject = null, array $data = []): AuditLog
    {
        foreach ($data as $k => $v) {
            foreach (self::SENSITIVE as $s) {
                if (is_string($k) && str_contains(strtolower($k), $s)) {
                    $data[$k] = '[ascuns]';
                }
            }
        }
        $prev = AuditLog::query()->latest('id')->value('hash');
        $row = [
            'user_id' => auth()->id(), 'action' => $action,
            'subject_type' => is_object($subject) ? class_basename($subject) : (is_string($subject) ? $subject : null),
            'subject_id' => is_object($subject) && method_exists($subject, 'getKey') ? (string) $subject->getKey() : null,
            'data' => $data ?: null, 'ip' => request()?->ip(), 'prev_hash' => $prev, 'created_at' => now(),
        ];
        $row['hash'] = hash('sha256', json_encode([$prev, $row['user_id'], $row['action'], $row['subject_type'], $row['subject_id'], $row['data'], $row['created_at']->toIso8601String()]));

        return AuditLog::create($row);
    }

    /** @return int|null id-ul primului rând cu lanț rupt, sau null dacă jurnalul e intact */
    public static function verifyChain(): ?int
    {
        $prev = null;
        foreach (AuditLog::query()->orderBy('id')->cursor() as $row) {
            $expected = hash('sha256', json_encode([$prev, $row->user_id, $row->action, $row->subject_type, $row->subject_id, $row->data, $row->created_at->toIso8601String()]));
            if ($row->prev_hash !== $prev || $row->hash !== $expected) {
                return $row->id;
            }
            $prev = $row->hash;
        }

        return null;
    }
}
