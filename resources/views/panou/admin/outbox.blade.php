@extends('panou.layout')
@section('title', 'Notificări')
@section('content')
<h1>Notificări</h1>
<p>Canal de trimitere configurat: <strong>{{ $mailer }}</strong>. @foreach (['pending' => 'în așteptare', 'sent' => 'trimise', 'failed' => 'eșuate (se reîncearcă)', 'dead' => 'abandonate'] as $k => $t)<a href="{{ route('panou.outbox.index', ['stare' => $k]) }}">{{ $counts[$k] ?? 0 }} {{ $t }}</a>@if(!$loop->last) · @endif @endforeach</p>
<p class="p-nota">O cerere este salvată întotdeauna înainte de trimiterea e-mailului. Dacă serverul de e-mail nu răspunde, cererea rămâne aici și se retrimite automat.</p>
<table class="p-tabel"><thead><tr><th>Creată</th><th>Tip</th><th>Către</th><th>Cerere</th><th>Stare</th><th>Încercări</th><th>Ultima eroare</th><th></th></tr></thead><tbody>
@forelse ($rows as $r)<tr><td>{{ $r->created_at?->format('d.m.Y H:i') }}</td><td>{{ $r->type }}</td><td>{{ $r->recipient }}</td>
  <td>@if($r->lead)<a href="{{ route('panou.leads.show', $r->lead) }}">{{ $r->lead->name }}</a>@endif</td><td>{{ $r->status }}</td><td>{{ $r->attempts }}</td><td>{{ $r->last_error }}</td>
  <td>@if ($r->status !== 'sent')@can('notifications.retry')<form method="post" action="{{ route('panou.outbox.retry', $r) }}">@csrf<button class="p-leg" type="submit">Retrimite</button></form>@endcan @endif</td></tr>
@empty<tr><td colspan="8">Nicio notificare.</td></tr>@endforelse
</tbody></table>
{{ $rows->links('panou.partials.pagination') }}
@endsection
