@extends('panou.layout')
@section('title', 'Servicii și tarife')
@section('content')
<h1>Servicii și tarife</h1>
@if ($active && ! $active->confirmed_by_owner)<p class="p-aviz p-aviz--eroare">Versiunea activă ({{ $active->version }}) nu este confirmată de proprietar. Configuratorul afișează un avertisment până la confirmare.</p>@endif
<table class="p-tabel"><thead><tr><th>Versiune</th><th>Montaj / buc.</th><th>Transport</th><th>Tipuri de uși cu preț</th><th>Stare</th><th>Confirmată</th><th></th></tr></thead><tbody>
@foreach ($tariffs as $t)
  @php $r = $t->rules; @endphp
  <tr><td>{{ $t->version }}<br><small>{{ $t->notes }}</small></td><td>{{ \App\Support\Money::format($r['montaj_bani_per_buc'] ?? 0) }}</td>
    <td>@foreach ($r['transport'] ?? [] as $tr){{ $tr['max_qty'] ? 'până la '.$tr['max_qty'].' buc.: ' : 'peste: ' }}{{ $tr['bani'] ? \App\Support\Money::format($tr['bani']) : 'gratuit' }}@if(!$loop->last)<br>@endif @endforeach</td>
    <td>{{ collect($r['door_types'] ?? [])->filter(fn ($d) => isset($d['price_bani']))->count() }} din {{ count($r['door_types'] ?? []) }}</td><td>{{ $t->status }}</td><td>{{ $t->confirmed_by_owner ? 'da' : 'nu' }}</td>
    <td>@can('tariffs.edit')<form method="post" action="{{ route('panou.tariffs.activate', $t) }}" class="p-inline">@csrf
      <label class="p-bifa"><input type="checkbox" name="confirmed_by_owner" value="1" @checked($t->confirmed_by_owner)> confirmată de proprietar</label>
      <button class="p-leg" type="submit">{{ $t->status === 'active' ? 'Actualizează confirmarea' : 'Activează' }}</button></form>@endcan</td></tr>
@endforeach
</tbody></table>
@can('tariffs.edit')
<form class="p-card" method="post" action="{{ route('panou.tariffs.store') }}">@csrf
  <h2>Versiune nouă</h2><p class="p-nota">Tarifele nu se modifică pe loc: fiecare schimbare este o versiune nouă, iar estimările deja emise își păstrează versiunea.</p>
  <div class="p-rand">
    <label class="p-camp"><span>Nume versiune</span><input name="version" value="{{ old('version', date('Y.m')) }}" required pattern="[A-Za-z0-9._\-]+"></label>
    <label class="p-camp"><span>Montaj (lei/buc.)</span><input name="montaj_lei" inputmode="decimal" value="{{ old('montaj_lei', '300') }}" required></label>
    <label class="p-camp"><span>Transport (lei)</span><input name="transport_lei" inputmode="decimal" value="{{ old('transport_lei', '200') }}" required></label>
    <label class="p-camp"><span>…până la câte uși</span><input name="transport_max_qty" inputmode="numeric" value="{{ old('transport_max_qty', '5') }}" required></label>
    <label class="p-camp"><span>Valabilă de la</span><input type="date" name="valid_from" value="{{ old('valid_from') }}"></label>
  </div>
  <label class="p-camp"><span>Tipuri de uși pentru configurator (câte unul pe rând: Denumire | preț în lei; fără preț = «la cerere»)</span><textarea name="door_types" rows="5">{{ old('door_types', collect($active?->rules['door_types'] ?? [])->map(fn ($d) => ($d['label']['ro'] ?? $d['key']).(isset($d['price_bani']) ? ' | '.number_format($d['price_bani'] / 100, 2, ',', '') : ''))->implode("\n")) }}</textarea></label>
  <label class="p-camp"><span>Observații</span><input name="notes" value="{{ old('notes') }}"></label>
  <button class="p-btn" type="submit">Salvează ca ciornă</button></form>
@endcan
@endsection
