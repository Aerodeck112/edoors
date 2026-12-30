<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadService;
use App\Support\Audit;
use App\Support\Settings;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    private const ORIGINS = ['formular', 'contact', 'configurator', 'asistent', 'produs', 'import-wp'];

    public function index(Request $request)
    {
        $statuses = Settings::leadStatuses();
        $view = $request->query('vedere') === 'kanban' ? 'kanban' : 'lista';
        $query = $this->filtered($request);
        $data = ['statuses' => $statuses, 'view' => $view, 'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'origins' => self::ORIGINS, 'counties' => Lead::whereNotNull('county')->distinct()->orderBy('county')->pluck('county')];
        if ($view === 'kanban') {
            $data['columns'] = collect($statuses)->mapWithKeys(fn ($s) => [$s['key'] => (clone $query)->where('status', $s['key'])->latest('submitted_at')->limit(40)->get()]);
        } else {
            $data['leads'] = $query->with('assignee')->latest('submitted_at')->paginate(30)->withQueryString();
        }

        return view('panou.leads.index', $data);
    }

    public function show(Lead $lead)
    {
        $lead->load(['events.user', 'assignee', 'product', 'estimates', 'outbox']);
        Audit::log('cerere.vizualizata', $lead);

        return view('panou.leads.show', [
            'lead' => $lead, 'statuses' => Settings::leadStatuses(), 'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'duplicates' => $lead->phone_normalized ? Lead::where('phone_normalized', $lead->phone_normalized)->where('id', '!=', $lead->id)->latest('submitted_at')->limit(10)->get() : collect(),
        ]);
    }

    public function update(Request $request, Lead $lead, LeadService $leads)
    {
        $keys = array_column(Settings::leadStatuses(), 'key');
        $data = $request->validate([
            'status' => ['sometimes', Rule::in($keys)], 'assigned_to' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'next_contact_at' => ['sometimes', 'nullable', 'date'],
        ]);
        $userId = $request->user()->id;
        if (isset($data['status']) && $data['status'] !== $lead->status) {
            $leads->setStatus($lead, $data['status'], $userId);
        }
        if (array_key_exists('assigned_to', $data) && (int) $data['assigned_to'] !== (int) $lead->assigned_to) {
            abort_unless($request->user()->allows('leads.assign') || (int) $data['assigned_to'] === $userId, 403);
            $lead->forceFill(['assigned_to' => $data['assigned_to']])->save();
            $lead->log('responsabil', ['user_id' => $data['assigned_to']], $userId);
        }
        if (array_key_exists('next_contact_at', $data)) {
            $lead->forceFill(['next_contact_at' => $data['next_contact_at']])->save();
            $lead->log('urmator_contact', ['la' => $data['next_contact_at']], $userId);
        }

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Cererea a fost actualizată.');
    }

    public function note(Request $request, Lead $lead)
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:4000']]);
        $lead->log('nota', ['text' => strip_tags($data['note'])], $request->user()->id);

        return back()->with('status', 'Nota a fost adăugată.');
    }

    /** Export CSV al filtrului curent; celulele care încep cu = + - @ sunt neutralizate (formule în Excel). */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->oldest('submitted_at');
        Audit::log('cereri.export', null, ['filtre' => $request->query(), 'randuri' => (clone $query)->count()]);
        $statuses = array_column(Settings::leadStatuses(), 'label', 'key');

        return response()->streamDownload(function () use ($query, $statuses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Data', 'Stare', 'Tip', 'Origine', 'Limbă', 'Nume', 'Telefon', 'E-mail', 'Localitate', 'Județ', 'Uși', 'Cantitate exactă', 'Stil', 'Serviciu', 'Interval', 'Mesaj', 'Pagină', 'Acord solicitare', 'Acord marketing', 'Duplicat'], ';');
            $query->chunk(500, function ($rows) use ($out, $statuses) {
                foreach ($rows as $l) {
                    fputcsv($out, array_map([Text::class, 'csvSafe'], [$l->id, $l->submitted_at?->format('Y-m-d H:i'), $statuses[$l->status] ?? $l->status, $l->kind, $l->origin, $l->locale,
                        $l->name, $l->phone, $l->email, $l->location, $l->county, $l->door_count, $l->exact_quantity, $l->door_style, $l->service_type, $l->contact_time,
                        $l->message, $l->source_url, $l->consent_request ? 'da' : 'nu', $l->consent_marketing ? 'da' : 'nu', $l->duplicate_of ? 'posibil' : '']), ';');
                }
            });
            fclose($out);
        }, 'cereri-edoors-'.now()->format('Ymd-Hi').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function anonymize(Request $request, Lead $lead, LeadService $leads)
    {
        $leads->anonymize($lead, $request->user()->id);
        Audit::log('cerere.anonimizata', $lead);

        return redirect()->route('panou.leads.index')->with('status', 'Datele personale ale cererii au fost șterse.');
    }

    private function filtered(Request $request)
    {
        $q = Lead::query();
        if ($s = $request->query('stare')) {
            $q->where('status', $s);
        }
        if ($o = $request->query('origine')) {
            $q->where('origin', $o);
        }
        if ($c = $request->query('judet')) {
            $q->where('county', $c);
        }
        if ($r = $request->query('responsabil')) {
            $r === 'nimeni' ? $q->whereNull('assigned_to') : $q->where('assigned_to', (int) $r);
        }
        if ($from = $request->date('de_la')) {
            $q->where('submitted_at', '>=', $from->startOfDay());
        }
        if ($to = $request->date('pana_la')) {
            $q->where('submitted_at', '<=', $to->endOfDay());
        }
        if ($term = trim((string) $request->query('q'))) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $digits = preg_replace('/\D/', '', $term);
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('location', 'like', $like)
                ->orWhere('message', 'like', $like)->when(strlen($digits) >= 4, fn ($w) => $w->orWhere('phone_normalized', 'like', '%'.$digits.'%')));
        }

        return $q;
    }
}
