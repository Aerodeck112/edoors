@extends('panou.layout')
@section('title', $p->tr('name', 'ro'))
@section('content')
<p><a href="{{ route('panou.products.index') }}">‹ Catalog</a> · <a href="{{ url(\App\Support\Urls::path($p->path, 'ro')) }}" target="_blank" rel="noopener">Vezi pe site</a></p>
<h1>{{ $p->tr('name', 'ro') }}</h1>
<div class="p-doua">
<form class="p-card" method="post" action="{{ route('panou.products.update', $p) }}">@csrf @method('put')
  @foreach ($locales as $l)
    <label class="p-camp"><span>Denumire ({{ strtoupper($l) }})</span><input name="name[{{ $l }}]" value="{{ old("name.$l", $p->name[$l] ?? '') }}" lang="{{ $l }}" @required($l === 'ro') maxlength="200"></label>
  @endforeach
  @foreach ($locales as $l)
    <label class="p-camp"><span>Descriere ({{ strtoupper($l) }})</span><textarea name="description[{{ $l }}]" rows="4" lang="{{ $l }}">{{ old("description.$l", $p->description[$l] ?? '') }}</textarea></label>
  @endforeach
  <div class="p-rand">
    <label class="p-camp"><span>Colecție (familie)</span><input name="family" value="{{ old('family', $p->family) }}"></label>
    <label class="p-camp"><span>Finisaj</span><input name="finish" value="{{ old('finish', $p->finish) }}"></label>
    <label class="p-camp"><span>Sticlă</span><select name="has_glass"><option value="">necunoscut</option><option value="1" @selected($p->has_glass === true)>da</option><option value="0" @selected($p->has_glass === false)>nu</option></select></label>
  </div>
  <div class="p-rand">
    <label class="p-camp"><span>Preț (lei, cu TVA)</span><input name="price_lei" inputmode="decimal" value="{{ old('price_lei', $p->price_bani ? number_format($p->price_bani / 100, 2, ',', '') : '') }}" aria-describedby="pret-nota"><small id="pret-nota">Gol = «Solicită preț».</small></label>
    <label class="p-camp"><span>Pagină de colecție</span><select name="collection_id"><option value="">—</option>@foreach ($collections as $c)<option value="{{ $c->id }}" @selected($p->collection_id === $c->id)>{{ $c->tr('name', 'ro') }}</option>@endforeach</select></label>
    <label class="p-camp"><span>Stare</span><select name="status">@foreach (['published' => 'publicat', 'draft' => 'ciornă', 'retired' => 'retras'] as $k => $t)<option value="{{ $k }}" @selected($p->status === $k)>{{ $t }}</option>@endforeach</select></label>
    <label class="p-camp"><span>Ordine</span><input name="sort" inputmode="numeric" value="{{ old('sort', $p->sort) }}" size="5"></label>
  </div>
  <label class="p-camp"><span>Specificații (câte una pe rând: Etichetă: valoare)</span><textarea name="specs" rows="4">{{ old('specs', collect($p->specs)->map(fn ($s) => $s['label'].': '.$s['value'])->implode("\n")) }}</textarea></label>
  @include('panou.partials.translation-status', ['model' => $p])
  @can('catalog.edit')<button class="p-btn" type="submit">Salvează produsul</button>@endcan
</form>
<div>
  <section class="p-card"><h2>Imagini</h2><div class="p-galerie">@foreach ($p->media as $m)<img src="{{ $m->best(400) }}" alt="{{ $m->alt['ro'] ?? '' }}" loading="lazy">@endforeach</div>
    <p class="p-nota">Imaginile sunt cele ale site-ului existent. Textul alternativ se editează în secțiunea Media.</p></section>
  <section class="p-card"><h2>Origine</h2><dl class="p-dl"><dt>Adresă</dt><dd>/{{ $p->path }}/</dd><dt>Sursă</dt><dd>{{ $p->origin_system ?: 'creat în panou' }} {{ $p->origin_id }}</dd><dt>Editat local</dt><dd>{{ $p->locally_edited_at?->format('d.m.Y H:i') ?? 'nu — importul îl poate actualiza' }}</dd></dl></section>
  @include('panou.partials.revisions')
</div></div>
@endsection
