<?php

namespace App\Services;

use App\Models\Estimate;
use App\Models\Lead;
use App\Support\Settings;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class EstimateService
{
    public function __construct(private PriceCalculator $calculator) {}

    /** Persistă o estimare cu liniile, totalul și versiunea de tarif de la momentul cererii (nu se modifică retroactiv). */
    public function create(array $quote, string $locale, ?Lead $lead = null, ?int $userId = null, ?Estimate $parent = null): Estimate
    {
        return DB::transaction(function () use ($quote, $locale, $lead, $userId, $parent) {
            $tariff = $this->calculator->tariff();
            $e = Estimate::create([
                'uuid' => (string) Str::uuid(), 'number' => 'TMP-'.Str::random(12), 'locale' => $locale,
                'tariff_version_id' => $tariff->id, 'tariff_version' => $quote['tariff_version'], 'currency' => $quote['currency'],
                'input' => $quote['input'], 'lines' => $quote['lines'], 'assumptions' => $quote['reasons'],
                'total_bani' => $quote['total_bani'], 'needs_consultant' => $quote['needs_consultant'],
                'is_anonymous' => $lead === null, 'lead_id' => $lead?->id, 'parent_id' => $parent?->id,
                'revision' => $parent ? $parent->revision + 1 : 1, 'status' => $userId ? 'oferta' : 'estimare',
                'valid_until' => now()->addDays(config('edoors.estimates.validity_days'))->toDateString(), 'created_by' => $userId,
            ]);
            $e->number = sprintf('EST-%s-%06d', now()->format('Y'), $e->id);
            $e->save();

            return $e;
        });
    }

    public function isExpired(Estimate $e): bool
    {
        return $e->valid_until !== null && $e->valid_until->endOfDay()->isPast();
    }

    /** Generează (sau regenerează) PDF-ul în stocarea privată; nu conține date personale ale clientului în mod anonim. */
    public function pdf(Estimate $e): string
    {
        $path = 'estimari/'.$e->uuid.'.pdf';
        if ($e->pdf_path && Storage::disk('local')->exists($e->pdf_path)) {
            return Storage::disk('local')->path($e->pdf_path);
        }
        $prev = app()->getLocale();
        app()->setLocale($e->locale);
        try {
            $html = view('pdf.estimate', ['e' => $e, 'contact' => Settings::contact(), 'logo' => $this->logoDataUri(), 'expired' => $this->isExpired($e)])->render();
        } finally {
            app()->setLocale($prev);
        }
        $options = new Options;
        $options->set('isRemoteEnabled', false);      // fără acces la URL-uri (SSRF) din generatorul PDF
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');  // acoperă ăâîșț, ő, ű
        $options->set('chroot', [resource_path('pdf')]);
        $options->set('tempDir', storage_path('framework/cache'));
        $options->set('fontCache', storage_path('framework/cache'));
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        Storage::disk('local')->put($path, $pdf->output());
        $e->forceFill(['pdf_path' => $path])->save();

        return Storage::disk('local')->path($path);
    }

    /** Legătură temporară semnată; URL-ul conține doar identificatorul aleator al estimării. */
    public function temporaryUrl(Estimate $e): string
    {
        return URL::temporarySignedRoute('estimate.pdf', now()->addMinutes(config('edoors.estimates.link_ttl_minutes')), ['estimate' => $e->uuid]);
    }

    private function logoDataUri(): ?string
    {
        $f = public_path('img/logo-edoors.png');

        return is_file($f) ? 'data:image/png;base64,'.base64_encode(file_get_contents($f)) : null;
    }
}
