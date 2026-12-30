<?php

namespace App\Http\Controllers\Panou;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Media;
use App\Models\NotificationOutbox;
use App\Models\Redirect;
use App\Models\TariffVersion;
use App\Models\UrlEntry;
use App\Models\User;
use App\Services\MediaProcessor;
use App\Services\OutboxSender;
use App\Services\PriceCalculator;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Settings;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Secțiunile administrative mici ale panoului: media, tarife, showroom, campanii, SEO, notificări, utilizatori, securitate, jurnal. */
class AdminController extends Controller
{
    // ───── Media ─────
    public function media(Request $request)
    {
        $q = Media::latest('id');
        if ($request->query('alt') === 'lipsa') {
            $q->where('kind', 'image')->where(fn ($w) => $w->whereNull('alt')->orWhere('alt', '[]')->orWhere('alt', '{}'));
        }
        if ($t = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('original_name', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('source_url', 'like', '%'.addcslashes($t, '%_\\').'%'));
        }

        return view('panou.admin.media', ['media' => $q->paginate(48)->withQueryString(), 'missingAlt' => Media::where('kind', 'image')->where(fn ($w) => $w->whereNull('alt')->orWhere('alt', '[]')->orWhere('alt', '{}'))->count()]);
    }

    public function mediaUpdate(Request $request, Media $media)
    {
        $data = $request->validate(['alt' => ['nullable', 'array'], 'alt.*' => ['nullable', 'string', 'max:250'], 'caption' => ['nullable', 'string', 'max:250']]);
        $media->update(['alt' => array_filter(array_map(fn ($v) => trim(strip_tags((string) $v)), $data['alt'] ?? [])) ?: null, 'caption' => $data['caption'] ?? null]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Textul alternativ a fost salvat.');
    }

    public function mediaUpload(Request $request, MediaProcessor $processor)
    {
        $request->validate(['file' => ['required', 'file', 'max:12288'], 'alt' => ['nullable', 'string', 'max:250']]);
        try {
            $m = $processor->storeUpload($request->file('file'), ['alt' => $request->filled('alt') ? ['ro' => strip_tags($request->input('alt'))] : null]);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        Audit::log('media.incarcat', $m);

        return back()->with('status', 'Fișierul a fost încărcat.');
    }

    // ───── Servicii și tarife ─────
    public function tariffs()
    {
        return view('panou.admin.tariffs', ['tariffs' => TariffVersion::latest('id')->get(), 'active' => TariffVersion::active()]);
    }

    /** Fiecare modificare creează o versiune nouă; estimările emise păstrează versiunea lor. */
    public function tariffStore(Request $request)
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:tariff_versions,version'],
            'montaj_lei' => ['required', 'string'], 'transport_lei' => ['required', 'string'], 'transport_max_qty' => ['required', 'integer', 'min:1', 'max:200'],
            'door_types' => ['nullable', 'string', 'max:6000'], 'valid_from' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $montaj = Money::parse($data['montaj_lei']);
        $transport = Money::parse($data['transport_lei']);
        if ($montaj === null || $transport === null) {
            return back()->withErrors(['montaj_lei' => 'Sume nevalide.'])->withInput();
        }
        $types = [];
        foreach (preg_split('/\R/', (string) ($data['door_types'] ?? '')) as $line) {
            // Format pe linie: Denumire | preț în lei (opțional)
            $parts = array_map('trim', explode('|', $line));
            if (($parts[0] ?? '') === '') {
                continue;
            }
            $price = isset($parts[1]) && $parts[1] !== '' ? Money::parse($parts[1]) : null;
            $types[] = array_filter(['key' => Str::slug($parts[0]), 'label' => ['ro' => mb_substr($parts[0], 0, 120)], 'price_bani' => $price], fn ($v) => $v !== null);
        }
        $rules = PriceCalculator::defaultRules();
        $rules['montaj_bani_per_buc'] = $montaj;
        $rules['transport'] = [['max_qty' => (int) $data['transport_max_qty'], 'bani' => $transport], ['max_qty' => null, 'bani' => 0]];
        $rules['door_types'] = $types;
        $t = TariffVersion::create(['version' => $data['version'], 'rules' => $rules, 'status' => 'draft', 'valid_from' => $data['valid_from'] ?? null, 'notes' => $data['notes'] ?? null]);
        Audit::log('tarif.creat', $t);

        return back()->with('status', 'Versiunea '.$t->version.' a fost salvată ca ciornă. Activeaz-o când este confirmată.');
    }

    public function tariffActivate(Request $request, TariffVersion $tariff)
    {
        $confirmed = $request->boolean('confirmed_by_owner');
        TariffVersion::where('status', 'active')->where('id', '!=', $tariff->id)->update(['status' => 'archived']);
        $tariff->update(['status' => 'active', 'confirmed_by_owner' => $confirmed]);
        Audit::log('tarif.activat', $tariff, ['confirmat' => $confirmed]);

        return back()->with('status', 'Versiunea '.$tariff->version.' este acum activă.');
    }

    // ───── Showroom și setări ─────
    public function showroom()
    {
        return view('panou.admin.showroom', ['c' => Settings::contact(), 'ui' => Settings::get('ui_translation_approved', []),
            'assistant' => ['enabled' => Settings::get('assistant_enabled', true), 'name' => Settings::get('assistant_name', config('edoors.brand.assistant_name'))]]);
    }

    public function showroomUpdate(Request $request)
    {
        $data = $request->validate([
            'phone_display' => ['required', 'string', 'max:30'], 'phone_e164' => ['required', 'regex:/^\+[1-9]\d{7,14}$/'], 'email' => ['required', 'email', 'max:190'],
            'showroom_address' => ['required', 'string', 'max:250'], 'legal_name' => ['nullable', 'string', 'max:160'], 'facebook' => ['nullable', 'url', 'max:250'],
            'opening_hours_text' => ['nullable', 'string', 'max:300'], 'lat' => ['nullable', 'numeric', 'between:-90,90'], 'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'confirmed' => ['nullable', 'boolean'], 'ui_hu' => ['nullable', 'boolean'], 'ui_en' => ['nullable', 'boolean'],
            'assistant_enabled' => ['nullable', 'boolean'], 'assistant_name' => ['required', 'string', 'max:40'],
        ]);
        $contact = array_filter(collect($data)->only(['phone_display', 'phone_e164', 'email', 'showroom_address', 'legal_name', 'facebook', 'opening_hours_text', 'lat', 'lng'])->all(), fn ($v) => $v !== null && $v !== '');
        $contact['confirmed'] = (bool) ($data['confirmed'] ?? false);
        Settings::set('contact', $contact);
        if ($request->user()->allows('translations.edit')) {
            Settings::set('ui_translation_approved', ['hu' => (bool) ($data['ui_hu'] ?? false), 'en' => (bool) ($data['ui_en'] ?? false)]);
        }
        if ($request->user()->allows('settings.edit')) {
            Settings::set('assistant_enabled', (bool) ($data['assistant_enabled'] ?? false));
            Settings::set('assistant_name', strip_tags($data['assistant_name']));
        }
        Audit::log('showroom.editat', null, ['confirmat' => $contact['confirmed']]);

        return back()->with('status', 'Datele showroomului au fost salvate.');
    }

    // ───── Campanii ─────
    public function campaigns()
    {
        return view('panou.admin.campaigns', ['campaigns' => Campaign::orderByDesc('starts_on')->get()]);
    }

    public function campaignUpdate(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'banner_ro' => ['nullable', 'string', 'max:300'], 'banner_hu' => ['nullable', 'string', 'max:300'], 'banner_en' => ['nullable', 'string', 'max:300'],
            'terms' => ['nullable', 'string', 'max:5000'], 'enabled' => ['nullable', 'boolean'], 'archived' => ['nullable', 'boolean'], 'terms_confirmed' => ['nullable', 'boolean'],
        ]);
        $content = $campaign->content ?? [];
        foreach (['ro', 'hu', 'en'] as $l) {
            $content[$l]['banner'] = strip_tags((string) ($data['banner_'.$l] ?? ''));
        }
        // O campanie arhivată nu poate fi pornită din greșeală: reactivarea cere dezarhivare, termeni confirmați și date noi.
        $campaign->update(['name' => $data['name'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'content' => $content, 'terms' => $data['terms'] ?? null,
            'archived' => (bool) ($data['archived'] ?? false), 'terms_confirmed' => (bool) ($data['terms_confirmed'] ?? false),
            'enabled' => (bool) ($data['enabled'] ?? false) && ! ($data['archived'] ?? false) && ($data['terms_confirmed'] ?? false)]);
        Audit::log('campanie.editata', $campaign, ['activa' => $campaign->enabled]);

        return back()->with('status', $campaign->isActive() ? 'Campania este activă pe site.' : 'Campania a fost salvată și nu este afișată pe site.');
    }

    // ───── SEO și URL-uri ─────
    public function seo(Request $request)
    {
        $q = UrlEntry::orderBy('path');
        foreach (['actiune' => 'action', 'limba' => 'locale', 'tip' => 'type'] as $param => $col) {
            if ($v = $request->query($param)) {
                $q->where($col, $v);
            }
        }
        if ($t = trim((string) $request->query('q'))) {
            $q->where('path', 'like', '%'.addcslashes($t, '%_\\').'%');
        }

        return view('panou.admin.seo', ['entries' => $q->paginate(60)->withQueryString(), 'redirects' => Redirect::orderBy('from_path')->get(),
            'summary' => UrlEntry::selectRaw('action, count(*) n')->groupBy('action')->pluck('n', 'action')]);
    }

    public function seoExport()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['cale', 'limba', 'tip', 'actiune', 'redirect_catre', 'indexabil', 'in_sitemap', 'titlu', 'descriere', 'motiv', 'stare_veche', 'ultima_stare'], ';');
            foreach (UrlEntry::orderBy('path')->cursor() as $e) {
                fputcsv($out, array_map([Text::class, 'csvSafe'], [$e->path, $e->locale, $e->type, $e->action, $e->redirect_to, (int) $e->indexable, (int) $e->in_sitemap, $e->title, $e->description, $e->reason, $e->old_status, $e->last_status]), ';');
            }
            fclose($out);
        }, 'registru-url-edoors.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Import CSV în registru (coloanele din export). Actualizează doar titlu/descriere/acțiune/redirect/indexare. */
    public function seoImport(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:4096', 'mimes:csv,txt']]);
        $h = fopen($request->file('file')->getRealPath(), 'r');
        $head = array_map(fn ($c) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $c)), fgetcsv($h, 0, ';') ?: []);
        $n = 0;
        $skipped = 0;
        while (($row = fgetcsv($h, 0, ';')) !== false) {
            $r = @array_combine($head, array_pad($row, count($head), null));
            $e = $r ? UrlEntry::where('path', trim((string) ($r['cale'] ?? ''), '/'))->where('locale', $r['limba'] ?? 'ro')->first() : null;
            if (! $e || ! in_array($r['actiune'] ?? '', ['pastrat', 'redirect', 'retras', 'nou', 'exceptie'], true) || ($r['actiune'] === 'redirect' && trim((string) $r['redirect_catre']) === '')) {
                $skipped++;

                continue;
            }
            $e->update(['action' => $r['actiune'], 'redirect_to' => $r['actiune'] === 'redirect' ? trim($r['redirect_catre'], '/ ') : null,
                'indexable' => (bool) (int) ($r['indexabil'] ?? 1), 'in_sitemap' => (bool) (int) ($r['in_sitemap'] ?? 1),
                'title' => mb_substr(ltrim((string) ($r['titlu'] ?? ''), "'"), 0, 300) ?: null, 'description' => mb_substr(ltrim((string) ($r['descriere'] ?? ''), "'"), 0, 500) ?: null,
                'reason' => mb_substr((string) ($r['motiv'] ?? ''), 0, 300) ?: null]);
            $n++;
        }
        fclose($h);
        Audit::log('seo.import', null, ['actualizate' => $n, 'sarite' => $skipped]);

        return back()->with('status', "Registru actualizat: $n rânduri; $skipped sărite (necunoscute sau nevalide).");
    }

    public function redirectStore(Request $request)
    {
        $data = $request->validate(['from_path' => ['required', 'string', 'max:400'], 'to_path' => ['required', 'string', 'max:600'], 'code' => ['required', Rule::in([301, 302])], 'reason' => ['nullable', 'string', 'max:250']]);
        $from = trim(parse_url($data['from_path'], PHP_URL_PATH) ?? '', '/');
        $to = preg_match('#^https?://#', $data['to_path']) ? null : trim($data['to_path'], '/');
        // Fără redirecționări externe sau în lanț/buclă.
        if ($to === null || $from === '' || $from === $to || Redirect::where('from_path', $to)->exists() || Redirect::where('to_path', $from)->exists()) {
            return back()->withErrors(['from_path' => 'Redirecționare nevalidă: destinația trebuie să fie o pagină internă, fără lanțuri sau bucle.'])->withInput();
        }
        $r = Redirect::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'code' => (int) $data['code'], 'active' => true, 'reason' => $data['reason'] ?? null, 'created_by' => $request->user()->id]);
        Audit::log('redirect.salvat', $r);

        return back()->with('status', 'Redirecționarea a fost salvată.');
    }

    public function redirectDestroy(Redirect $redirect)
    {
        Audit::log('redirect.sters', $redirect, ['din' => $redirect->from_path, 'catre' => $redirect->to_path]);
        $redirect->delete();

        return back()->with('status', 'Redirecționarea a fost ștearsă.');
    }

    // ───── Notificări ─────
    public function outbox(Request $request)
    {
        $q = NotificationOutbox::with('lead')->latest('id');
        if ($s = $request->query('stare')) {
            $q->where('status', $s);
        }

        return view('panou.admin.outbox', ['rows' => $q->paginate(40)->withQueryString(), 'counts' => NotificationOutbox::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'mailer' => config('mail.default')]);
    }

    public function outboxRetry(NotificationOutbox $row, OutboxSender $sender)
    {
        $sender->retry($row);
        Audit::log('notificare.retrimisa', $row);
        $result = rescue(fn () => $sender->send($row->fresh()), 'failed', false);

        return back()->with('status', $result === 'sent' ? 'Notificarea a fost trimisă.' : 'Trimiterea a eșuat din nou; rămâne în coadă.');
    }

    // ───── Utilizatori ─────
    public function users()
    {
        return view('panou.admin.users', ['users' => User::orderBy('name')->get(), 'roles' => Role::cases()]);
    }

    public function userStore(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::enum(Role::class)], 'password' => ['required', Password::defaults()]]);
        $u = new User(['name' => strip_tags($data['name']), 'email' => mb_strtolower($data['email']), 'password' => $data['password']]);
        $u->forceFill(['role' => $data['role'], 'is_active' => true])->save();
        Audit::log('utilizator.creat', $u, ['rol' => $data['role']]);

        return back()->with('status', 'Contul a fost creat. La prima autentificare, utilizatorul își activează autentificarea în doi pași.');
    }

    public function userUpdate(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)], 'is_active' => ['nullable', 'boolean'], 'reset_mfa' => ['nullable', 'boolean'], 'password' => ['nullable', Password::defaults()]]);
        $active = (bool) ($data['is_active'] ?? false);
        // Ultimul administrator tehnic activ nu poate fi retrogradat sau dezactivat.
        $lastAdmin = $user->role === Role::AdminTehnic && User::where('role', Role::AdminTehnic->value)->where('is_active', true)->count() <= 1;
        if ($lastAdmin && ($data['role'] !== Role::AdminTehnic->value || ! $active)) {
            return back()->withErrors(['role' => 'Trebuie să rămână cel puțin un administrator tehnic activ.']);
        }
        $changes = ['role' => $data['role'], 'is_active' => $active];
        if (! empty($data['reset_mfa'])) {
            $changes += ['mfa_secret' => null, 'mfa_enabled_at' => null, 'mfa_recovery_codes' => null, 'mfa_last_step' => null];
        }
        if (! empty($data['password'])) {
            $changes['password'] = Hash::make($data['password']);
        }
        // Orice schimbare de rol, parolă, MFA sau dezactivare închide sesiunile existente ale contului.
        $changes['sessions_valid_from'] = now();
        $user->forceFill($changes)->save();
        Audit::log('utilizator.modificat', $user, ['rol' => $data['role'], 'activ' => $active, 'mfa_resetat' => ! empty($data['reset_mfa']), 'parola_schimbata' => ! empty($data['password'])]);

        return back()->with('status', 'Contul a fost actualizat; sesiunile lui deschise au fost închise.');
    }

    // ───── Securitate și jurnal ─────
    public function security()
    {
        $checks = [
            ['Mediu de producție', app()->environment('production'), 'APP_ENV=production'],
            ['Modul de depanare este oprit', ! config('app.debug'), 'APP_DEBUG=false'],
            ['Conexiune HTTPS', request()->isSecure(), 'Certificat TLS activ și APP_URL cu https'],
            ['Cookie-uri de sesiune doar pe HTTPS', (bool) config('session.secure'), 'SESSION_SECURE_COOKIE=true'],
            ['Politica de conținut (CSP) aplicată', ! config('edoors.security.csp_report_only'), 'EDOORS_CSP_REPORT_ONLY=false după perioada de observare'],
            ['HSTS activ', (bool) config('edoors.security.hsts'), 'EDOORS_HSTS=true după confirmarea HTTPS pe tot domeniul'],
            ['Instalatorul este blocat', ! is_file(public_path('install.php')) || is_file(storage_path('app/instalat.lock')), 'Șterge public/install.php după instalare'],
            ['Chei de actualizare de producție configurate', count(config('edoors.updates.trusted_keys')) > 0, 'EDOORS_UPDATE_PUBLIC_KEYS'],
            ['Toți utilizatorii activi au autentificare în doi pași', User::where('is_active', true)->whereNull('mfa_enabled_at')->doesntExist(), 'Fiecare cont își activează MFA la prima autentificare'],
            ['Date de contact confirmate de proprietar', (bool) Settings::contact('confirmed'), 'Showroom → bifează confirmarea'],
        ];

        return view('panou.admin.security', ['checks' => $checks, 'broken' => Audit::verifyChain(), 'version' => config('edoors.version')]);
    }

    public function audit(Request $request)
    {
        $q = AuditLog::latest('id');
        if ($a = trim((string) $request->query('actiune'))) {
            $q->where('action', 'like', addcslashes($a, '%_\\').'%');
        }

        return view('panou.admin.audit', ['rows' => $q->paginate(60)->withQueryString(), 'users' => User::pluck('name', 'id')]);
    }
}
