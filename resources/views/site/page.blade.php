@extends('site.layout')
@section('content')
@include('site.partials.breadcrumbs')
<div class="wrap cap-pagina"><h1>{{ $page->tr('title') }}</h1></div>
<div class="wrap sectiune--pagina">
  @if ($page->legal_review)<p class="nota">{{ __('site.legal_review') }}</p>@endif
  @include('site.partials.blocks', ['blocks' => array_values(array_filter($blocks, fn ($b) => !($b['type'] === 'heading' && \App\Support\Text::normalize($b['text']) === \App\Support\Text::normalize($page->tr('title')))))])
  @if ($faq->isNotEmpty())
    <div class="ghid">@foreach ($faq as $q)<details><summary>{{ $q->title }}</summary><div class="proza">{!! nl2br(e($q->body)) !!}</div></details>@endforeach</div>
  @endif
</div>
<div class="sectiune"></div>
@endsection
