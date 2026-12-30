@if ($paginator->hasPages())
<nav class="paginare" aria-label="{{ __('site.pagination') }}"><ul>
  <li>@if ($paginator->onFirstPage())<span aria-disabled="true">{{ __('site.prev') }}</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('site.prev') }}</a>@endif</li>
  @foreach ($elements as $element)
    @if (is_string($element))<li><span aria-hidden="true">…</span></li>@endif
    @if (is_array($element))
      @foreach ($element as $page => $url)
        <li>@if ($page == $paginator->currentPage())<span aria-current="page"><span class="sr">{{ __('site.page_n', ['n' => '']) }}</span>{{ $page }}</span>@else<a href="{{ $url }}" aria-label="{{ __('site.page_n', ['n' => $page]) }}">{{ $page }}</a>@endif</li>
      @endforeach
    @endif
  @endforeach
  <li>@if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('site.next') }}</a>@else<span aria-disabled="true">{{ __('site.next') }}</span>@endif</li>
</ul></nav>
@endif
