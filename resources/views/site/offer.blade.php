@extends('site.layout')
@section('content')
<div class="wrap cap-pagina"><h1>{{ __('site.offer_title') }}</h1></div>
<div class="wrap">@include('site.partials.lead-form', ['selected' => $selected])</div>
<section class="sectiune"><div class="wrap contact"><div>@include('site.partials.callback')</div><div><h2>{{ __('site.find_us') }}</h2>@include('site.partials.contact-data')</div></div></section>
@endsection
