<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\ChatSession;
use App\Models\Estimate;
use App\Models\User;
use App\Services\Assistant\KnowledgeBase;
use App\Services\OutboxSender;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Sarcini de întreținere, rulate de cron (o dată pe minut) sau manual. */
class Maintenance extends Command
{
    protected $signature = 'edoors:run {task : outbox|kb-sync|retention|user|audit-verify}
        {--email= : (user) adresa} {--name= : (user) numele} {--role=admin_tehnic : (user) rolul} {--password= : (user) parola; implicit se citește din EDOORS_ADMIN_PASSWORD}';

    protected $description = 'Întreținere eDoors: coada de notificări, baza asistentului, retenție, conturi';

    public function handle(OutboxSender $outbox, KnowledgeBase $kb): int
    {
        switch ($this->argument('task')) {
            case 'outbox':
                $this->line(json_encode($outbox->processDue()));

                return self::SUCCESS;
            case 'kb-sync':
                [$changed, $retired, $indexed] = $kb->syncContent();
                $this->info("Bază de cunoștințe: $changed actualizate, $retired retrase, $indexed reindexate.");

                return self::SUCCESS;
            case 'retention':
                // Conversațiile asistentului și estimările anonime nu se păstrează peste termenul configurat.
                $chat = ChatSession::where('updated_at', '<', now()->subDays(config('edoors.assistant.retention_days')))->whereNull('lead_id')->delete();
                $est = Estimate::where('is_anonymous', true)->whereNull('lead_id')->where('created_at', '<', now()->subDays(90))->get()
                    ->each(function (Estimate $e) {
                        if ($e->pdf_path) {
                            @unlink(storage_path('app/private/'.$e->pdf_path));
                        }
                        $e->delete();
                    })->count();
                $this->info("Retenție: $chat conversații și $est estimări anonime șterse.");

                return self::SUCCESS;
            case 'audit-verify':
                $broken = Audit::verifyChain();
                $this->line($broken === null ? 'Jurnal intact.' : 'Lanț întrerupt la rândul #'.$broken);

                return $broken === null ? self::SUCCESS : self::FAILURE;
            case 'user':
                $password = $this->option('password') ?: env('EDOORS_ADMIN_PASSWORD') ?: $this->secret('Parolă');
                $data = ['email' => mb_strtolower((string) $this->option('email')), 'name' => (string) $this->option('name'), 'role' => (string) $this->option('role'), 'password' => (string) $password];
                $v = Validator::make($data, ['email' => ['required', 'email'], 'name' => ['required'], 'role' => ['required', 'in:'.implode(',', array_column(Role::cases(), 'value'))], 'password' => ['required', Password::defaults()]]);
                if ($v->fails()) {
                    $this->error(implode(' ', $v->errors()->all()));

                    return self::FAILURE;
                }
                $u = User::firstOrNew(['email' => $data['email']]);
                $u->forceFill(['name' => $data['name'], 'role' => $data['role'], 'password' => Hash::make($data['password']), 'is_active' => true, 'sessions_valid_from' => now()])->save();
                Audit::log('utilizator.creat-cli', $u, ['rol' => $data['role']]);
                $this->info('Cont pregătit: '.$u->email.' ('.$data['role'].'). Autentificarea în doi pași se activează la prima intrare.');

                return self::SUCCESS;
        }
        $this->error('Sarcină necunoscută.');

        return self::FAILURE;
    }
}
