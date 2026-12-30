<article class="produs" data-produs="{{ $p->id }}">
  <div class="produs__foto">
    @if ($p->mainMedia)
      <img src="{{ $p->mainMedia->best(480) }}" srcset="{{ $p->mainMedia->srcset() }}" sizes="(max-width: 520px) 46vw, 240px" alt="{{ $p->mainMedia->altText($p->fullName()) }}" width="{{ $p->mainMedia->width }}" height="{{ $p->mainMedia->height }}" loading="lazy" decoding="async">
    @endif
  </div>
  <h3 class="produs__nume"><a href="{{ \App\Support\Urls::path($p->path) }}">{{ $p->tr('name') }}</a></h3>
  @if ($p->collection && empty($hideCollection))<p class="produs__meta">{{ $p->collection->tr('name') }}</p>@endif
  <p class="produs__pret">{{ $p->priceLabel() }}</p>
  <div class="produs__actiuni">
    <button type="button" class="rotund" data-favorit="{{ $p->id }}" aria-pressed="false" aria-label="{{ __('site.favorite_add') }}: {{ $p->tr('name') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="inima" d="M12 20s-7-4.400-7-10a4 4 0 0 1 7-2.600A4 4 0 0 1 19 10c0 5.600-7 10-7 10z"/></svg></button>
    <button type="button" class="rotund" data-compara="{{ $p->id }}" aria-pressed="false" aria-label="{{ __('site.compare_add') }}: {{ $p->tr('name') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4v16M16 4v16M4 8h8M12 16h8"/></svg></button>
  </div>
</article>
