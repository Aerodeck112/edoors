@extends('panou.layout')
@section('title', $page->tr('title', 'ro'))
@section('content')
<p><a href="{{ route('panou.pages.index') }}">‹ Conținut</a> · <a href="{{ url(\App\Support\Urls::path($page->path, 'ro')) }}" target="_blank" rel="noopener">Vezi pe site</a></p>
<h1>{{ $page->tr('title', 'ro') }}</h1>
<div class="p-doua">
<form class="p-card" method="post" action="{{ route('panou.pages.update', $page) }}">@csrf @method('put')
  @foreach ($locales as $l)<label class="p-camp"><span>Titlu ({{ strtoupper($l) }})</span><input name="title[{{ $l }}]" value="{{ old("title.$l", $page->title[$l] ?? '') }}" lang="{{ $l }}" @required($l === 'ro')></label>@endforeach
  @foreach ($locales as $l)
    @php $blocks = $page->blocks[$l] ?? ($l === 'ro' ? [] : ($page->blocks['ro'] ?? [])); $translated = isset($page->blocks[$l]); @endphp
    <details class="p-grup" @if($l === 'ro') open @endif><summary>Texte ({{ strtoupper($l) }}) @if($l !== 'ro' && ! $translated)— pornește de la textul românesc @endif</summary>
      @forelse ($blocks as $i => $b)
        @if ($b['type'] === 'heading')
          <label class="p-camp"><span>Titlu de secțiune</span><input name="blocks[{{ $l }}][{{ $i }}][text]" value="{{ $b['text'] ?? '' }}" lang="{{ $l }}"></label>
        @elseif ($b['type'] === 'text')
          <label class="p-camp"><span>Text (HTML simplu: p, strong, em, a, ul, li)</span><textarea name="blocks[{{ $l }}][{{ $i }}][html]" rows="5" lang="{{ $l }}">{{ $b['html'] ?? '' }}</textarea></label>
        @else
          <p class="p-nota">Bloc «{{ $b['type'] }}» — păstrat ca în original.</p>
        @endif
      @empty<p class="p-nota">Pagina folosește un șablon dedicat; textele ei fixe se află în fișierele de limbă.</p>@endforelse
    </details>
  @endforeach
  <fieldset class="p-grup"><legend>Titlu și descriere pentru Google (opțional)</legend>
    @foreach ($locales as $l)<div class="p-rand"><label class="p-camp"><span>Titlu SEO ({{ strtoupper($l) }})</span><input name="seo[{{ $l }}][title]" value="{{ $page->seo[$l]['title'] ?? '' }}" maxlength="70"></label>
    <label class="p-camp p-camp--lat"><span>Descriere ({{ strtoupper($l) }})</span><input name="seo[{{ $l }}][description]" value="{{ $page->seo[$l]['description'] ?? '' }}" maxlength="170"></label></div>@endforeach
  </fieldset>
  <div class="p-rand"><label class="p-camp"><span>Stare</span><select name="status">@foreach (['published' => 'publicat', 'draft' => 'ciornă', 'retired' => 'retras'] as $k => $t)<option value="{{ $k }}" @selected($page->status === $k)>{{ $t }}</option>@endforeach</select></label>
  <label class="p-bifa"><input type="hidden" name="legal_review" value="0"><input type="checkbox" name="legal_review" value="1" @checked($page->legal_review)> Necesită verificare juridică</label></div>
  @include('panou.partials.translation-status', ['model' => $page])
  @can('content.edit')<button class="p-btn" type="submit">Salvează pagina</button>@endcan
</form>
<div>@include('panou.partials.revisions')</div></div>
@endsection
