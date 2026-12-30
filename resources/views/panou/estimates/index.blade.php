@extends('panou.layout')
@section('title', 'Estimări și oferte')
@section('content')
<div class="p-cap"><h1>Estimări și oferte</h1></div>
<form class="p-filtre" method="get">
  <label class="p-camp"><span>Număr</span><input type="search" name="q" value="{{ request('q') }}" placeholder="EST-2027-000001"></label>
  <label class="p-camp"><span>Tip</span><select name="tip"><option value="">toate</option><option value="oferte" @selected(request('tip') === 'oferte')>legate de o cerere</option><option value="anonime" @selected(request('tip') === 'anonime')>estimări anonime</option></select></label>
  <button class="p-btn" type="submit">Filtrează</button>
</form>
<table class="p-tabel"><thead><tr><th>Număr</th><th>Rev.</th><th>Data</th><th>Client</th><th>Total</th><th>Stare</th><th>Valabilă până la</th></tr></thead><tbody>
@forelse ($estimates as $e)
  <tr><td><a href="{{ route('panou.estimates.show', $e) }}">{{ $e->number }}</a></td><td>{{ $e->revision }}</td><td>{{ $e->created_at?->format('d.m.Y H:i') }}</td>
    <td>@if($e->lead)<a href="{{ route('panou.leads.show', $e->lead) }}">{{ $e->lead->name }}</a>@else <span class="p-eticheta">anonimă</span>@endif</td>
    <td>{{ $e->total_bani !== null ? \App\Support\Money::format($e->total_bani) : 'la cerere' }}</td><td>{{ $e->status }}</td><td>{{ $e->valid_until?->format('d.m.Y') }}</td></tr>
@empty<tr><td colspan="7">Nicio estimare.</td></tr>@endforelse
</tbody></table>
{{ $estimates->links('panou.partials.pagination') }}
@endsection
