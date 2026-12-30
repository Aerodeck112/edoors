@extends('panou.layout')
@section('title', 'Întrebări fără răspuns')
@section('content')
<p><a href="{{ route('panou.kb.index') }}">‹ Baza de cunoștințe</a></p>
<h1>Întrebări fără răspuns</h1>
<p>Întrebările la care asistentul nu a găsit un răspuns aprobat, grupate și fără date personale. Scrie răspunsul corect pentru a crea o ciornă de întrebare frecventă.</p>
@forelse ($questions as $q)
<form class="p-card" method="post" action="{{ route('panou.kb.questions.update', $q) }}">@csrf
  <h2>{{ $q->question }}</h2><p><small>{{ $q->locale }} · pusă de {{ $q->count }} ori · ultima dată {{ $q->updated_at?->format('d.m.Y') }} · {{ $q->status }}</small></p>
  @if ($q->status === 'nou')@can('kb.edit')
  <label class="p-camp"><span>Răspuns verificat</span><textarea name="answer" rows="3"></textarea></label>
  <button class="p-btn" name="action" value="faq" type="submit">Creează ciornă de FAQ</button> <button class="p-leg" name="action" value="ignora" type="submit" formnovalidate>Ignoră</button>
  @endcan @endif
</form>
@empty<p>Nicio întrebare fără răspuns.</p>@endforelse
{{ $questions->links('panou.partials.pagination') }}
@endsection
