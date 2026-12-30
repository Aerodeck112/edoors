@extends('panou.layout')
@section('title', 'Securitate')
@section('content')
<h1>Securitate</h1>
<p>Versiunea aplicației: <strong>{{ $version }}</strong></p>
<table class="p-tabel"><thead><tr><th>Verificare</th><th>Rezultat</th><th>Ce este de făcut</th></tr></thead><tbody>
@foreach ($checks as [$label, $ok, $fix])<tr><td>{{ $label }}</td><td><span class="p-stare p-stare--{{ $ok ? 'ok' : 'nu' }}">{{ $ok ? 'în regulă' : 'de rezolvat' }}</span></td><td>{{ $ok ? '' : $fix }}</td></tr>@endforeach
<tr><td>Integritatea jurnalului de activitate</td><td><span class="p-stare p-stare--{{ $broken === null ? 'ok' : 'nu' }}">{{ $broken === null ? 'în regulă' : 'lanț întrerupt' }}</span></td><td>{{ $broken === null ? '' : 'Primul rând modificat: #'.$broken.'. Anunță administratorul tehnic.' }}</td></tr>
</tbody></table>
<p class="p-nota">Lista completă de măsuri și riscuri rămase se află în documentul docs/SECURITATE.md.</p>
@endsection
