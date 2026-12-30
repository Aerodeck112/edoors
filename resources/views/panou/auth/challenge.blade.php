@extends('panou.layout')
@section('title', 'Cod de autentificare')
@section('content')
<form class="p-card p-ingust" method="post" action="{{ empty($confirm) ? route('panou.mfa.challenge.store') : route('panou.mfa.confirm.store') }}">
  @csrf
  <h1>{{ empty($confirm) ? 'Cod de autentificare' : 'Reconfirmă identitatea' }}</h1>
  <p>{{ empty($confirm) ? 'Introdu codul din aplicația de autentificare sau un cod de recuperare.' : 'Această acțiune este sensibilă. Introdu din nou codul din aplicația de autentificare.' }}</p>
  <label class="p-camp"><span>Cod</span><input type="text" name="code" required autocomplete="one-time-code" inputmode="numeric" autofocus maxlength="20"></label>
  <button class="p-btn" type="submit">Confirmă</button>
</form>
@endsection
