<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Services\EstimateService;
use App\Services\LeadService;
use App\Services\OutboxSender;
use App\Services\PriceCalculator;
use App\Support\Money;
use Illuminate\Http\Request;

class ConfiguratorController extends Controller
{
    public function quote(Request $request, PriceCalculator $calc)
    {
        return response()->json($this->present($calc->quote($this->input($request))));
    }

    /** Generează estimarea anonimă + PDF. Recalculează pe server și cere reconfirmare dacă totalul s-a schimbat. */
    public function estimate(Request $request, PriceCalculator $calc, EstimateService $estimates)
    {
        $request->validate(['consent' => ['accepted'], 'hash' => ['required', 'string', 'size:64']], ['consent.accepted' => __('config.err_consent')]);
        $quote = $calc->quote($this->input($request));
        if (! hash_equals($quote['hash'], (string) $request->input('hash'))) {
            return response()->json(['changed' => true, 'message' => __('config.changed'), 'quote' => $this->present($quote)], 409);
        }
        $e = $estimates->create($quote, app()->getLocale());
        $estimates->pdf($e);
        // Jeton de sesiune pentru a atașa ulterior datele de contact fără reintroducerea configurației.
        $request->session()->put('estimate.'.$e->uuid, true);

        return response()->json([
            'number' => $e->number, 'uuid' => $e->uuid, 'pdf_url' => $estimates->temporaryUrl($e),
            'message' => __('config.pdf_ready', ['number' => $e->number, 'minutes' => config('edoors.estimates.link_ttl_minutes')]),
        ]);
    }

    /** Transformă estimarea anonimă în solicitare de contact, cu date minime și acord. */
    public function send(Request $request, Estimate $estimate, LeadService $leads, EstimateService $estimates)
    {
        abort_unless($request->session()->get('estimate.'.$estimate->uuid) === true, 403);
        if ($request->filled('website')) {
            return response()->json(['ok' => true, 'message' => __('config.send_done')]);
        }
        if ($estimates->isExpired($estimate)) {
            return response()->json(['message' => __('config.expired')], 410);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'phone' => ['required', 'string', 'regex:/^[0-9+()\s\-.]{7,22}$/'],
            'email' => ['nullable', 'email:rfc', 'max:190'], 'location' => ['nullable', 'string', 'max:160'], 'gdpr' => ['accepted'],
        ], ['phone.regex' => __('form.err_phone'), 'gdpr.accepted' => __('form.err_consent')]);
        $qty = array_sum(array_map(fn ($l) => $l['code'] === 'usa' ? $l['qty'] : 0, $estimate->lines));
        $result = $leads->submit([
            'kind' => 'configurator', 'origin' => 'configurator', 'locale' => app()->getLocale(), 'name' => strip_tags($data['name']), 'phone' => $data['phone'],
            'email' => $data['email'] ?? null, 'location' => isset($data['location']) ? strip_tags($data['location']) : null,
            'exact_quantity' => $qty, 'consent_request' => true, 'selection' => ['estimare' => $estimate->number],
            'source_title' => __('config.title'), 'source_url' => \App\Support\Urls::path('configurator'),
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')),
        ], 'e-'.$estimate->uuid);
        if ($result['created']) {
            $estimate->forceFill(['lead_id' => $result['lead']->id, 'is_anonymous' => false])->save();
            $result['lead']->forceFill(['estimate_id' => $estimate->id])->save();
            app()->terminating(fn () => rescue(fn () => app(OutboxSender::class)->processDue(5), report: false));
        }

        return response()->json(['ok' => true, 'message' => __('config.send_done')]);
    }

    /** Descărcare prin legătură semnată temporară; fișierul stă în stocarea privată. */
    public function pdf(Estimate $estimate, EstimateService $estimates)
    {
        return response()->file($estimates->pdf($estimate), [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$estimate->number.'.pdf"',
            'Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function input(Request $request): array
    {
        $lines = $request->input('lines');

        return ['lines' => is_array($lines) ? $lines : [], 'montaj' => $request->boolean('montaj'), 'transport' => $request->boolean('transport')];
    }

    private function present(array $q): array
    {
        $fmt = fn (?int $b) => $b === null ? null : Money::format($b);
        $q['lines'] = array_map(fn ($l) => $l + ['unit_fmt' => $fmt($l['unit_bani']), 'total_fmt' => $fmt($l['total_bani'])], $q['lines']);
        $q['total_fmt'] = $fmt($q['total_bani']);
        $q['services_fmt'] = $fmt($q['services_bani']);
        unset($q['input']);

        return $q;
    }
}
