@extends('panou.layout')
@section('title', 'Utilizatori')
@section('content')
<h1>Utilizatori</h1>
<table class="p-tabel p-tabel--form"><thead><tr><th>Nume</th><th>E-mail</th><th>Rol</th><th>Activ</th><th>Doi pași</th><th>Ultima autentificare</th><th>Parolă nouă</th><th></th></tr></thead><tbody>
@foreach ($users as $u)
<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td>
  <td><select name="role" form="u{{ $u->id }}" aria-label="Rol pentru {{ $u->name }}">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach</select></td>
  <td><input type="hidden" name="is_active" value="0" form="u{{ $u->id }}"><input type="checkbox" name="is_active" value="1" form="u{{ $u->id }}" @checked($u->is_active) aria-label="Cont activ pentru {{ $u->name }}"></td>
  <td>{{ $u->mfa_enabled_at ? 'activ' : 'neactivat' }}@if($u->mfa_enabled_at)<br><label class="p-bifa"><input type="checkbox" name="reset_mfa" value="1" form="u{{ $u->id }}"> resetează</label>@endif</td>
  <td>{{ $u->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td>
  <td><input type="password" name="password" form="u{{ $u->id }}" autocomplete="new-password" aria-label="Parolă nouă pentru {{ $u->name }}" minlength="12"></td>
  <td><form id="u{{ $u->id }}" method="post" action="{{ route('panou.users.update', $u) }}">@csrf @method('put')<button class="p-leg" type="submit">Salvează</button></form></td></tr>
@endforeach
</tbody></table>
<form class="p-card" method="post" action="{{ route('panou.users.store') }}">@csrf
  <h2>Cont nou</h2>
  <div class="p-rand"><label class="p-camp"><span>Nume</span><input name="name" value="{{ old('name') }}" required></label>
  <label class="p-camp"><span>E-mail</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="off"></label>
  <label class="p-camp"><span>Rol</span><select name="role">@foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select></label>
  <label class="p-camp"><span>Parolă inițială (cel puțin 12 caractere)</span><input type="password" name="password" required minlength="12" autocomplete="new-password"></label></div>
  <p class="p-nota">Transmite parola pe un canal sigur. La prima autentificare, contul își activează obligatoriu autentificarea în doi pași.</p>
  <button class="p-btn" type="submit">Creează contul</button></form>
@endsection
