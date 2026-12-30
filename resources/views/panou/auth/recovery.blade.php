@extends('panou.layout')
@section('title', 'Coduri de recuperare')
@section('content')
<div class="p-card p-ingust">
  <h1>Coduri de recuperare</h1>
  <p>Păstrează aceste coduri într-un loc sigur. Fiecare poate fi folosit o singură dată dacă pierzi telefonul. Nu vor mai fi afișate.</p>
  <ul class="p-coduri">@foreach ($codes as $c)<li><code>{{ $c }}</code></li>@endforeach</ul>
  <a class="p-btn" href="{{ route('panou.home') }}">Am salvat codurile</a>
</div>
@endsection
