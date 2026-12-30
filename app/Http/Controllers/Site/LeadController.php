<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Models\Product;
use App\Services\LeadService;
use App\Services\OutboxSender;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    private const PHONE = 'regex:/^[0-9+()\s\-.]{7,22}$/';

    public function store(Request $request, LeadService $leads)
    {
        // Câmp capcană: roboții primesc un răspuns de succes, dar nu se salvează nimic.
        if ($request->filled('website')) {
            return $this->done($request, null);
        }
        $data = $request->validate([
            'door_count' => ['required', Rule::in(array_keys(LeadService::DOOR_COUNTS))],
            'door_style' => ['required', Rule::in(array_keys(LeadService::STYLES))],
            'service_type' => ['required', Rule::in(array_keys(LeadService::SERVICES))],
            'location' => ['required', 'string', 'max:160'],
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', self::PHONE],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'contact_time' => ['nullable', Rule::in(array_keys(LeadService::TIMES))],
            'message' => ['nullable', 'string', 'max:3000'],
            'gdpr' => ['accepted'],
            'marketing' => ['nullable', 'boolean'],
            'product_id' => ['nullable', 'integer'],
            'source_title' => ['nullable', 'string', 'max:300'],
            'source_url' => ['nullable', 'string', 'max:600'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], ['phone.regex' => __('form.err_phone'), 'gdpr.accepted' => __('form.err_consent')]);

        $product = ! empty($data['product_id']) ? Product::published()->find($data['product_id']) : null;
        // Valorile istorice (etichetele românești ale formularului original) se păstrează pentru continuitate cu WordPress.
        $result = $leads->submit([
            'kind' => 'cerere', 'origin' => $product ? 'produs' : 'formular', 'locale' => app()->getLocale(),
            'door_count' => LeadService::DOOR_COUNTS[$data['door_count']], 'door_style' => LeadService::STYLES[$data['door_style']],
            'service_type' => LeadService::SERVICES[$data['service_type']], 'location' => strip_tags($data['location']),
            'name' => strip_tags($data['name']), 'phone' => $data['phone'], 'email' => $data['email'] ?? null,
            'contact_time' => LeadService::TIMES[$data['contact_time'] ?? 'oricand'], 'message' => isset($data['message']) ? strip_tags($data['message']) : null,
            'consent_request' => true, 'consent_marketing' => (bool) ($data['marketing'] ?? false),
            'product_id' => $product?->id, 'selection' => $product ? ['produs' => $product->fullName('ro'), 'cale' => $product->path] : null,
            'source_title' => isset($data['source_title']) ? strip_tags($data['source_title']) : null, 'source_url' => $this->safeSource($data['source_url'] ?? null),
            'attribution' => $this->attribution($request), 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')),
        ], 'f-'.$data['idempotency_key']);

        return $this->done($request, $result);
    }

    /** Cerere scurtă de reapelare: doar nume și telefon. */
    public function callback(Request $request, LeadService $leads)
    {
        if ($request->filled('website')) {
            return $this->done($request, null);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'phone' => ['required', 'string', self::PHONE], 'gdpr' => ['accepted'],
            'source_title' => ['nullable', 'string', 'max:300'], 'source_url' => ['nullable', 'string', 'max:600'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], ['phone.regex' => __('form.err_phone'), 'gdpr.accepted' => __('form.err_consent')]);
        $result = $leads->submit([
            'kind' => 'reapelare', 'origin' => 'contact', 'locale' => app()->getLocale(), 'name' => strip_tags($data['name']), 'phone' => $data['phone'],
            'consent_request' => true, 'source_title' => isset($data['source_title']) ? strip_tags($data['source_title']) : null,
            'source_url' => $this->safeSource($data['source_url'] ?? null), 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')),
        ], 'r-'.$data['idempotency_key']);

        return $this->done($request, $result, __('form.callback_success'));
    }

    private function done(Request $request, ?array $result, ?string $message = null)
    {
        if ($result && $result['created']) {
            // Trimiterea e-mailului se încearcă după răspuns; dacă SMTP e oprit, rândul rămâne în coadă pentru cron.
            app()->terminating(fn () => rescue(fn () => app(OutboxSender::class)->processDue(5), report: false));
        }
        $message ??= __('form.success_text');
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'reference' => $result ? $result['lead']->uuid : null]);
        }

        return back()->with('lead_success', $message);
    }

    private function safeSource(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);

        return $host === parse_url(config('app.url'), PHP_URL_HOST) || $host === request()->getHost() ? strtok($url, '#') : null;
    }

    /** Atribuirea campaniei se colectează doar dacă vizitatorul a acceptat măsurarea. */
    private function attribution(Request $request): ?array
    {
        if (! preg_match('/^v\d+\.1/', (string) $request->cookie('edoors_consent'))) {
            return null;
        }
        $a = array_filter($request->only(['utm_source', 'utm_medium', 'utm_campaign']), fn ($v) => is_string($v) && $v !== '');

        return $a ? array_map(fn ($v) => mb_substr(strip_tags($v), 0, 100), $a) : null;
    }
}
