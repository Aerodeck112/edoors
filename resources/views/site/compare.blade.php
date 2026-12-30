@extends('site.layout')
@section('content')
<div class="wrap cap-pagina"><h1>{{ __('site.compare_title') }}</h1></div>
<div class="wrap sectiune">
@if ($products->isEmpty())
  <p class="nota">{{ __('site.compare_empty') }}</p><p><a class="btn" href="{{ \App\Support\Urls::path('usi') }}">{{ __('site.catalog_all') }}</a></p>
@else
  <div class="derulare"><table class="compara">
    <thead><tr><td></td>@foreach ($products as $p)<th scope="col">@if($p->mainMedia)<img src="{{ $p->mainMedia->best(480) }}" alt="{{ $p->fullName() }}" width="{{ $p->mainMedia->width }}" height="{{ $p->mainMedia->height }}">@endif
      <a href="{{ \App\Support\Urls::path($p->path) }}">{{ $p->tr('name') }}</a><br><button type="button" class="leg" data-compara="{{ $p->id }}" data-compara-reincarca aria-pressed="true">{{ __('site.compare_remove') }}</button></th>@endforeach</tr></thead>
    <tbody>
      <tr><th scope="row">{{ __('site.product_collection') }}</th>@foreach ($products as $p)<td>{{ $p->collection?->tr('name') ?? '—' }}</td>@endforeach</tr>
      <tr><th scope="row">{{ __('site.product_model') }}</th>@foreach ($products as $p)<td>{{ $p->family ?? '—' }}</td>@endforeach</tr>
      <tr><th scope="row">{{ __('site.product_finish') }}</th>@foreach ($products as $p)<td>{{ $p->finish ?? ($p->media->where('pivot.role', 'finish')->pluck('pivot.label')->filter()->implode(', ') ?: '—') }}</td>@endforeach</tr>
      <tr><th scope="row">{{ __('site.f_glass') }}</th>@foreach ($products as $p)<td>{{ $p->has_glass === null ? '—' : ($p->has_glass ? __('site.yes') : __('site.no')) }}</td>@endforeach</tr>
      <tr><th scope="row">{{ __('site.price') }}</th>@foreach ($products as $p)<td>{{ $p->priceLabel() }}</td>@endforeach</tr>
      <tr><th scope="row">{{ __('site.product_description') }}</th>@foreach ($products as $p)<td><div class="proza">{!! $p->tr('description') !!}</div></td>@endforeach</tr>
      <tr><th scope="row"></th>@foreach ($products as $p)<td><a class="btn btn--mic" href="{{ \App\Support\Urls::path('cere-o-oferta') }}?produs={{ $p->id }}">{{ __('site.nav_offer') }}</a></td>@endforeach</tr>
    </tbody>
  </table></div>
@endif
</div>
@endsection
