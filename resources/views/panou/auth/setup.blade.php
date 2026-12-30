@extends('panou.layout')
@section('title', 'Activează autentificarea în doi pași')
@section('content')
<form class="p-card p-ingust" method="post" action="{{ route('panou.mfa.setup.store') }}">
  @csrf
  <h1>Activează autentificarea în doi pași</h1>
  <p>Accesul în panou cere un cod din aplicația de autentificare (Google Authenticator, Microsoft Authenticator, Aegis etc.). Scanează codul QR sau introdu cheia manual.</p>
  <p><img src="{{ $qr }}" alt="Cod QR pentru aplicația de autentificare" width="220" height="220"></p>
  <p>Cheie: <code>{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
  <label class="p-camp"><span>Codul de 6 cifre afișat în aplicație</span><input type="text" name="code" required autocomplete="one-time-code" inputmode="numeric" maxlength="7" autofocus></label>
  <button class="p-btn" type="submit">Activează</button>
</form>
@endsection
