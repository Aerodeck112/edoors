@extends('panou.layout')
@section('title', 'Media')
@section('content')
<div class="p-cap"><h1>Media</h1></div>
<p>{{ $missingAlt }} imagini nu au text alternativ. <a href="{{ route('panou.media.index', ['alt' => 'lipsa']) }}">Arată-le</a> · <a href="{{ route('panou.media.index') }}">toate</a></p>
@can('media.edit')
<form class="p-card p-rand" method="post" action="{{ route('panou.media.upload') }}" enctype="multipart/form-data">@csrf
  <label class="p-camp"><span>Fișier nou (JPG, PNG, WebP, GIF sau PDF, cel mult 12 MB)</span><input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" required></label>
  <label class="p-camp p-camp--lat"><span>Text alternativ</span><input name="alt" maxlength="250"></label>
  <button class="p-btn" type="submit">Încarcă</button></form>
@endcan
<form class="p-filtre" method="get"><label class="p-camp"><span>Caută după nume</span><input type="search" name="q" value="{{ request('q') }}"></label><button class="p-btn" type="submit">Caută</button></form>
<ul class="p-media">
@foreach ($media as $m)
  <li>@if ($m->kind === 'image')<img src="{{ $m->best(400) }}" alt="" loading="lazy" width="160">@else<span class="p-eticheta">{{ strtoupper(pathinfo($m->path, PATHINFO_EXTENSION)) }}</span>@endif
    <form method="post" action="{{ route('panou.media.update', $m) }}">@csrf @method('put')
      <small>{{ $m->original_name ?: basename($m->path) }} · {{ $m->width }}×{{ $m->height }}</small>
      @foreach (['ro', 'hu', 'en'] as $l)<label class="p-camp"><span>Alt {{ strtoupper($l) }}</span><input name="alt[{{ $l }}]" value="{{ $m->alt[$l] ?? '' }}" lang="{{ $l }}" maxlength="250"></label>@endforeach
      @can('media.edit')<button class="p-leg" type="submit">Salvează</button>@endcan
    </form></li>
@endforeach
</ul>
{{ $media->links('panou.partials.pagination') }}
@endsection
