@extends('panou.layout')
@section('title', 'Ofertă pentru '.$lead->name)
@section('content')
<p><a href="{{ route('panou.leads.show', $lead) }}">‹ {{ $lead->name }}</a></p>
<h1>{{ $from ? 'Revizie nouă la '.$from->number : 'Ofertă nouă' }}</h1>
<p>Calculul folosește același motor ca site-ul, cu tarifele versiunii <strong>{{ $tariff?->version ?? '—' }}</strong>. Poți fixa prețul unitar pe fiecare linie. Versiunile anterioare rămân neschimbate.</p>
<form class="p-card" method="post" action="{{ route('panou.estimates.store') }}" data-linii>@csrf
  <input type="hidden" name="lead_id" value="{{ $lead->id }}">@if($from)<input type="hidden" name="parent_id" value="{{ $from->id }}">@endif
  <table class="p-tabel p-tabel--form"><thead><tr><th>Model din catalog</th><th>sau denumire liberă</th><th>Cantitate</th><th>Preț unitar (lei)</th><th>Încăpere</th></tr></thead>
  <tbody data-linii-corp>
  @foreach (array_pad($lines, max(count($lines), 3), []) as $i => $l)
    <tr><td><label class="sr" for="l{{ $i }}p">Model</label><select id="l{{ $i }}p" name="lines[{{ $i }}][product_id]"><option value="">—</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(($l['product_id'] ?? null) == $p->id)>{{ $p->tr('name', 'ro') }}{{ $p->price_bani ? ' · '.\App\Support\Money::format($p->price_bani) : '' }}</option>@endforeach</select></td>
      <td><label class="sr" for="l{{ $i }}l">Denumire</label><input id="l{{ $i }}l" name="lines[{{ $i }}][label]" value="{{ empty($l['product_id']) ? ($l['label'] ?? '') : '' }}" maxlength="160"></td>
      <td><label class="sr" for="l{{ $i }}q">Cantitate</label><input id="l{{ $i }}q" name="lines[{{ $i }}][quantity]" inputmode="numeric" value="{{ $l['quantity'] ?? '' }}" size="4"></td>
      <td><label class="sr" for="l{{ $i }}u">Preț unitar</label><input id="l{{ $i }}u" name="lines[{{ $i }}][unit_lei]" inputmode="decimal" value="{{ $l['unit_lei'] ?? '' }}" size="8"></td>
      <td><label class="sr" for="l{{ $i }}r">Încăpere</label><input id="l{{ $i }}r" name="lines[{{ $i }}][room]" value="{{ $l['room'] ?? '' }}" maxlength="60"></td></tr>
  @endforeach
  </tbody></table>
  <label class="p-bifa"><input type="hidden" name="montaj" value="0"><input type="checkbox" name="montaj" value="1" @checked($montaj)> Montaj</label>
  <label class="p-bifa"><input type="hidden" name="transport" value="0"><input type="checkbox" name="transport" value="1" @checked($transport)> Transport</label>
  <p><button class="p-btn" type="submit">Creează oferta</button> <small>Oferta nu se trimite automat clientului.</small></p>
</form>
@endsection
