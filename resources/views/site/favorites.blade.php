@extends('site.layout')
@section('content')
<div class="wrap cap-pagina"><h1>{{ __('site.favorites') }}</h1></div>
<div class="wrap sectiune"><ul class="grila" data-favorite-lista></ul><p class="nota" data-favorite-gol hidden>{{ __('site.favorites_empty') }}</p>
<div class="tava" data-tava hidden><span data-tava-text></span><a class="btn btn--alb btn--mic" href="#" data-tava-leg>{{ __('site.compare') }}</a></div></div>
@endsection
