@extends('panou.layout')
@section('title', 'Asistent')
@section('content')
<div class="p-cap"><h1>Asistent — baza de cunoștințe</h1><div class="p-actiuni">
  <a class="p-btn p-btn--alt" href="{{ route('panou.kb.questions') }}">Întrebări fără răspuns ({{ $stats['unanswered'] }})</a>
  @can('kb.edit')<a class="p-btn" href="{{ route('panou.kb.edit') }}">Document nou</a>
  <form method="post" action="{{ route('panou.kb.sync') }}">@csrf<button class="p-btn p-btn--alt" type="submit">Sincronizează cu site-ul</button></form>@endcan</div></div>
<p>Asistentul răspunde numai din documentele aprobate și valabile de mai jos. Mod de formulare: <strong>{{ $stats['provider'] === 'anthropic' ? 'model AI (extern)' : 'răspunsuri din baza de cunoștințe, fără serviciu extern' }}</strong>. Evaluări: {{ $stats['feedback_plus'] }} utile, {{ $stats['feedback_minus'] }} neutile.</p>
<form class="p-filtre" method="get">
  <label class="p-camp"><span>Origine</span><select name="origine"><option value="">toate</option>@foreach (['pagina', 'colectie', 'produs', 'faq', 'manual', 'document'] as $o)<option @selected(request('origine') === $o)>{{ $o }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Limbă</span><select name="limba"><option value="">toate</option>@foreach (['ro', 'hu', 'en'] as $l)<option @selected(request('limba') === $l)>{{ $l }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Stare</span><select name="stare"><option value="">toate</option>@foreach (['aprobat', 'draft', 'retras'] as $s)<option @selected(request('stare') === $s)>{{ $s }}</option>@endforeach</select></label>
  <button class="p-btn" type="submit">Filtrează</button></form>
<table class="p-tabel"><thead><tr><th>Document</th><th>Origine</th><th>Limbă</th><th>Versiune</th><th>Prioritate</th><th>Valabil</th><th>Stare</th><th>Fragmente</th></tr></thead><tbody>
@forelse ($docs as $d)<tr><td><a href="{{ route('panou.kb.edit', $d) }}">{{ $d->title }}</a></td><td>{{ $d->origin }}</td><td>{{ $d->locale }}</td><td>{{ $d->version }}</td><td>{{ $d->priority }}</td>
  <td>{{ $d->valid_from?->format('d.m.Y') ?? '…' }} – {{ $d->valid_until?->format('d.m.Y') ?? '…' }}</td><td>{{ $d->status }}</td><td>{{ $d->chunks_count }}</td></tr>
@empty<tr><td colspan="8">Baza este goală. Apasă «Sincronizează cu site-ul» pentru a o construi din paginile publicate.</td></tr>@endforelse
</tbody></table>
{{ $docs->links('panou.partials.pagination') }}
@endsection
