{{-- Redă blocurile importate. Tot conținutul HTML a trecut prin HtmlSanitizer la import/salvare. --}}
@php $pending = []; @endphp
@foreach ($blocks as $b)
  @switch($b['type'])
    @case('heading')
      <h{{ $b['level'] }}>@if(!empty($b['href']))<a href="{{ $b['href'] }}">{{ $b['text'] }}</a>@else{{ $b['text'] }}@endif</h{{ $b['level'] }}>
      @break
    @case('text')
      <div class="proza">{!! $b['html'] !!}</div>
      @if (!empty($b['images']))
        <ul class="galerie">@foreach ($b['images'] as $i)@if(!empty($i['media']))<li><button type="button" data-lightbox="{{ $i['media']->best(1600) }}">@include('site.partials.img', ['ref' => $i, 'max' => 480, 'sizes' => '240px'])</button></li>@endif @endforeach</ul>
      @endif
      @break
    @case('image')
      @if (!empty($b['image']['media']))
        <figure class="bloc-imagine">@if(!empty($b['href']))<a href="{{ $b['href'] }}">@endif @include('site.partials.img', ['ref' => $b['image']]) @if(!empty($b['href']))</a>@endif</figure>
      @endif
      @break
    @case('gallery')
      <ul class="galerie {{ count($b['items']) > 8 ? 'galerie--mica' : '' }} {{ !empty($whole) ? 'galerie--intreg' : '' }}">
        @foreach ($b['items'] as $i)
          @if (!empty($i['media']))<li><button type="button" data-lightbox="{{ $i['media']->best(1600) }}" aria-label="{{ __('site.product_zoom') }} {{ $loop->iteration }}">@include('site.partials.img', ['ref' => $i, 'max' => 480, 'sizes' => '(max-width: 520px) 46vw, 240px'])</button>@if(!empty($i['caption']))<span class="eticheta">{{ $i['caption'] }}</span>@endif</li>@endif
        @endforeach
      </ul>
      @break
    @case('cards')
      <ul class="grila {{ $b['style'] === 'links' ? 'grila--lat' : '' }}">
        @foreach ($b['items'] as $i)
          <li><article class="colectie">
            <div class="colectie__foto">@if(!empty($i['image']['media']))@include('site.partials.img', ['ref' => $i['image'], 'max' => 480, 'sizes' => '280px', 'alt' => $i['title']])@endif</div>
            <div class="colectie__text"><h3>@if(!empty($i['href']))<a href="{{ $i['href'] }}">{{ $i['title'] }}</a>@else{{ $i['title'] }}@endif</h3>@if(!empty($i['subtitle']))<p>{{ $i['subtitle'] }}</p>@endif</div>
          </article></li>
        @endforeach
      </ul>
      @break
    @case('button')
      <p><a class="btn btn--contur" href="{{ $b['href'] }}" @if(preg_match('#^https?://#', $b['href'])) rel="noopener" @endif>{{ $b['label'] }}</a></p>
      @break
    @case('video')
      <p><a class="btn btn--contur video-leg" href="{{ $b['url'] }}" rel="noopener">▶ Video</a></p>
      @break
    @case('counter')
      <div class="contoare"><div><strong>{{ $b['value'] }}</strong>{{ $b['label'] }}</div></div>
      @break
    @case('guide')
      <div class="ghid">@foreach ($b['items'] as $i)<details @if($loop->first) open @endif><summary>{{ $i['title'] }}@if(count($b['items'])>1) ({{ $loop->iteration }}/{{ count($b['items']) }})@endif</summary><div class="proza">{!! $i['html'] !!}</div></details>@endforeach</div>
      @break
    @case('map')
      @include('site.partials.map')
      @break
    @case('lead_form')
      @include('site.partials.lead-form')
      @break
  @endswitch
@endforeach
