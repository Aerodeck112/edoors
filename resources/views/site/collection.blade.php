@extends('site.layout')
@section('content')
@include('site.partials.breadcrumbs')
<div class="wrap cap-pagina">
  <h1>{{ $collection->tr('name') }}</h1>
  @if ($collection->tr('intro'))<div class="proza lead">{!! $collection->tr('intro') !!}</div>@endif
  @if ($collection->usage_note)<p class="nota">{{ $collection->usage_note }}</p>@endif
</div>
<div class="wrap">
  @if ($products->total())
    <ul class="grila">@foreach ($products as $p)<li>@include('site.partials.card', ['p' => $p, 'hideCollection' => true])</li>@endforeach</ul>
    {{ $products->links('site.partials.pagination') }}
  @endif
  @if ($blocks)
    <div class="{{ $products->total() ? 'sectiune' : '' }}">@include('site.partials.blocks', ['blocks' => $blocks, 'whole' => true])</div>
  @endif
  <p class="sectiune"><a class="btn" href="{{ \App\Support\Urls::path('cere-o-oferta') }}">{{ __('site.nav_offer') }}</a></p>
</div>
<div class="tava" data-tava hidden><span data-tava-text></span><a class="btn btn--alb btn--mic" href="#" data-tava-leg>{{ __('site.compare') }}</a></div>
@endsection
