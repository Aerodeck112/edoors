@extends('panou.layout')
@section('title', $c->tr('name', 'ro'))
@section('content')
<p><a href="{{ route('panou.collections.index') }}">‹ Colecții</a> · <a href="{{ url(\App\Support\Urls::path($c->path, 'ro')) }}" target="_blank" rel="noopener">Vezi pe site</a></p>
<h1>{{ $c->tr('name', 'ro') }}</h1>
<div class="p-doua">
<form class="p-card" method="post" action="{{ route('panou.collections.update', $c) }}">@csrf @method('put')
  @foreach ($locales as $l)<label class="p-camp"><span>Denumire ({{ strtoupper($l) }})</span><input name="name[{{ $l }}]" value="{{ old("name.$l", $c->name[$l] ?? '') }}" lang="{{ $l }}" @required($l === 'ro')></label>@endforeach
  @foreach ($locales as $l)<label class="p-camp"><span>Text introductiv ({{ strtoupper($l) }})</span><textarea name="intro[{{ $l }}]" rows="4" lang="{{ $l }}">{{ old("intro.$l", $c->intro[$l] ?? '') }}</textarea></label>@endforeach
  <label class="p-camp"><span>Notă de utilizare (afișată pe pagină)</span><input name="usage_note" value="{{ old('usage_note', $c->usage_note) }}"></label>
  <div class="p-rand"><label class="p-camp"><span>Stare</span><select name="status">@foreach (['published' => 'publicat', 'draft' => 'ciornă', 'retired' => 'retras'] as $k => $t)<option value="{{ $k }}" @selected($c->status === $k)>{{ $t }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Ordine</span><input name="sort" inputmode="numeric" value="{{ old('sort', $c->sort) }}" size="5"></label></div>
  @include('panou.partials.translation-status', ['model' => $c])
  @can('catalog.edit')<button class="p-btn" type="submit">Salvează colecția</button>@endcan
</form>
<div>@include('panou.partials.revisions')</div></div>
@endsection
