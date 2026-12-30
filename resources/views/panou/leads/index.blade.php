@extends('panou.layout')
@section('title', 'Cereri')
@section('content')
@php $labels = array_column($statuses, 'label', 'key'); $q = request()->query(); @endphp
<div class="p-cap"><h1>Cereri</h1>
  <div class="p-actiuni">
    <a class="p-btn p-btn--alt" href="{{ route('panou.leads.index', array_merge($q, ['vedere' => $view === 'kanban' ? 'lista' : 'kanban'])) }}">{{ $view === 'kanban' ? 'Vezi lista' : 'Vezi Kanban' }}</a>
    @can('leads.export')<a class="p-btn p-btn--alt" href="{{ route('panou.leads.export', $q) }}">Export CSV</a>@endcan
  </div></div>
<form class="p-filtre" method="get">
  <input type="hidden" name="vedere" value="{{ $view }}">
  <label class="p-camp"><span>Caută</span><input type="search" name="q" value="{{ request('q') }}" placeholder="nume, telefon, localitate"></label>
  <label class="p-camp"><span>Stare</span><select name="stare"><option value="">toate</option>@foreach ($statuses as $s)<option value="{{ $s['key'] }}" @selected(request('stare') === $s['key'])>{{ $s['label'] }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Sursă</span><select name="origine"><option value="">toate</option>@foreach ($origins as $o)<option @selected(request('origine') === $o)>{{ $o }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Județ</span><select name="judet"><option value="">toate</option>@foreach ($counties as $c)<option @selected(request('judet') === $c)>{{ $c }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Responsabil</span><select name="responsabil"><option value="">oricine</option><option value="nimeni" @selected(request('responsabil') === 'nimeni')>nealocat</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected((string) request('responsabil') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select></label>
  <label class="p-camp"><span>De la</span><input type="date" name="de_la" value="{{ request('de_la') }}"></label>
  <label class="p-camp"><span>Până la</span><input type="date" name="pana_la" value="{{ request('pana_la') }}"></label>
  <button class="p-btn" type="submit">Filtrează</button>
</form>
@if ($view === 'kanban')
  <p class="sr" id="kanban-ajutor">Mută o cerere schimbând starea din lista de sub fiecare card sau trăgând cardul în altă coloană.</p>
  <div class="p-kanban" data-kanban aria-describedby="kanban-ajutor">
    @foreach ($statuses as $s)
      <section class="p-kol" data-stare="{{ $s['key'] }}" aria-label="{{ $s['label'] }}"><h2>{{ $s['label'] }} <span>{{ $columns[$s['key']]->count() }}</span></h2>
        <ul>
        @foreach ($columns[$s['key']] as $l)
          <li class="p-kcard" draggable="true" data-url="{{ route('panou.leads.update', $l) }}">
            <a href="{{ route('panou.leads.show', $l) }}">{{ $l->name }}</a>
            <small>{{ $l->submitted_at?->format('d.m H:i') }} · {{ $l->location ?: '—' }} · {{ $l->door_count ?: ($l->exact_quantity ? $l->exact_quantity.' uși' : $l->kind) }}</small>
            @if ($l->duplicate_of)<small class="p-eticheta">posibil duplicat</small>@endif
            @can('leads.update')<label><span class="sr">Stare pentru {{ $l->name }}</span><select data-kanban-stare>@foreach ($statuses as $o)<option value="{{ $o['key'] }}" @selected($o['key'] === $l->status)>{{ $o['label'] }}</option>@endforeach</select></label>@endcan
          </li>
        @endforeach
        </ul></section>
    @endforeach
  </div>
@else
  <table class="p-tabel"><thead><tr><th>Primită</th><th>Nume</th><th>Telefon</th><th>Localitate</th><th>Solicitare</th><th>Sursă</th><th>Stare</th><th>Responsabil</th></tr></thead><tbody>
  @forelse ($leads as $l)
    <tr><td>{{ $l->submitted_at?->format('d.m.Y H:i') }}</td>
      <td><a href="{{ route('panou.leads.show', $l) }}">{{ $l->name }}</a>@if ($l->duplicate_of) <span class="p-eticheta">posibil duplicat</span>@endif</td>
      <td>{{ $l->phone }}</td><td>{{ $l->location }}@if($l->county) ({{ $l->county }})@endif</td>
      <td>{{ $l->kind === 'cerere' ? trim($l->door_count.' · '.$l->service_type, ' ·') : $l->kind }}</td><td>{{ $l->origin }} · {{ $l->locale }}</td>
      <td>{{ $labels[$l->status] ?? $l->status }}</td><td>{{ $l->assignee?->name ?? '—' }}</td></tr>
  @empty<tr><td colspan="8">Nicio cerere pentru filtrele alese.</td></tr>@endforelse
  </tbody></table>
  {{ $leads->links('panou.partials.pagination') }}
@endif
@endsection
