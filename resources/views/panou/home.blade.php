@extends('panou.layout')
@section('title', 'Sinteză')
@section('content')
<h1>Sinteză</h1>
@php $labels = array_column($statuses, 'label', 'key'); @endphp
@isset($new)
<div class="p-cifre">
  <a class="p-cifra" href="{{ route('panou.leads.index', ['stare' => 'noua']) }}"><strong>{{ $new }}</strong><span>cereri noi</span></a>
  <div class="p-cifra {{ $stale->count() ? 'p-cifra--alerta' : '' }}"><strong>{{ $stale->count() }}</strong><span>cereri care așteaptă de peste {{ config('edoors.leads.stale_hours') }} h sau cu termen depășit</span></div>
  @isset($outbox)<a class="p-cifra {{ ($outbox['dead'] ?? 0) + ($outbox['failed'] ?? 0) ? 'p-cifra--alerta' : '' }}" href="{{ route('panou.outbox.index') }}"><strong>{{ ($outbox['dead'] ?? 0) + ($outbox['failed'] ?? 0) }}</strong><span>notificări netrimise ({{ $outbox['pending'] ?? 0 }} în așteptare)</span></a>@endisset
  @isset($unanswered)<a class="p-cifra" href="{{ route('panou.kb.questions') }}"><strong>{{ $unanswered }}</strong><span>întrebări fără răspuns la asistent</span></a>@endisset
</div>
@if ($stale->count())
<section class="p-card"><h2>Cereri uitate</h2>
  <table class="p-tabel"><thead><tr><th>Primită</th><th>Nume</th><th>Localitate</th><th>Stare</th><th>Următor contact</th></tr></thead><tbody>
  @foreach ($stale as $l)<tr><td>{{ $l->submitted_at?->format('d.m.Y H:i') }}</td><td><a href="{{ route('panou.leads.show', $l) }}">{{ $l->name }}</a></td><td>{{ $l->location }}</td><td>{{ $labels[$l->status] ?? $l->status }}</td><td>{{ $l->next_contact_at?->format('d.m.Y H:i') ?? '—' }}</td></tr>@endforeach
  </tbody></table></section>
@endif
<section class="p-card"><h2>Ultimele cereri</h2>
  <table class="p-tabel"><thead><tr><th>Primită</th><th>Nume</th><th>Tip</th><th>Localitate</th><th>Stare</th></tr></thead><tbody>
  @forelse ($recent as $l)<tr><td>{{ $l->submitted_at?->format('d.m.Y H:i') }}</td><td><a href="{{ route('panou.leads.show', $l) }}">{{ $l->name }}</a></td><td>{{ $l->kind }}</td><td>{{ $l->location }}</td><td>{{ $labels[$l->status] ?? $l->status }}</td></tr>
  @empty<tr><td colspan="5">Nu există încă cereri.</td></tr>@endforelse
  </tbody></table></section>
@isset($report)
<section class="p-card"><h2>Ultimele 30 de zile</h2>
  <p>{{ $report['total'] }} cereri · timp mediu până la primul răspuns: {{ $report['response_hours'] !== null ? $report['response_hours'].' h' : 'fără date' }} · {{ $report['anonymous_estimates'] }} estimări anonime (nu se numără ca clienți)</p>
  <div class="p-coloane">
  @foreach (['origin' => 'Sursă', 'locale' => 'Limbă', 'county' => 'Județ'] as $k => $t)
    <table class="p-tabel"><caption>{{ $t }}</caption><thead><tr><th>{{ $t }}</th><th>Cereri</th><th>Câștigate</th><th>Conversie</th></tr></thead><tbody>
    @forelse ($report[$k] as $name => $r)<tr><td>{{ $name }}</td><td>{{ $r['n'] }}</td><td>{{ $r['won'] }}</td><td>{{ $r['rate'] }}%</td></tr>@empty<tr><td colspan="4">Fără date.</td></tr>@endforelse
    </tbody></table>
  @endforeach
  </div></section>
@endisset
@else
<p>Folosește meniul pentru a ajunge la secțiunile la care ai acces.</p>
@endisset
@endsection
