@extends('panou.layout')
@section('title', 'Actualizări')
@section('content')
<h1>Actualizări</h1>
@if ($notice)<p class="p-aviz {{ $notice[0] === 'eroare' ? 'p-aviz--eroare' : '' }}" role="status">{{ $notice[1] }}</p>@endif
<p>Versiune instalată: <strong>{{ $version }}</strong> · PHP {{ $env['php'] }} · chei de producție configurate: {{ $keys }}@if($testKey) · <strong>cheia de test este acceptată (mediu de test)</strong>@endif</p>
@if (! $env['zip'] || ! $env['sodium'] || ! $env['writable'])<p class="p-aviz p-aviz--eroare">Serverul nu îndeplinește condițiile: {{ ! $env['zip'] ? 'lipsește extensia zip; ' : '' }}{{ ! $env['sodium'] ? 'lipsește verificarea de semnături; ' : '' }}{{ ! $env['writable'] ? 'directoarele aplicației nu pot fi scrise.' : '' }}</p>@endif
@if (! $staged)
<form class="p-card" method="post" action="{{ route('panou.updates.verify') }}" enctype="multipart/form-data">@csrf
  <h2>1. Încarcă pachetul</h2><p class="p-nota">Se acceptă doar pachete ZIP semnate de VITIM. Pachetul este verificat (semnătură, amprente, conținut) înainte de orice modificare.</p>
  <label class="p-camp"><span>Pachet de actualizare (.zip)</span><input type="file" name="package" accept=".zip" required></label>
  <button class="p-btn" type="submit">Verifică pachetul</button></form>
@else
<form class="p-card" method="post" action="{{ route('panou.updates.apply') }}">@csrf
  <h2>2. Confirmă aplicarea</h2>
  <dl class="p-dl"><dt>Versiune</dt><dd>{{ $version }} → <strong>{{ $staged['version'] }}</strong></dd><dt>Fișiere</dt><dd>{{ $staged['files'] }}</dd><dt>SHA-256 pachet</dt><dd><code>{{ $staged['sha256'] }}</code></dd>@if($staged['notes'])<dt>Note</dt><dd class="p-pre">{{ $staged['notes'] }}</dd>@endif</dl>
  <p>Se face automat o copie a fișierelor și a bazei de date. Site-ul intră câteva zeci de secunde în mentenanță. Dacă ceva eșuează, se revine singur la versiunea actuală.</p>
  <label class="p-bifa"><input type="checkbox" name="confirm" value="1" required> Am verificat versiunea și vreau să aplic actualizarea acum</label>
  <button class="p-btn" type="submit">Aplică actualizarea</button></form>
@endif
@if ($canRollback)
<form class="p-card p-pericol" method="post" action="{{ route('panou.updates.rollback') }}">@csrf
  <h2>Revenire la versiunea anterioară</h2><p>Readuce fișierele și baza de date la starea dinaintea ultimei actualizări. Cererile primite după actualizare nu se regăsesc în baza restaurată — exportă-le înainte.</p>
  <label class="p-bifa"><input type="checkbox" name="confirm" value="1" required> Înțeleg și vreau să revin</label>
  <button class="p-btn p-btn--pericol" type="submit">Revino la versiunea anterioară</button></form>
@endif
<section class="p-card"><h2>Istoric</h2>
<table class="p-tabel"><thead><tr><th>Când</th><th>De la</th><th>La</th><th>Rezultat</th><th>Jurnal</th></tr></thead><tbody>
@forelse ($runs as $r)<tr><td>{{ $r->created_at?->format('d.m.Y H:i') }}</td><td>{{ $r->from_version }}</td><td>{{ $r->to_version }}</td><td>{{ $r->status }}</td><td><small>{{ implode(' ', $r->log ?? []) }}</small></td></tr>
@empty<tr><td colspan="5">Nicio actualizare aplicată.</td></tr>@endforelse
</tbody></table></section>
@endsection
