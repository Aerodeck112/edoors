@extends('site.layout')
@php $u = fn ($p = '') => \App\Support\Urls::path($p); @endphp
@section('content')
<div class="wrap cap-pagina"><h1>{{ __('site.catalog_title') }}</h1></div>
@if (! $active)
<div class="wrap">
  <ul class="grila grila--lat">
    @foreach ($allCollections->whereIn('kind', ['usi-interior', 'usi-metalice-apartament']) as $col)
      <li><article class="colectie"><div class="colectie__foto">@if($col->cover)<img src="{{ $col->cover->best(480) }}" alt="" width="{{ $col->cover->width }}" height="{{ $col->cover->height }}" loading="lazy" decoding="async">@endif</div>
        <div class="colectie__text"><h3><a href="{{ $u($col->path) }}">{{ $col->tr('name') }}</a></h3><p>{{ __('site.see_collection') }}</p></div></article></li>
    @endforeach
  </ul>
</div>
@endif
<div class="wrap sectiune catalog" id="catalog">
  <form class="filtre" method="get" action="{{ $u($path) }}#catalog" role="search" aria-label="{{ __('site.filters') }}">
    <div class="camp camp--lat"><label for="f-q">{{ __('site.search') }}</label><input type="search" id="f-q" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('site.search_placeholder') }}" maxlength="80"></div>
    <div class="camp"><label for="f-col">{{ __('site.f_collection') }}</label><select id="f-col" name="colectie"><option value="">{{ __('site.f_any') }}</option>@foreach ($collections as $col)<option value="{{ $col->path }}" @selected($filters['colectie'] === $col->path)>{{ $col->tr('name') }}</option>@endforeach</select></div>
    <div class="camp"><label for="f-tip">{{ __('site.f_type') }}</label><select id="f-tip" name="tip"><option value="">{{ __('site.f_any') }}</option>@foreach ($types as $t)<option value="{{ $t }}" @selected($filters['tip'] === $t)>{{ __('site.types.'.$t) }}</option>@endforeach</select></div>
    @if ($families->isNotEmpty())<div class="camp"><label for="f-model">{{ __('site.f_family') }}</label><select id="f-model" name="model"><option value="">{{ __('site.f_any') }}</option>@foreach ($families as $v)<option @selected($filters['model'] === $v)>{{ $v }}</option>@endforeach</select></div>@endif
    @if ($finishes->isNotEmpty())<div class="camp"><label for="f-fin">{{ __('site.f_finish') }}</label><select id="f-fin" name="finisaj"><option value="">{{ __('site.f_any') }}</option>@foreach ($finishes as $v)<option @selected($filters['finisaj'] === $v)>{{ $v }}</option>@endforeach</select></div>@endif
    <div class="camp"><label for="f-sticla">{{ __('site.f_glass') }}</label><select id="f-sticla" name="sticla"><option value="">{{ __('site.f_any') }}</option><option value="da" @selected($filters['sticla'] === 'da')>{{ __('site.yes') }}</option><option value="nu" @selected($filters['sticla'] === 'nu')>{{ __('site.no') }}</option></select></div>
    <div class="camp camp--lat"><button class="btn" type="submit">{{ __('site.filter') }}</button> @if ($active)<a class="leg" href="{{ $u($path) }}#catalog">{{ __('site.reset_filters') }}</a>@endif</div>
  </form>
  <div>
    <div class="catalog__bara"><p role="status">{{ trans_choice('site.results', $products->total(), ['count' => $products->total()]) }}</p></div>
    @if ($products->total())
      <ul class="grila">@foreach ($products as $p)<li>@include('site.partials.card', ['p' => $p])</li>@endforeach</ul>
      {{ $products->fragment('catalog')->links('site.partials.pagination') }}
    @else
      <p class="nota">{{ __('site.no_results') }}</p>
    @endif
  </div>
</div>
<div class="tava" data-tava hidden><span data-tava-text></span><a class="btn btn--alb btn--mic" href="#" data-tava-leg>{{ __('site.compare') }}</a></div>
@endsection
