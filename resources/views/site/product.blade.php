@extends('site.layout')
@php $u = fn ($p = '') => \App\Support\Urls::path($p); $m = $product->mainMedia; @endphp
@push('preload')
@if ($m)<link rel="preload" as="image" href="{{ $m->best(960) }}" fetchpriority="high">@endif
@endpush
@section('content')
@include('site.partials.breadcrumbs')
<div class="wrap fisa" data-produs-pagina="{{ $product->id }}">
  <div class="fisa__foto">
    @if ($m)
      {{-- Fotografia completă a ușii, fără decupare; click pentru detalii mărite. --}}
      <button type="button" data-lightbox="{{ $m->url() }}" aria-label="{{ __('site.product_zoom') }}">
        <img src="{{ $m->best(960) }}" srcset="{{ $m->srcset() }}" sizes="(max-width: 820px) 90vw, 520px" alt="{{ $m->altText($product->fullName()) }}" width="{{ $m->width }}" height="{{ $m->height }}" fetchpriority="high">
      </button>
    @endif
  </div>
  <div>
    <h1>{{ $product->tr('name') }}</h1>
    <p class="fisa__pret">{{ $product->priceLabel() }}</p>
    <dl class="fisa__date">
      @if ($product->collection)<dt>{{ __('site.product_collection') }}</dt><dd><a href="{{ $u($product->collection->path) }}">{{ $product->collection->tr('name') }}</a></dd>@endif
      @if ($product->family)<dt>{{ __('site.product_model') }}</dt><dd>{{ $product->family }}</dd>@endif
      @if ($product->finish)<dt>{{ __('site.product_finish') }}</dt><dd>{{ $product->finish }}</dd>@endif
    </dl>
    <div class="fisa__actiuni">
      <a class="btn" href="{{ $u('cere-o-oferta') }}?produs={{ $product->id }}">{{ __('site.product_offer') }}</a>
      @if ($product->type === 'usa-interior')<a class="btn btn--contur" href="{{ $u('configurator') }}?produs={{ $product->id }}">{{ __('site.product_configure') }}</a>@endif
      <button type="button" class="rotund" data-favorit="{{ $product->id }}" aria-pressed="false" aria-label="{{ __('site.favorite_add') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="inima" d="M12 20s-7-4.400-7-10a4 4 0 0 1 7-2.600A4 4 0 0 1 19 10c0 5.600-7 10-7 10z"/></svg></button>
      <button type="button" class="rotund" data-compara="{{ $product->id }}" aria-pressed="false" aria-label="{{ __('site.compare_add') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4v16M16 4v16M4 8h8M12 16h8"/></svg></button>
    </div>

    @if ($finishes->isNotEmpty())
      <h2>{{ __('site.product_finishes') }}</h2>
      <ul class="galerie galerie--mica galerie--intreg">
        @foreach ($finishes as $f)<li><button type="button" data-lightbox="{{ $f->best(1600) }}" aria-label="{{ $f->pivot->label ?? __('site.product_finish').' '.$loop->iteration }}"><img src="{{ $f->best(480) }}" alt="{{ $f->pivot->label ?? '' }}" width="{{ $f->width }}" height="{{ $f->height }}" loading="lazy" decoding="async"></button>@if($f->pivot->label)<span class="eticheta">{{ $f->pivot->label }}</span>@endif</li>@endforeach
      </ul>
    @endif

    @if ($product->tr('description'))
      <h2>{{ __('site.product_description') }}</h2>
      {{-- Textul importat începe uneori cu propriul titlu «Descriere»; nu îl afișăm de două ori. --}}
      <div class="proza">{!! preg_replace('/^\s*(<(p|h[2-4]|strong|div)[^>]*>\s*)*(Descriere|Leírás|Description)\s*(<br\s*\/?>|<\/(p|h[2-4]|strong|div)>\s*)+/iu', '', $product->tr('description')) !!}</div>
    @endif

    @if ($product->specs)
      <h2>{{ __('site.product_specs') }}</h2>
      <div class="proza"><table><tbody>@foreach ($product->specs as $s)<tr><th scope="row">{{ $s['label'] }}</th><td>{{ $s['value'] }}@if(!empty($s['unit'])) {{ $s['unit'] }}@endif</td></tr>@endforeach</tbody></table></div>
    @endif

    @if ($gallery->isNotEmpty())
      <h2>{{ __('site.product_gallery') }}</h2>
      <ul class="galerie galerie--mica">
        @foreach ($gallery as $g)<li><button type="button" data-lightbox="{{ $g->best(1600) }}" aria-label="{{ __('site.product_zoom') }} {{ $loop->iteration }}"><img src="{{ $g->best(480) }}" alt="{{ $g->altText($product->fullName().' — '.$loop->iteration) }}" width="{{ $g->width }}" height="{{ $g->height }}" loading="lazy" decoding="async"></button></li>@endforeach
      </ul>
    @endif
  </div>
</div>

@if ($siblings->isNotEmpty())
<section class="sectiune sectiune--menta"><div class="wrap">
  <div class="sectiune__cap"><h2>{{ __('site.product_variants') }}</h2></div>
  <ul class="grila">@foreach ($siblings as $p)<li>@include('site.partials.card', ['p' => $p, 'hideCollection' => true])</li>@endforeach</ul>
</div></section>
@endif
@if ($accessories->isNotEmpty() || $suggested->isNotEmpty())
<section class="sectiune"><div class="wrap">
  <div class="sectiune__cap"><h2>{{ $accessories->isNotEmpty() ? __('site.product_accessories') : __('site.nav_hardware') }}</h2><a class="leg" href="{{ $u('clante') }}">{{ __('site.see_all') }}</a></div>
  <ul class="grila">@foreach (($accessories->isNotEmpty() ? $accessories : $suggested) as $p)<li>@include('site.partials.card', ['p' => $p, 'hideCollection' => true])</li>@endforeach</ul>
</div></section>
@endif
<div class="tava" data-tava hidden><span data-tava-text></span><a class="btn btn--alb btn--mic" href="#" data-tava-leg>{{ __('site.compare') }}</a></div>
@endsection
