@extends('site.layout')
@php $u = fn ($p = '') => \App\Support\Urls::path($p); $slides = __('site.hero_slides'); $imgs = ['usi-showroom', 'usi-colectii', 'usi-detalii']; $order = [1, 0, 2]; @endphp
@push('preload')
<link rel="preload" as="image" href="{{ asset('img/hero/usi-showroom.webp') }}" type="image/webp" fetchpriority="high">
@endpush
@section('content')
<section class="hero pe-verde" aria-label="eDoors — {{ __('site.hero_eyebrow') }}">
  <div class="hero__grila">
    <div class="hero__text">
      <p class="hero__loc">{{ __('site.hero_eyebrow') }}</p>
      <h1><span>{{ __('site.hero_title_1') }}</span><span class="hero__accent">{{ __('site.hero_title_2') }}</span><span>{{ __('site.hero_title_3') }}</span></h1>
      <p class="hero__descriere">{{ __('site.hero_text') }}</p>
      <div class="hero__butoane">
        <a class="btn btn--alb" href="{{ $u('usi') }}">{{ __('site.hero_primary') }}</a>
        <a class="btn btn--contur-alb" href="{{ $u('configurator') }}">{{ __('site.hero_secondary') }}</a>
      </div>
      <p class="hero__subsol"><strong>{{ __('site.hero_foot_strong') }}</strong> {{ __('site.hero_foot') }}</p>
    </div>
    <div class="hero__scena" data-hero tabindex="0" role="group" aria-roledescription="carousel" aria-label="{{ __('site.hero_gallery') }}">
      @foreach ($order as $n => $i)
        <img class="hero__foto {{ $n === 0 ? 'e-activa' : '' }}" src="{{ asset('img/hero/'.$imgs[$n].'.webp') }}" alt="{{ $slides[$i]['alt'] }}" width="1600" height="1064"
             data-titlu="{{ $slides[$i]['title'] }}" data-sub="{{ $slides[$i]['sub'] }}" @if($n===0) fetchpriority="high" decoding="sync" @else loading="lazy" decoding="async" @endif>
      @endforeach
      <div class="hero__umbra"></div>
      <div class="hero__usa" aria-hidden="true"></div>
      <div class="hero__info">
        <div aria-live="polite"><p class="hero__titlu-foto" data-hero-titlu>{{ $slides[$order[0]]['title'] }}</p><p class="hero__sub-foto" data-hero-sub>{{ $slides[$order[0]]['sub'] }}</p></div>
        <div class="hero__nav">
          <button type="button" data-hero-dir="-1" aria-label="{{ __('site.hero_prev') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6 6-6-6 6-6"/></svg></button>
          <button type="button" data-hero-dir="1" aria-label="{{ __('site.hero_next') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
        </div>
      </div>
    </div>
  </div>
  <div class="hero__avantaje">
    @foreach (__('site.benefits') as [$t, $s])<div><strong>{{ $t }}</strong><span>{{ $s }}</span></div>@endforeach
  </div>
</section>

<section class="sectiune">
  <div class="wrap">
    <div class="sectiune__cap"><h2>{{ __('site.by_use_title') }}</h2></div>
    <ul class="destinatii">
      @foreach (__('site.by_use') as $kind => [$t, $s])
        @php $target = $kind === 'usi-interior' ? 'usi' : ($collections->firstWhere('kind', $kind)?->path); @endphp
        @if ($target)<li><a href="{{ $u($target) }}"><strong>{{ $t }}</strong><span>{{ $s }}</span></a></li>@endif
      @endforeach
    </ul>
  </div>
</section>

{{-- Secțiunile paginii existente, în ordinea sursei. --}}
@foreach ($sections as $n => $s)
  @php
    $types = array_column($s['blocks'], 'type');
    $isLinks = in_array('cards', $types) && collect($s['blocks'])->firstWhere('type', 'cards')['style'] === 'links';
  @endphp
  @if ($n === 2)
    <section class="sectiune sectiune--menta">
      <div class="wrap">
        <div class="sectiune__cap"><h2>{{ __('site.models_title') }}</h2><p>{{ __('site.models_text') }}</p></div>
        <ul class="grila">
          @foreach ($families as $family => $items)
            @php $p = $items->first(); @endphp
            <li><article class="produs">
              <div class="produs__foto">@if($p->mainMedia)<img src="{{ $p->mainMedia->best(480) }}" srcset="{{ $p->mainMedia->srcset() }}" sizes="(max-width: 520px) 46vw, 240px" alt="{{ $p->fullName() }}" width="{{ $p->mainMedia->width }}" height="{{ $p->mainMedia->height }}" loading="lazy" decoding="async">@endif</div>
              <h3 class="produs__nume"><a href="{{ $u('usi') }}?model={{ urlencode($family) }}">{{ $family }}</a></h3>
              <p class="produs__meta">{{ trans_choice('site.finishes_count', $items->count(), ['count' => $items->count()]) }}</p>
            </article></li>
          @endforeach
        </ul>
      </div>
    </section>
    <section class="sectiune sectiune--verde pe-verde">
      <div class="wrap">
        <div class="sectiune__cap"><h2>{{ __('site.process_title') }}</h2></div>
        <ol class="traseu">@foreach (__('site.process') as [$t, $d])<li><h3>{{ $t }}</h3><p>{{ $d }}</p></li>@endforeach</ol>
        <p class="traseu__nota">{{ __('site.process_note') }}</p>
      </div>
    </section>
  @endif
  <section class="sectiune {{ in_array('guide', $types) ? 'sectiune--menta' : '' }}">
    <div class="wrap">
      @if ($s['heading'])<div class="sectiune__cap"><h2>{{ in_array('guide', $types) ? __('site.guides_title') : $s['heading']['text'] }}</h2></div>@elseif (in_array('guide', $types))<div class="sectiune__cap"><h2>{{ __('site.guides_title') }}</h2></div>@endif
      @if ($isLinks)
        <ul class="grila grila--lat">
          @foreach ($collections->whereIn('kind', ['usi-interior', 'usi-metalice-apartament']) as $col)
            <li><article class="colectie"><div class="colectie__foto">@if($col->cover)<img src="{{ $col->cover->best(480) }}" alt="" width="{{ $col->cover->width }}" height="{{ $col->cover->height }}" loading="lazy" decoding="async">@endif</div>
              <div class="colectie__text"><h3><a href="{{ $u($col->path) }}">{{ $col->tr('name') }}</a></h3><p>{{ __('site.see_collection') }}</p></div></article></li>
          @endforeach
        </ul>
        @include('site.partials.blocks', ['blocks' => array_values(array_filter($s['blocks'], fn ($b) => $b['type'] !== 'cards'))])
      @else
        @include('site.partials.blocks', ['blocks' => $s['blocks']])
      @endif
    </div>
  </section>
@endforeach

<section class="sectiune" id="oferta">
  <div class="wrap">@include('site.partials.lead-form')</div>
</section>
<section class="sectiune sectiune--menta">
  <div class="wrap contact">
    <div>
      <h2>{{ __('site.find_us') }}</h2>
      @include('site.partials.contact-data')
    </div>
    @include('site.partials.map')
  </div>
</section>
@endsection
