@extends('panou.layout')
@section('title', 'Autentificare')
@section('content')
<form class="p-card p-ingust" method="post" action="{{ route('panou.login.store') }}">
  @csrf
  <h1>Autentificare în panou</h1>
  <label class="p-camp"><span>E-mail</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus></label>
  <label class="p-camp"><span>Parolă</span><input type="password" name="password" required autocomplete="current-password"></label>
  <button class="p-btn" type="submit">Continuă</button>
</form>
@endsection
