@extends('panou.layout')
@section('title', 'Traduceri')
@section('content')
<h1>Traduceri</h1>
<p>Româna este sursa. Paginile fără traducere aprobată se afișează cu textul românesc, nu sunt indexate și nu apar în sitemap. Meniul și formularele (interfața) se aprobă separat, în secțiunea Showroom.</p>
<div class="p-cifre">
  @foreach (['hu' => ['Maghiară', $hu], 'en' => ['Engleză', $en]] as $l => [$n, $c])
    <div class="p-cifra"><strong>{{ $c['aprobat'] ?? 0 }} / {{ $rows->count() }}</strong><span>{{ $n }} aprobate · {{ $c['ciorna'] ?? 0 }} ciorne · interfață {{ ! empty($ui[$l]) ? 'aprobată' : 'neaprobată' }}</span></div>
  @endforeach
</div>
<table class="p-tabel"><thead><tr><th>Tip</th><th>Denumire</th><th>HU</th><th>EN</th></tr></thead><tbody>
@foreach ($rows as $r)<tr><td>{{ $r['type'] }}</td><td><a href="{{ $r['url'] }}">{{ $r['name'] }}</a></td><td>{{ $r['hu'] }}</td><td>{{ $r['en'] }}</td></tr>@endforeach
</tbody></table>
@endsection
