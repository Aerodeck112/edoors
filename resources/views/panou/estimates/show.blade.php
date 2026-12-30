@extends('panou.layout')
@section('title', $e->number)
@section('content')
<p><a href="{{ route('panou.estimates.index') }}">‹ Toate estimările</a></p>
<div class="p-cap"><h1>{{ $e->number }} <small>revizia {{ $e->revision }}</small></h1>
  <div class="p-actiuni"><a class="p-btn p-btn--alt" href="{{ route('panou.estimates.pdf', $e) }}" target="_blank" rel="noopener">Deschide PDF</a>
  @if ($e->lead)@can('estimates.create')<a class="p-btn p-btn--alt" href="{{ route('panou.estimates.create', ['cerere' => $e->lead_id, 'din' => $e->id]) }}">Revizie nouă</a>@endcan @endif</div></div>
@if ($expired)<p class="p-aviz p-aviz--eroare">Valabilitatea a expirat la {{ $e->valid_until?->format('d.m.Y') }}. Prețurile trebuie reconfirmate printr-o revizie nouă.</p>@endif
<div class="p-doua">
<section class="p-card"><h2>Conținut</h2>
  <table class="p-tabel"><thead><tr><th>Element</th><th class="p-nr">Cant.</th><th class="p-nr">Preț unitar</th><th class="p-nr">Total</th></tr></thead><tbody>
  @foreach ($e->lines as $l)<tr><td>{{ $l['label'] }}@if(!empty($l['room'])) <small>({{ $l['room'] }})</small>@endif</td><td class="p-nr">{{ $l['qty'] }}</td>
    <td class="p-nr">{{ isset($l['unit_bani']) ? \App\Support\Money::format($l['unit_bani']) : 'la cerere' }}</td><td class="p-nr">{{ isset($l['total_bani']) ? \App\Support\Money::format($l['total_bani']) : 'la cerere' }}</td></tr>@endforeach
  </tbody><tfoot><tr><th colspan="3">Total</th><th class="p-nr">{{ $e->total_bani !== null ? \App\Support\Money::format($e->total_bani) : 'se stabilește de consultant' }}</th></tr></tfoot></table>
  @if ($e->assumptions)<h3>Ipoteze și motive</h3><ul>@foreach ($e->assumptions as $a)<li>{{ $a }}</li>@endforeach</ul>@endif
</section>
<div>
<section class="p-card"><h2>Detalii</h2><dl class="p-dl">
  <dt>Client</dt><dd>@if($e->lead)<a href="{{ route('panou.leads.show', $e->lead) }}">{{ $e->lead->name }}</a>@else estimare anonimă (nu este client) @endif</dd>
  <dt>Emisă</dt><dd>{{ $e->created_at?->format('d.m.Y H:i') }}</dd><dt>Valabilă până la</dt><dd>{{ $e->valid_until?->format('d.m.Y') }}</dd>
  <dt>Tarife</dt><dd>versiunea {{ $e->tariff?->version ?? '—' }}</dd><dt>Limbă</dt><dd>{{ $e->locale }}</dd><dt>Stare</dt><dd>{{ $e->status }}@if($e->sent_at) · trimisă {{ $e->sent_at->format('d.m.Y H:i') }}@endif</dd></dl></section>
@if ($e->lead && ! $e->is_anonymous)
@can('estimates.send')
<form class="p-card" method="post" action="{{ route('panou.estimates.send', $e) }}">@csrf
  <h2>Trimitere către client</h2><p>Oferta pleacă doar la decizia ta, către <strong>{{ $e->lead->email ?: 'nicio adresă de e-mail' }}</strong>, cu PDF-ul atașat.</p>
  <label class="p-bifa"><input type="checkbox" name="confirm" value="1" required> Am verificat oferta și vreau să o trimit clientului</label>
  <button class="p-btn" type="submit" @disabled(! $e->lead->email || $expired)>Trimite oferta</button></form>
@endcan
@endif
<section class="p-card"><h2>Revizii</h2><ul class="p-lista">@foreach ($chain as $c)<li>@if($c->id === $e->id)<strong>rev. {{ $c->revision }}</strong>@else<a href="{{ route('panou.estimates.show', $c) }}">rev. {{ $c->revision }}</a>@endif · {{ $c->created_at?->format('d.m.Y H:i') }} · {{ $c->total_bani !== null ? \App\Support\Money::format($c->total_bani) : 'fără total' }} · {{ $c->status }}</li>@endforeach</ul></section>
</div></div>
@endsection
