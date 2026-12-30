@extends('panou.layout')
@section('title', 'Cerere '.$lead->name)
@section('content')
@php $labels = array_column($statuses, 'label', 'key'); @endphp
<p><a href="{{ route('panou.leads.index') }}">‹ Toate cererile</a></p>
<div class="p-cap"><h1>{{ $lead->name }}</h1><span class="p-eticheta">{{ $labels[$lead->status] ?? $lead->status }}</span></div>
@if ($duplicates->count())<p class="p-aviz">Același număr de telefon apare și în: @foreach ($duplicates as $d)<a href="{{ route('panou.leads.show', $d) }}">{{ $d->submitted_at?->format('d.m.Y') }} ({{ $labels[$d->status] ?? $d->status }})</a>@if(!$loop->last), @endif @endforeach. Cererile nu se comasează automat.</p>@endif
<div class="p-doua">
  <section class="p-card"><h2>Date</h2>
    <dl class="p-dl">
      <dt>Telefon</dt><dd>@if($lead->phone)<a href="tel:{{ $lead->phone_normalized ?: $lead->phone }}">{{ $lead->phone }}</a>@else — @endif</dd>
      <dt>E-mail</dt><dd>@if($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else — @endif</dd>
      <dt>Localitate</dt><dd>{{ $lead->location ?: '—' }}@if($lead->county) · {{ $lead->county }}@endif</dd>
      <dt>Tip</dt><dd>{{ $lead->kind }} · sursă {{ $lead->origin }} · limba {{ $lead->locale }}</dd>
      @if ($lead->door_count)<dt>Număr de uși</dt><dd>{{ $lead->door_count }}</dd>@endif
      @if ($lead->exact_quantity)<dt>Cantitate exactă</dt><dd>{{ $lead->exact_quantity }}</dd>@endif
      @if ($lead->door_style)<dt>Stil</dt><dd>{{ $lead->door_style }}</dd>@endif
      @if ($lead->service_type)<dt>Serviciu</dt><dd>{{ $lead->service_type }}</dd>@endif
      @if ($lead->contact_time)<dt>Interval preferat</dt><dd>{{ $lead->contact_time }}</dd>@endif
      @if ($lead->message)<dt>Mesaj</dt><dd class="p-pre">{{ $lead->message }}</dd>@endif
      @if ($lead->product)<dt>Produs</dt><dd><a href="{{ url(\App\Support\Urls::path($lead->product->path, 'ro')) }}" target="_blank" rel="noopener">{{ $lead->product->fullName('ro') }}</a></dd>@endif
      @if ($lead->selection)<dt>Selecție</dt><dd class="p-pre">{{ json_encode($lead->selection, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</dd>@endif
      <dt>Pagină</dt><dd>{{ $lead->source_title }}@if($lead->source_url) · {{ $lead->source_url }}@endif</dd>
      <dt>Primită</dt><dd>{{ $lead->submitted_at?->format('d.m.Y H:i') }}@if($lead->origin_system) · import {{ $lead->origin_system }} #{{ $lead->origin_id }}@endif</dd>
      <dt>Acord</dt><dd>solicitare: {{ $lead->consent_request ? 'da' : 'nu' }} · marketing: {{ $lead->consent_marketing ? 'da' : 'nu' }} · versiune {{ $lead->consent_version ?: '—' }} · dovadă: {{ $lead->consent_evidence ?: '—' }}</dd>
      @if ($lead->attribution)<dt>Campanie</dt><dd>{{ collect($lead->attribution)->map(fn ($v, $k) => $k.'='.$v)->implode(', ') }}</dd>@endif
    </dl>
  </section>
  <div>
    @can('leads.update')
    <form class="p-card" method="post" action="{{ route('panou.leads.update', $lead) }}">@csrf @method('patch')
      <h2>Urmărire</h2>
      <label class="p-camp"><span>Stare</span><select name="status">@foreach ($statuses as $s)<option value="{{ $s['key'] }}" @selected($s['key'] === $lead->status)>{{ $s['label'] }}</option>@endforeach</select></label>
      <label class="p-camp"><span>Responsabil</span><select name="assigned_to"><option value="">nealocat</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected($u->id === $lead->assigned_to)>{{ $u->name }}</option>@endforeach</select></label>
      <label class="p-camp"><span>Următor contact</span><input type="datetime-local" name="next_contact_at" value="{{ $lead->next_contact_at?->format('Y-m-d\TH:i') }}"></label>
      <button class="p-btn" type="submit">Salvează</button>
    </form>
    @endcan
    <section class="p-card"><h2>Estimări și oferte</h2>
      <ul class="p-lista">@forelse ($lead->estimates as $e)<li><a href="{{ route('panou.estimates.show', $e) }}">{{ $e->number }}</a> · rev. {{ $e->revision }} · {{ $e->status }} · {{ $e->total_bani !== null ? \App\Support\Money::format($e->total_bani) : 'fără total' }}</li>@empty<li>Nicio estimare.</li>@endforelse</ul>
      @can('estimates.create')<a class="p-btn p-btn--alt" href="{{ route('panou.estimates.create', ['cerere' => $lead->id]) }}">Ofertă nouă</a>@endcan
    </section>
    <section class="p-card"><h2>Notificări</h2>
      <ul class="p-lista">@forelse ($lead->outbox as $o)<li>{{ $o->type }} → {{ $o->recipient }} · <strong>{{ $o->status }}</strong> · {{ $o->attempts }} încercări @if($o->last_error)· {{ $o->last_error }}@endif</li>@empty<li>Fără notificări (cerere importată sau fără e-mail).</li>@endforelse</ul>
      @if ($lead->legacy_email_status)<p>Stare e-mail în sistemul vechi: {{ $lead->legacy_email_status }}</p>@endif
    </section>
  </div>
</div>
<section class="p-card"><h2>Istoric și note interne</h2>
  @can('leads.note')
  <form method="post" action="{{ route('panou.leads.note', $lead) }}" class="p-rand">@csrf
    <label class="p-camp p-camp--lat"><span>Notă internă</span><textarea name="note" rows="2" required maxlength="4000"></textarea></label>
    <button class="p-btn" type="submit">Adaugă nota</button></form>
  @endcan
  <ol class="p-istoric">
  @foreach ($lead->events->sortByDesc('id') as $ev)
    <li><time>{{ $ev->created_at?->format('d.m.Y H:i') }}</time> <strong>{{ $ev->user?->name ?? 'sistem' }}</strong> —
      @switch($ev->type)
        @case('nota') <span class="p-pre">{{ $ev->data['text'] ?? '' }}</span> @break
        @case('stare') stare: {{ $labels[$ev->data['din'] ?? ''] ?? ($ev->data['din'] ?? '') }} → {{ $labels[$ev->data['in'] ?? ''] ?? ($ev->data['in'] ?? '') }} @break
        @default {{ $ev->type }} @if($ev->data)<small>{{ json_encode($ev->data, JSON_UNESCAPED_UNICODE) }}</small>@endif
      @endswitch</li>
  @endforeach
  </ol>
</section>
@can('leads.delete')
<form class="p-card p-pericol" method="post" action="{{ route('panou.leads.anonymize', $lead) }}" data-confirma="Ștergi definitiv datele personale ale acestei cereri?">@csrf @method('delete')
  <h2>Ștergerea datelor personale</h2><p>La cererea persoanei: numele, telefonul, e-mailul, mesajul și notele se șterg; rămân doar datele agregate pentru rapoarte. Acțiunea nu poate fi anulată.</p>
  <button class="p-btn p-btn--pericol" type="submit">Șterge datele personale</button></form>
@endcan
@endsection
