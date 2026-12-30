@extends('panou.layout')
@section('title', 'Jurnal')
@section('content')
<h1>Jurnal de activitate</h1>
<form class="p-filtre" method="get"><label class="p-camp"><span>Acțiune (început)</span><input name="actiune" value="{{ request('actiune') }}" placeholder="cerere., oferta., utilizator."></label><button class="p-btn" type="submit">Filtrează</button></form>
<table class="p-tabel"><thead><tr><th>Când</th><th>Cine</th><th>Acțiune</th><th>Obiect</th><th>Detalii</th><th>IP</th></tr></thead><tbody>
@foreach ($rows as $r)<tr><td>{{ $r->created_at?->format('d.m.Y H:i:s') }}</td><td>{{ $users[$r->user_id] ?? ($r->user_id ? '#'.$r->user_id : 'sistem') }}</td><td>{{ $r->action }}</td>
  <td>{{ $r->subject_type ? class_basename($r->subject_type).' #'.$r->subject_id : '' }}</td><td><small>{{ $r->data ? json_encode($r->data, JSON_UNESCAPED_UNICODE) : '' }}</small></td><td>{{ $r->ip }}</td></tr>@endforeach
</tbody></table>
{{ $rows->links('panou.partials.pagination') }}
@endsection
