@php
    $c = \App\Support\Settings::contact();
    $locale = app()->getLocale();
    $nav = \Illuminate\Support\Facades\Cache::remember('nav.'.$locale, 300, fn () => [
        'doors' => \App\Models\Collection::where('status', 'published')->whereIn('kind', ['usi-interior', 'usi-metalice-apartament'])->orderBy('sort')->orderBy('id')->get(['path', 'name'])->map(fn ($x) => [$x->tr('name'), $x->path])->all(),
        'more' => \App\Models\Collection::where('status', 'published')->whereIn('kind', ['pardoseli', 'panouri', 'riflaje'])->orderBy('sort')->orderBy('id')->get(['path', 'name'])->map(fn ($x) => [$x->tr('name'), $x->path])->all(),
        'legal' => \App\Models\Page::where('status', 'published')->where('template', 'legal')->orderBy('id')->get(['path', 'title'])->map(fn ($x) => [$x->tr('title'), $x->path])->all(),
    ]);
    $current = request()->attributes->get('content_path', '');
    $u = fn (string $p = '') => \App\Support\Urls::path($p);
    $mapUrl = 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($c['showroom_address']);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seo['title'] }}</title>
@if ($seo['description'])<meta name="description" content="{{ $seo['description'] }}">@endif
<meta name="robots" content="{{ app()->environment('production') ? $seo['robots'] : 'noindex, nofollow' }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@foreach ($seo['alternates'] as $lang => $href)
<link rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}">
@endforeach
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('edoors.brand.name') }}">
<meta property="og:title" content="{{ $seo['title'] }}">
@if ($seo['description'])<meta property="og:description" content="{{ $seo['description'] }}">@endif
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:locale" content="{{ ['ro' => 'ro_RO', 'hu' => 'hu_HU', 'en' => 'en_GB'][$locale] }}">
@if ($seo['image'])<meta property="og:image" content="{{ $seo['image'] }}">@endif
<meta name="theme-color" content="#19764c">
<link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
@stack('preload')
@vite(['resources/css/site.css', 'resources/js/site.js'])
@foreach ($seo['jsonld'] as $ld)
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
<script type="application/json" id="edoors-config">{!! json_encode([
    'locale' => $locale,
    'routes' => ['lead' => route($locale.'.lead.store'), 'callback' => route($locale.'.lead.callback'), 'quote' => route($locale.'.config.quote'),
        'estimate' => route($locale.'.config.estimate'), 'send' => url(\App\Support\Urls::path('configurator/estimare/__ID__/trimite', $locale, false)),
        'assistant' => route($locale.'.assistant.message'), 'transfer' => route($locale.'.assistant.transfer'), 'feedback' => route($locale.'.assistant.feedback'),
        'compare' => $u('compara'), 'cards' => route($locale.'.cards')],
    'csrf' => csrf_token(),
    'ga4' => app()->environment('production') ? config('edoors.analytics.ga4_id') : null,
    'assistant' => ['enabled' => (bool) (config('edoors.assistant.enabled') && \App\Support\Settings::get('assistant_enabled', true)), 'name' => \App\Support\Settings::get('assistant_name', config('edoors.brand.assistant_name'))],
    't' => ['required' => __('form.err_required'), 'generic' => __('form.err_generic', ['phone' => $c['phone_display']]), 'rate' => __('form.err_rate'), 'sending' => __('form.sending'),
        'step' => __('form.step'), 'compareMax' => __('site.compare_max'), 'compareGo' => __('site.compare_go'), 'compareAdd' => __('site.compare_add'), 'compareRemove' => __('site.compare_remove'),
        'favAdd' => __('site.favorite_add'), 'favRemove' => __('site.favorite_remove'), 'favEmpty' => __('site.favorites_empty'), 'close' => __('site.close'),
        'prev' => __('site.hero_prev'), 'next' => __('site.hero_next'), 'onRequest' => __('config.on_request'), 'free' => __('config.free'), 'removeRoom' => __('config.remove_room'),
        'assistant' => trans('assistant.ui')],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
</head>
<body>
<a class="skip" href="#continut">{{ __('site.skip') }}</a>
@isset($campaign)
  @if ($campaign)
    <div class="campanie">{{ $campaign->content[$locale]['banner'] ?? $campaign->content['ro']['banner'] ?? $campaign->name }}
      @if (! empty($campaign->content['url'])) · <a href="{{ $campaign->content['url'] }}">{{ __('site.campaign_open') }}</a>@endif</div>
  @endif
@endisset
<header class="antet">
  <div class="wrap antet__rand">
    <a class="antet__logo" href="{{ $u() }}" aria-label="{{ config('edoors.brand.name') }} — {{ __('site.home') }}"><img src="{{ asset('img/logo-edoors.png') }}" alt="eDoors" width="184" height="46"></a>
    <button class="btn btn--contur btn--mic antet__meniu" type="button" aria-expanded="false" aria-controls="nav-principal">{{ __('site.menu') }}</button>
    <nav class="antet__nav" id="nav-principal" aria-label="{{ __('site.menu') }}">
      <ul>
        <li><details><summary>{{ __('site.nav_doors') }}</summary>
          <ul>
            <li><a href="{{ $u('usi') }}" @if($current==='usi') aria-current="page" @endif>{{ __('site.nav_all_doors') }}</a></li>
            @foreach ($nav['doors'] as [$name, $path])<li><a href="{{ $u($path) }}" @if($current===$path) aria-current="page" @endif>{{ $name }}</a></li>@endforeach
          </ul></details></li>
        <li><a href="{{ $u('clante') }}" @if($current==='clante') aria-current="page" @endif>{{ __('site.nav_hardware') }}</a></li>
        @if ($nav['more'])
        <li><details><summary>{{ __('site.nav_more') }}</summary><ul>
          @foreach ($nav['more'] as [$name, $path])<li><a href="{{ $u($path) }}" @if($current===$path) aria-current="page" @endif>{{ $name }}</a></li>@endforeach
        </ul></details></li>
        @endif
        <li><a href="{{ $u('despre-noi') }}" @if($current==='despre-noi') aria-current="page" @endif>{{ __('site.nav_about') }}</a></li>
        <li><a href="{{ $u('configurator') }}" @if($current==='configurator') aria-current="page" @endif>{{ __('site.nav_configurator') }}</a></li>
        <li><a href="{{ $u('contact') }}" @if($current==='contact') aria-current="page" @endif>{{ __('site.nav_contact') }}</a></li>
      </ul>
    </nav>
    <div class="antet__actiuni">
      <a class="antet__tel" href="tel:{{ $c['phone_e164'] }}" data-ev="telefon">{{ $c['phone_display'] }}</a>
      <nav class="limbi" aria-label="{{ __('site.language') }}">
        @foreach (config('edoors.locales') as $code => $label)
          <a href="{{ \App\Support\Urls::switchLocale($code) }}" lang="{{ $code }}" hreflang="{{ $code }}" title="{{ $label }}" @if($code===$locale) aria-current="true" @endif>{{ strtoupper($code) }}</a>
        @endforeach
      </nav>
      <a class="btn btn--mic" href="{{ $u('cere-o-oferta') }}">{{ __('site.nav_offer') }}</a>
    </div>
  </div>
</header>
<main id="continut">
@if (! empty($seo['untranslated']))
  <div class="wrap"><p class="nota" lang="{{ $locale }}">{{ __('site.untranslated_notice') }}</p></div>
@endif
@yield('content')
</main>
<footer class="subsol pe-verde">
  <div class="wrap">
    <div class="subsol__grila">
      <div>
        <span class="subsol__logo"><img src="{{ asset('img/logo-edoors.png') }}" alt="eDoors" width="176" height="44" loading="lazy"></span>
        <p>{{ __('site.showroom') }}: {{ $c['showroom_address'] }}</p>
        <p><a href="tel:{{ $c['phone_e164'] }}" data-ev="telefon">{{ $c['phone_display'] }}</a><br><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></p>
        @if (! empty($c['facebook']))<p><a href="{{ $c['facebook'] }}" rel="noopener">Facebook</a></p>@endif
      </div>
      <div><h2>{{ __('site.footer_quick') }}</h2><ul>
        <li><a href="{{ $u('cere-o-oferta') }}">{{ __('site.nav_offer') }}</a></li>
        <li><a href="{{ $u('configurator') }}">{{ __('site.nav_configurator') }}</a></li>
        <li><a href="{{ $u('contact') }}">{{ __('site.nav_contact') }}</a></li>
        <li><a href="{{ $u('galerie-lucrari') }}">Galerie lucrări</a></li>
        <li><a href="{{ $u('favorite') }}" rel="nofollow">{{ __('site.favorites') }}</a></li>
      </ul></div>
      <div><h2>{{ __('site.footer_legal') }}</h2><ul>
        @foreach ($nav['legal'] as [$name, $path])<li><a href="{{ $u($path) }}">{{ $name }}</a></li>@endforeach
        <li><button type="button" class="leg" data-cookie-setari>{{ __('site.cookie_settings') }}</button></li>
      </ul></div>
      <div><h2>ANPC</h2><ul>
        <li><a href="https://reclamatiisal.anpc.ro/" rel="noopener">{{ __('site.anpc_sal') }}</a></li>
        <li><a href="https://consumer-redress.ec.europa.eu/site-relocation_en?event=main.home2.show&amp;lng=RO" rel="noopener">{{ __('site.anpc_sol') }}</a></li>
      </ul></div>
    </div>
    <div class="subsol__jos"><span>© {{ date('Y') }} {{ $c['legal_name'] ?? 'eDoors' }}. {{ __('site.footer_rights') }}</span><span>Powered by <a href="https://www.vitim.ro" rel="noopener">VITIM</a></span></div>
  </div>
</footer>
<nav class="bara-mobil" aria-label="{{ __('site.nav_contact') }}">
  <a href="tel:{{ $c['phone_e164'] }}" data-ev="telefon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>{{ __('site.call') }}</a>
  <a href="{{ $mapUrl }}" rel="noopener" data-ev="traseu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/></svg>{{ __('site.route') }}</a>
  <a href="{{ $u('cere-o-oferta') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h8l4 4v14H7z"/><path d="M10 12h6M10 16h6"/></svg>{{ __('site.offer') }}</a>
</nav>
<div class="cookie" role="region" aria-label="{{ __('site.cookie_settings') }}" hidden>
  <p>{{ __('site.cookie_text') }}</p>
  <div class="cookie__butoane"><button type="button" class="btn btn--mic" data-cookie="1">{{ __('site.cookie_accept') }}</button><button type="button" class="btn btn--contur btn--mic" data-cookie="0">{{ __('site.cookie_reject') }}</button></div>
</div>
<dialog class="lightbox" aria-label="{{ __('site.product_zoom') }}"><div class="lightbox__in"><img alt=""></div>
  <button type="button" class="rotund lightbox__x" aria-label="{{ __('site.close') }}">✕</button>
  <button type="button" class="rotund lightbox__nav lightbox__nav--st" aria-label="{{ __('site.hero_prev') }}">‹</button>
  <button type="button" class="rotund lightbox__nav lightbox__nav--dr" aria-label="{{ __('site.hero_next') }}">›</button>
</dialog>
</body>
</html>
