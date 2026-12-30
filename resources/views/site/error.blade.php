@extends('site.layout')
@section('content')
<div class="wrap cap-pagina sectiune">
  <h1>{{ $code === 410 ? __('site.gone_title') : __('site.not_found_title') }}</h1>
  <p class="lead">{{ __('site.not_found_text') }}</p>
  <p><a class="btn" href="{{ \App\Support\Urls::path('usi') }}">{{ __('site.catalog_all') }}</a> <a class="btn btn--contur" href="{{ \App\Support\Urls::path('contact') }}">{{ __('site.nav_contact') }}</a></p>
</div>
@endsection
