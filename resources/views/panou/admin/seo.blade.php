@extends('panou.layout')
@section('title', 'SEO și URL-uri')
@section('content')
<div class="p-cap"><h1>SEO și URL-uri</h1><div class="p-actiuni"><a class="p-btn p-btn--alt" href="{{ route('panou.seo.export') }}">Export CSV</a><a class="p-btn p-btn--alt" href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener">Sitemap</a></div></div>
<p>Registrul tuturor adreselor: @foreach ($summary as $a => $n)<strong>{{ $n }}</strong> {{ $a }}@if(!$loop->last) · @endif @endforeach</p>
<form class="p-filtre" method="get">
  <label class="p-camp"><span>Adresă</span><input type="search" name="q" value="{{ request('q') }}"></label>
  <label class="p-camp"><span>Acțiune</span><select name="actiune"><option value="">toate</option>@foreach (['pastrat', 'redirect', 'retras', 'nou', 'exceptie'] as $a)<option @selected(request('actiune') === $a)>{{ $a }}</option>@endforeach</select></label>
  <button class="p-btn" type="submit">Filtrează</button></form>
<table class="p-tabel"><thead><tr><th>Adresă</th><th>Tip</th><th>Acțiune</th><th>Index</th><th>Sitemap</th><th>Titlu</th><th>Motiv</th></tr></thead><tbody>
@foreach ($entries as $e)<tr><td>/{{ $e->path }}{{ $e->path ? '/' : '' }}@if($e->redirect_to !== null && $e->action === 'redirect')<br><small>→ /{{ $e->redirect_to }}</small>@endif</td><td>{{ $e->type }}</td><td>{{ $e->action }}</td><td>{{ $e->indexable ? 'da' : 'nu' }}</td><td>{{ $e->in_sitemap ? 'da' : 'nu' }}</td><td>{{ \Illuminate\Support\Str::limit($e->title, 60) }}</td><td>{{ $e->reason }}</td></tr>@endforeach
</tbody></table>
{{ $entries->links('panou.partials.pagination') }}
@can('seo.edit')
<div class="p-doua">
<form class="p-card" method="post" action="{{ route('panou.redirects.store') }}">@csrf
  <h2>Redirecționare nouă</h2>
  <label class="p-camp"><span>De la (adresa veche)</span><input name="from_path" value="{{ old('from_path') }}" placeholder="/pagina-veche/" required></label>
  <label class="p-camp"><span>Către (pagină internă)</span><input name="to_path" value="{{ old('to_path') }}" placeholder="/pagina-noua/" required></label>
  <div class="p-rand"><label class="p-camp"><span>Tip</span><select name="code"><option value="301">301 permanent</option><option value="302">302 temporar</option></select></label>
  <label class="p-camp p-camp--lat"><span>Motiv</span><input name="reason" value="{{ old('reason') }}"></label></div>
  <button class="p-btn" type="submit">Salvează redirecționarea</button></form>
<form class="p-card" method="post" action="{{ route('panou.seo.import') }}" enctype="multipart/form-data">@csrf
  <h2>Import în registru</h2><p class="p-nota">Folosește fișierul exportat, modificat. Se actualizează doar adresele existente.</p>
  <label class="p-camp"><span>Fișier CSV</span><input type="file" name="file" accept=".csv" required></label>
  <button class="p-btn" type="submit">Importă</button></form>
</div>
@endcan
<section class="p-card"><h2>Redirecționări manuale</h2>
<table class="p-tabel"><thead><tr><th>De la</th><th>Către</th><th>Cod</th><th>Accesări</th><th>Motiv</th><th></th></tr></thead><tbody>
@forelse ($redirects as $r)<tr><td>/{{ $r->from_path }}/</td><td>/{{ $r->to_path }}</td><td>{{ $r->code }}</td><td>{{ $r->hits }}</td><td>{{ $r->reason }}</td>
  <td>@can('seo.edit')<form method="post" action="{{ route('panou.redirects.destroy', $r) }}" data-confirma="Ștergi redirecționarea?">@csrf @method('delete')<button class="p-leg" type="submit">Șterge</button></form>@endcan</td></tr>
@empty<tr><td colspan="6">Nicio redirecționare manuală. Cele rezultate din migrare sunt în registru (acțiunea «redirect»).</td></tr>@endforelse
</tbody></table></section>
@endsection
