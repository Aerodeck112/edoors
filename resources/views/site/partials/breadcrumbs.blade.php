<nav class="firimituri wrap" aria-label="{{ __('site.breadcrumb') }}"><ol>
@foreach ($trail as [$name, $path])
  <li>@if (! $loop->last)<a href="{{ \App\Support\Urls::path($path) }}">{{ $name }}</a>@else<span aria-current="page">{{ $name }}</span>@endif</li>
@endforeach
</ol></nav>
