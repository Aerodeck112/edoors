@extends('panou.layout')
@section('title', $doc->exists ? $doc->title : 'Document nou')
@section('content')
<p><a href="{{ route('panou.kb.index') }}">‹ Baza de cunoștințe</a></p>
<h1>{{ $doc->exists ? $doc->title : 'Document nou' }}</h1>
@if ($doc->exists && in_array($doc->origin, ['pagina', 'colectie', 'produs']))<p class="p-aviz">Document generat din conținutul site-ului. Modifică textul în Conținut sau Catalog; la următoarea sincronizare se actualizează aici.</p>@endif
<div class="p-doua">
<form class="p-card" method="post" action="{{ route('panou.kb.save', $doc->exists ? $doc : null) }}">@csrf
  <label class="p-camp"><span>Titlu sau întrebare</span><input name="title" value="{{ old('title', $doc->title) }}" required maxlength="250"></label>
  <label class="p-camp"><span>Text (fără date personale, fără prețuri care se schimbă des)</span><textarea name="body" rows="12" required>{{ old('body', $doc->body) }}</textarea></label>
  <div class="p-rand">
    <label class="p-camp"><span>Limbă</span><select name="locale">@foreach (['ro', 'hu', 'en'] as $l)<option @selected(old('locale', $doc->locale) === $l)>{{ $l }}</option>@endforeach</select></label>
    <label class="p-camp"><span>Fel</span><select name="origin" @disabled($doc->exists)>@foreach (['manual' => 'informație', 'faq' => 'întrebare frecventă', 'document' => 'document'] as $k => $t)<option value="{{ $k }}" @selected($doc->origin === $k)>{{ $t }}</option>@endforeach</select></label>
    <label class="p-camp"><span>Vizibilitate</span><select name="visibility"><option value="public" @selected($doc->visibility === 'public')>public</option><option value="intern" @selected($doc->visibility === 'intern')>intern (asistentul nu îl folosește)</option></select></label>
    <label class="p-camp"><span>Prioritate (1–100)</span><input name="priority" inputmode="numeric" value="{{ old('priority', $doc->priority) }}" required size="4"></label>
  </div>
  <div class="p-rand"><label class="p-camp"><span>Valabil de la</span><input type="date" name="valid_from" value="{{ old('valid_from', $doc->valid_from?->format('Y-m-d')) }}"></label>
  <label class="p-camp"><span>Valabil până la</span><input type="date" name="valid_until" value="{{ old('valid_until', $doc->valid_until?->format('Y-m-d')) }}"></label>
  <label class="p-camp p-camp--lat"><span>Pagină-sursă pe site (opțional)</span><input name="url" value="{{ old('url', $doc->url) }}" placeholder="/despre-noi/"></label></div>
  <label class="p-bifa"><input type="hidden" name="show_in_faq" value="0"><input type="checkbox" name="show_in_faq" value="1" @checked($doc->show_in_faq)> Afișează și în lista de întrebări frecvente a asistentului</label>
  @can('kb.edit')<button class="p-btn" type="submit">Salvează</button>@endcan
</form>
<div>
@if ($doc->exists)
<section class="p-card"><h2>Aprobare</h2><p>Stare: <strong>{{ $doc->status }}</strong> · versiunea {{ $doc->version }}@if($doc->approved_at) · aprobat {{ $doc->approved_at->format('d.m.Y H:i') }}@endif</p>
  @can('kb.approve')<form method="post" action="{{ route('panou.kb.status', $doc) }}" class="p-rand">@csrf
    @if ($doc->status !== 'aprobat')<button class="p-btn" name="status" value="aprobat" type="submit">Aprobă</button>@endif
    @if ($doc->status !== 'retras')<button class="p-btn p-btn--pericol" name="status" value="retras" type="submit">Retrage imediat</button>@endif</form>
  @else<p class="p-nota">Aprobarea o face un administrator.</p>@endcan</section>
@endif
</div></div>
@endsection
