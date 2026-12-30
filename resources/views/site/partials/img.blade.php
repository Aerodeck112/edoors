@php $m = $ref['media'] ?? null; @endphp
@if ($m && $m->kind !== 'document')
<img src="{{ $m->best($max ?? 1280) }}" @if($m->srcset()) srcset="{{ $m->srcset() }}" sizes="{{ $sizes ?? '(max-width: 760px) 94vw, 720px' }}" @endif alt="{{ $m->altText($ref['alt'] ?? ($alt ?? '')) }}" @if($m->width) width="{{ $m->width }}" height="{{ $m->height }}" @endif loading="lazy" decoding="async">
@endif
