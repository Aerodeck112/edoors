<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\NotificationOutbox;
use App\Models\Product;
use App\Models\TariffVersion;
use App\Services\EstimateService;
use App\Services\OutboxSender;
use App\Services\PriceCalculator;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EstimateController extends Controller
{
    public function index(Request $request)
    {
        $q = Estimate::with('lead')->latest('id');
        if ($request->query('tip') === 'oferte') {
            $q->where('is_anonymous', false);
        } elseif ($request->query('tip') === 'anonime') {
            $q->where('is_anonymous', true);
        }
        if ($n = trim((string) $request->query('q'))) {
            $q->where('number', 'like', '%'.addcslashes($n, '%_\\').'%');
        }

        return view('panou.estimates.index', ['estimates' => $q->paginate(30)->withQueryString()]);
    }

    public function show(Estimate $estimate, EstimateService $service)
    {
        $root = $estimate->parent_id ? Estimate::find($estimate->parent_id) : $estimate;
        $chain = Estimate::where('id', $root?->id)->orWhere('parent_id', $root?->id)->orWhere('parent_id', $estimate->id)->orderBy('revision')->get();

        return view('panou.estimates.show', ['e' => $estimate->load('lead', 'tariff'), 'chain' => $chain, 'expired' => $service->isExpired($estimate)]);
    }

    public function create(Request $request)
    {
        $lead = Lead::findOrFail($request->integer('cerere'));
        $from = $request->integer('din') ? Estimate::where('lead_id', $lead->id)->find($request->integer('din')) : $lead->estimates()->latest('id')->first();

        return view('panou.estimates.form', [
            'lead' => $lead, 'from' => $from, 'tariff' => TariffVersion::active(),
            'products' => Product::published()->whereIn('type', ['usa-interior'])->orderBy('sort')->get(['id', 'name', 'price_bani', 'family', 'finish']),
            'lines' => old('lines', $from ? collect($from->lines)->where('code', 'usa')->map(fn ($l) => [
                'product_id' => $l['product_id'] ?? null, 'label' => $l['label'], 'quantity' => $l['qty'], 'room' => $l['room'] ?? null,
                'unit_lei' => isset($l['unit_bani']) ? number_format($l['unit_bani'] / 100, 2, ',', '') : '',
            ])->values()->all() : [['quantity' => $lead->exact_quantity ?: 1]]),
            'montaj' => old('montaj', $from ? collect($from->lines)->contains('code', 'montaj') : true),
            'transport' => old('transport', $from ? collect($from->lines)->contains('code', 'transport') : true),
        ]);
    }

    /** Ofertă (revizie nouă) pentru o cerere. Folosește același motor de calcul ca site-ul; versiunile anterioare rămân neschimbate. */
    public function store(Request $request, PriceCalculator $calc, EstimateService $service)
    {
        $lead = Lead::findOrFail($request->integer('lead_id'));
        $rows = [];
        foreach ((array) $request->input('lines', []) as $i => $row) {
            if (! is_array($row) || (($row['quantity'] ?? '') === '' && ($row['label'] ?? '') === '' && empty($row['product_id']))) {
                continue;
            }
            $unit = Money::parse($row['unit_lei'] ?? null);
            if (($row['unit_lei'] ?? '') !== '' && $unit === null) {
                throw ValidationException::withMessages(["lines.$i.unit_lei" => 'Preț unitar nevalid la linia '.($i + 1).'.']);
            }
            $rows[] = array_filter(['product_id' => $row['product_id'] ?? null, 'type' => empty($row['product_id']) ? PriceCalculator::UNKNOWN : null,
                'label' => $row['label'] ?? null, 'quantity' => $row['quantity'] ?? null, 'room' => $row['room'] ?? null, 'unit_bani' => $unit], fn ($v) => $v !== null && $v !== '');
        }
        $quote = $calc->quote(['lines' => $rows, 'montaj' => $request->boolean('montaj'), 'transport' => $request->boolean('transport')], staff: true);
        $parent = $request->integer('parent_id') ? Estimate::where('lead_id', $lead->id)->find($request->integer('parent_id')) : null;
        $root = $parent && $parent->parent_id ? Estimate::find($parent->parent_id) : $parent;
        $e = $service->create($quote, $lead->locale ?: 'ro', $lead, $request->user()->id, $root);
        if ($root) {
            $e->forceFill(['revision' => Estimate::where('parent_id', $root->id)->where('id', '!=', $e->id)->max('revision') + 1 ?: $root->revision + 1])->save();
        }
        $service->pdf($e);
        $lead->log('oferta', ['numar' => $e->number, 'revizie' => $e->revision], $request->user()->id);
        Audit::log('oferta.creata', $e);

        return redirect()->route('panou.estimates.show', $e)->with('status', 'Oferta '.$e->number.' (revizia '.$e->revision.') a fost creată. Nu a fost trimisă clientului.');
    }

    public function pdf(Estimate $estimate, EstimateService $service)
    {
        Audit::log('estimare.pdf', $estimate);

        return response()->file($service->pdf($estimate), ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$estimate->number.'.pdf"', 'Cache-Control' => 'no-store, private']);
    }

    /** Trimitere explicită către client, la decizia consultantului. Nimic nu pleacă automat. */
    public function send(Request $request, Estimate $estimate, EstimateService $service, OutboxSender $sender)
    {
        $lead = $estimate->lead;
        if (! $lead || ! $lead->email || ! filter_var($lead->email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['email' => 'Cererea nu are o adresă de e-mail validă. Descarcă PDF-ul și trimite-l pe alt canal.']);
        }
        if ($service->isExpired($estimate)) {
            return back()->withErrors(['email' => 'Oferta a expirat. Creează o revizie nouă înainte de trimitere.']);
        }
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Confirmă trimiterea către client.']);
        $row = NotificationOutbox::create(['lead_id' => $lead->id, 'type' => 'client.oferta', 'recipient' => $lead->email,
            'subject' => __('mail.estimate_subject', ['number' => $estimate->number], $estimate->locale), 'payload' => ['estimate_id' => $estimate->id],
            'status' => 'pending', 'next_attempt_at' => now()]);
        $estimate->forceFill(['status' => 'trimisa', 'sent_at' => now()])->save();
        $lead->log('oferta_trimisa', ['numar' => $estimate->number, 'catre' => $lead->email], $request->user()->id);
        Audit::log('oferta.trimisa', $estimate);
        $result = rescue(fn () => $sender->send($row), 'failed', false);

        return back()->with('status', $result === 'sent' ? 'Oferta a fost trimisă la '.$lead->email.'.' : 'Oferta este în coada de trimitere; dacă serverul de e-mail nu răspunde, se reîncearcă automat (vezi Notificări).');
    }
}
