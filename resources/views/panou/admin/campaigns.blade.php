@extends('panou.layout')
@section('title', 'Campanii')
@section('content')
<h1>Campanii</h1>
<p>O campanie apare pe site doar dacă este pornită, nearhivată, are termenii confirmați și data de azi este în interval. O campanie arhivată nu se reactivează singură.</p>
@foreach ($campaigns as $c)
<form class="p-card" method="post" action="{{ route('panou.campaigns.update', $c) }}">@csrf @method('put')
  <h2>{{ $c->name }} <span class="p-eticheta">{{ $c->isActive() ? 'activă pe site' : ($c->archived ? 'arhivată' : 'oprită') }}</span></h2>
  <div class="p-rand"><label class="p-camp p-camp--lat"><span>Nume</span><input name="name" value="{{ $c->name }}" required></label>
  <label class="p-camp"><span>De la</span><input type="date" name="starts_on" value="{{ $c->starts_on?->format('Y-m-d') }}" required></label>
  <label class="p-camp"><span>Până la</span><input type="date" name="ends_on" value="{{ $c->ends_on?->format('Y-m-d') }}" required></label></div>
  @foreach (['ro', 'hu', 'en'] as $l)<label class="p-camp"><span>Text banner ({{ strtoupper($l) }})</span><input name="banner_{{ $l }}" value="{{ $c->content[$l]['banner'] ?? '' }}" lang="{{ $l }}" maxlength="300"></label>@endforeach
  <label class="p-camp"><span>Termeni și condiții</span><textarea name="terms" rows="4">{{ $c->terms }}</textarea></label>
  <label class="p-bifa"><input type="hidden" name="terms_confirmed" value="0"><input type="checkbox" name="terms_confirmed" value="1" @checked($c->terms_confirmed)> Termenii sunt confirmați de proprietar</label>
  <label class="p-bifa"><input type="hidden" name="archived" value="0"><input type="checkbox" name="archived" value="1" @checked($c->archived)> Arhivată</label>
  <label class="p-bifa"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($c->enabled)> Pornită</label>
  <button class="p-btn" type="submit">Salvează campania</button>
</form>
@endforeach
@endsection
