<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\NotificationOutbox;
use App\Models\UnansweredQuestion;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $data = ['statuses' => Settings::leadStatuses()];
        if ($user->allows('leads.view')) {
            $since = now()->subDays(30);
            $staleBefore = now()->subHours(config('edoors.leads.stale_hours'));
            $base = fn () => Lead::query()->whereNull('anonymized_at');
            $data += [
                'new' => $base()->where('status', 'noua')->count(),
                // Cereri uitate: noi și fără răspuns peste pragul configurat, sau cu următorul contact depășit.
                'stale' => $base()->where(fn ($q) => $q->where(fn ($q) => $q->where('status', 'noua')->where('submitted_at', '<', $staleBefore))
                    ->orWhere(fn ($q) => $q->whereNotNull('next_contact_at')->where('next_contact_at', '<', now())->whereNotIn('status', ['castigata', 'pierduta'])))
                    ->orderBy('submitted_at')->limit(10)->get(),
                'byStatus' => $base()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
                'recent' => $base()->latest('submitted_at')->limit(8)->get(),
            ];
            if ($user->allows('reports.view')) {
                $rows = Lead::where('submitted_at', '>=', $since)->get(['origin', 'locale', 'county', 'status', 'submitted_at', 'first_response_at']);
                $group = fn (string $key) => $rows->groupBy(fn ($l) => $l->$key ?: '—')->map(fn ($g) => [
                    'n' => $g->count(), 'won' => $g->where('status', 'castigata')->count(),
                    'rate' => $g->count() ? round(100 * $g->where('status', 'castigata')->count() / $g->count()) : 0,
                ])->sortByDesc('n');
                $responded = $rows->filter(fn ($l) => $l->first_response_at && $l->submitted_at);
                $data['report'] = [
                    'total' => $rows->count(),
                    'response_hours' => $responded->count() ? round($responded->avg(fn ($l) => $l->submitted_at->diffInMinutes($l->first_response_at)) / 60, 1) : null,
                    'origin' => $group('origin'), 'locale' => $group('locale'), 'county' => $group('county')->take(10),
                    // Estimările anonime nu sunt clienți: se numără separat.
                    'anonymous_estimates' => Estimate::where('is_anonymous', true)->where('created_at', '>=', $since)->count(),
                ];
            }
        }
        if ($user->allows('notifications.view')) {
            $data['outbox'] = NotificationOutbox::select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        }
        if ($user->allows('kb.view')) {
            $data['unanswered'] = UnansweredQuestion::where('status', 'nou')->count();
        }

        return view('panou.home', $data);
    }
}
