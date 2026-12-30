@php $fmt = fn ($b) => $b === null ? __('config.on_request') : \App\Support\Money::format($b); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('config.pdf_title') }} {{ $e->number }}</title>
<style>
  @page { margin: 22mm 18mm 24mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #173c2a; line-height: 1.45; }
  h1 { font-size: 19pt; margin: 0 0 2mm; color: #0d422c; }
  h2 { font-size: 11pt; margin: 7mm 0 2mm; color: #0d422c; }
  .cap { width: 100%; border-bottom: 1.5pt solid #19764c; padding-bottom: 4mm; margin-bottom: 6mm; }
  .cap td { vertical-align: top; }
  .cap .dr { text-align: right; font-size: 9pt; }
  .meta { width: 100%; background: #eaf6ef; margin-bottom: 6mm; }
  .meta td { padding: 2.5mm 3mm; font-size: 9pt; }
  .meta b { display: block; font-size: 10.5pt; }
  table.linii { width: 100%; border-collapse: collapse; }
  table.linii th { background: #19764c; color: #fff; text-align: right; padding: 2.2mm 2.5mm; font-size: 9pt; }
  table.linii td { text-align: right; padding: 2.2mm 2.5mm; border-bottom: .5pt solid #b7e8c6; vertical-align: top; }
  table.linii th.st, table.linii td.st { text-align: left; }
  table.linii small { color: #456555; }
  .total td { border: 0; font-size: 13pt; font-weight: bold; color: #0d422c; padding-top: 4mm; }
  .nota { border-left: 2pt solid #19764c; background: #eaf6ef; padding: 3mm 4mm; margin-top: 6mm; font-size: 9pt; }
  .expirat { color: #a32020; border: 1.5pt solid #a32020; padding: 2mm 4mm; font-weight: bold; display: inline-block; margin-bottom: 4mm; }
  .subsol { position: fixed; bottom: -14mm; left: 0; right: 0; font-size: 8pt; color: #456555; border-top: .5pt solid #b7e8c6; padding-top: 2mm; }
  ul { margin: 0; padding-left: 5mm; }
</style>
</head>
<body>
<div class="subsol">{{ $contact['legal_name'] ?? 'eDoors' }} · {{ $contact['showroom_address'] }} · {{ $contact['phone_display'] }} · {{ $contact['email'] }} — {{ $e->number }}</div>
<table class="cap"><tr>
  <td>@if ($logo)<img src="{{ $logo }}" height="34" alt="eDoors">@else<strong>eDoors</strong>@endif</td>
  <td class="dr">{{ $contact['showroom_address'] }}<br>{{ $contact['phone_display'] }}<br>{{ $contact['email'] }}</td>
</tr></table>
@if ($expired)<div class="expirat">{{ __('config.pdf_expired') }}</div>@endif
<h1>{{ __('config.pdf_title') }}</h1>
<table class="meta"><tr>
  <td>{{ __('config.pdf_number') }}<b>{{ $e->number }}</b></td>
  <td>{{ __('config.pdf_date') }}<b>{{ $e->created_at->format('d.m.Y') }}</b></td>
  <td>{{ __('config.pdf_valid') }}<b>{{ $e->valid_until?->format('d.m.Y') }}</b></td>
  <td>{{ __('config.pdf_tariff') }}<b>{{ $e->tariff_version }}</b></td>
  @if ($e->revision > 1)<td>{{ __('config.pdf_revision') }}<b>{{ $e->revision }}</b></td>@endif
</tr></table>
@if ($e->lead && ! $e->is_anonymous)<p>{{ __('config.pdf_for') }}: <strong>{{ $e->lead->name }}</strong>@if($e->lead->location), {{ $e->lead->location }}@endif</p>@endif
<table class="linii">
  <thead><tr><th class="st">{{ __('config.col_item') }}</th><th>{{ __('config.col_qty') }}</th><th>{{ __('config.col_unit') }}</th><th>{{ __('config.col_total') }}</th></tr></thead>
  <tbody>
  @foreach ($e->lines as $l)
    <tr><td class="st">{{ $l['label'] }}@if (! empty($l['room'])) — {{ $l['room'] }}@endif
      @if (! empty($l['options']))<br><small>{{ collect($l['options'])->map(fn ($v, $k) => __('config.f_'.$k).': '.($v === 'nu-stiu' ? __('config.unknown') : (in_array($k, ['opening', 'frame']) ? __('config.'.$k.'.'.$v) : ($k === 'glass' ? __('site.'.($v === 'da' ? 'yes' : 'no')) : $v))))->implode(' · ') }}</small>@endif</td>
      <td>{{ $l['qty'] }}</td><td>{{ ! empty($l['free']) ? __('config.free') : $fmt($l['unit_bani']) }}</td><td>{{ ! empty($l['free']) ? __('config.free') : $fmt($l['total_bani']) }}</td></tr>
  @endforeach
  </tbody>
  <tfoot><tr class="total">
    @if ($e->total_bani !== null)<td class="st" colspan="3">{{ __('config.total') }}</td><td>{{ $fmt($e->total_bani) }}</td>
    @else<td class="st" colspan="4">{{ __('config.no_total') }}</td>@endif
  </tr></tfoot>
</table>
@if ($e->assumptions)
  <h2>{{ __('config.pdf_assumptions') }}</h2>
  <ul>@foreach ($e->assumptions as $a)<li>{{ $a }}</li>@endforeach</ul>
@endif
<div class="nota">{{ __('config.orientative') }}@if ($e->is_anonymous) {{ __('config.pdf_anonymous') }}@endif</div>
</body>
</html>
