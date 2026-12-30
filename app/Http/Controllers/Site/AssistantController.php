<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\Assistant\Edors;
use App\Services\LeadService;
use App\Services\OutboxSender;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function message(Request $request, Edors $edors)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000'], 'session' => ['nullable', 'uuid']]);
        $locale = app()->getLocale();
        $session = $edors->session($data['session'] ?? null, $locale);
        $reply = $edors->reply($session, $data['message'], $locale);

        return response()->json(['session' => $session->uuid, 'reply' => $reply])->header('Cache-Control', 'no-store');
    }

    /** Transfer către echipă: doar cu acord explicit, după ce vizitatorul a văzut rezumatul care va fi trimis. */
    public function transfer(Request $request, Edors $edors, LeadService $leads)
    {
        if ($request->filled('website')) {
            return response()->json(['ok' => true, 'message' => __('assistant.transfer_done')]);
        }
        $data = $request->validate([
            'session' => ['required', 'uuid'], 'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^[0-9+()\s\-.]{7,22}$/'], 'gdpr' => ['accepted'], 'confirm' => ['accepted'],
        ], ['phone.regex' => __('form.err_phone'), 'gdpr.accepted' => __('form.err_consent'), 'confirm.accepted' => __('assistant.err_confirm')]);
        $session = ChatSession::where('uuid', $data['session'])->firstOrFail();
        $summary = $edors->summary($session, 'ro');
        $state = $session->state ?? [];
        $result = $leads->submit([
            'kind' => 'asistent', 'origin' => 'asistent', 'locale' => app()->getLocale(), 'name' => strip_tags($data['name']), 'phone' => $data['phone'],
            'location' => $state['location'] ?? null, 'exact_quantity' => $state['quantity'] ?? null,
            'message' => $summary ? collect($summary)->map(fn ($v, $k) => $k.': '.$v)->implode("\n") : null,
            'consent_request' => true, 'selection' => ['rezumat' => $summary],
            'source_title' => 'Asistent', 'source_url' => null, 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')),
        ], 'a-'.$session->uuid);
        if ($result['created']) {
            $session->forceFill(['lead_id' => $result['lead']->id])->save();
            app()->terminating(fn () => rescue(fn () => app(OutboxSender::class)->processDue(5), report: false));
        }

        return response()->json(['ok' => true, 'message' => __('assistant.transfer_done')]);
    }

    public function feedback(Request $request)
    {
        $data = $request->validate(['session' => ['required', 'uuid'], 'message_id' => ['required', 'integer'], 'helpful' => ['required', 'boolean']]);
        ChatMessage::where('id', $data['message_id'])->where('role', 'assistant')
            ->whereHas('session', fn ($q) => $q->where('uuid', $data['session']))->update(['feedback' => $data['helpful'] ? 1 : -1]);

        return response()->json(['ok' => true]);
    }
}
