@extends('panou.layout')
@section('title', 'Catalog')
@section('content')
<div class="p-cap"><h1>Catalog</h1><div class="p-actiuni"><a class="p-btn p-btn--alt" href="{{ route('panou.collections.index') }}">Colecții</a></div></div>
<form class="p-filtre" method="get">
  <label class="p-camp"><span>Caută</span><input type="search" name="q" value="{{ request('q') }}"></label>
  <label class="p-camp"><span>Colecție</span><select name="colectie"><option value="">toate</option>@foreach ($collections as $c)<option value="{{ $c->id }}" @selected((string) request('colectie') === (string) $c->id)>{{ $c->tr('name', 'ro') }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Preț</span><select name="pret"><option value="">oricare</option><option value="fara" @selected(request('pret') === 'fara')>fără preț</option></select></label>
  <button class="p-btn" type="submit">Filtrează</button></form>
<table class="p-tabel"><thead><tr><th></th><th>Produs</th><th>Colecție</th><th>Preț</th><th>Stare</th><th>HU</th><th>EN</th><th>Editat local</th></tr></thead><tbody>
@forelse ($products as $p)
  <tr><td>@if($p->mainMedia)<img class="p-mini" src="{{ $p->mainMedia->best(400) }}" alt="" loading="lazy">@endif</td>
    <td><a href="{{ route('panou.products.edit', $p) }}">{{ $p->tr('name', 'ro') }}</a></td><td>{{ $p->collection?->tr('name', 'ro') }}</td>
    <td>{{ $p->price_bani ? \App\Support\Money::format($p->price_bani) : 'Solicită preț' }}</td><td>{{ ['published' => 'publicat', 'draft' => 'ciornă', 'retired' => 'retras'][$p->status] ?? $p->status }}</td>
    <td>{{ str_replace(['lipsa', 'ciorna'], ['lipsă', 'ciornă'], $p->translationState('hu')) }}</td><td>{{ str_replace(['lipsa', 'ciorna'], ['lipsă', 'ciornă'], $p->translationState('en')) }}</td><td>{{ $p->locally_edited_at?->format('d.m.Y') ?? '—' }}</td></tr>
@empty<tr><td colspan="8">Niciun produs.</td></tr>@endforelse
</tbody></table>
{{ $products->links('panou.partials.pagination') }}
@endsection
