@extends('site.layout')
@section('content')
<div class="wrap cap-pagina"><h1>{{ $page->tr('title') }}</h1></div>
<div class="wrap contact">
  <div>@include('site.partials.contact-data')
    <div class="sectiune">@include('site.partials.callback')</div>
  </div>
  @include('site.partials.map')
</div>
<section class="sectiune"><div class="wrap">@include('site.partials.lead-form')</div></section>
@endsection
