@extends('panou.layout')
@section('title', 'Showroom')
@section('content')
<h1>Showroom și date de contact</h1>
@if (empty($c['confirmed']))<p class="p-aviz p-aviz--eroare">Datele de mai jos provin din site-ul existent și nu sunt încă confirmate de proprietar.</p>@endif
<form class="p-card" method="post" action="{{ route('panou.showroom.update') }}">@csrf @method('put')
  <div class="p-rand"><label class="p-camp"><span>Telefon afișat</span><input name="phone_display" value="{{ old('phone_display', $c['phone_display'] ?? '') }}" required></label>
  <label class="p-camp"><span>Telefon internațional (+40…)</span><input name="phone_e164" value="{{ old('phone_e164', $c['phone_e164'] ?? '') }}" required></label>
  <label class="p-camp"><span>E-mail</span><input type="email" name="email" value="{{ old('email', $c['email'] ?? '') }}" required></label></div>
  <label class="p-camp"><span>Adresa showroomului</span><input name="showroom_address" value="{{ old('showroom_address', $c['showroom_address'] ?? '') }}" required></label>
  <div class="p-rand"><label class="p-camp"><span>Denumirea juridică</span><input name="legal_name" value="{{ old('legal_name', $c['legal_name'] ?? '') }}"></label>
  <label class="p-camp"><span>Facebook</span><input type="url" name="facebook" value="{{ old('facebook', $c['facebook'] ?? '') }}"></label></div>
  <label class="p-camp"><span>Program (text afișat; gol = nu se afișează)</span><input name="opening_hours_text" value="{{ old('opening_hours_text', $c['opening_hours_text'] ?? '') }}" aria-describedby="program-nota"><small id="program-nota">Programul și coordonatele apar pe site și în datele pentru Google doar dacă sunt completate aici.</small></label>
  <div class="p-rand"><label class="p-camp"><span>Latitudine</span><input name="lat" inputmode="decimal" value="{{ old('lat', $c['lat'] ?? '') }}"></label>
  <label class="p-camp"><span>Longitudine</span><input name="lng" inputmode="decimal" value="{{ old('lng', $c['lng'] ?? '') }}"></label></div>
  <label class="p-bifa"><input type="hidden" name="confirmed" value="0"><input type="checkbox" name="confirmed" value="1" @checked(! empty($c['confirmed']))> Datele sunt verificate și confirmate de proprietar</label>
  @can('translations.edit')<fieldset class="p-grup"><legend>Interfața tradusă (meniu, formulare, mesaje)</legend>
    <label class="p-bifa"><input type="hidden" name="ui_hu" value="0"><input type="checkbox" name="ui_hu" value="1" @checked(! empty($ui['hu']))> Maghiara este verificată de un vorbitor nativ</label>
    <label class="p-bifa"><input type="hidden" name="ui_en" value="0"><input type="checkbox" name="ui_en" value="1" @checked(! empty($ui['en']))> Engleza este verificată</label></fieldset>@endcan
  @can('settings.edit')<fieldset class="p-grup"><legend>Asistentul de pe site</legend>
    <label class="p-camp"><span>Numele asistentului</span><input name="assistant_name" value="{{ old('assistant_name', $assistant['name']) }}" required maxlength="40"></label>
    <label class="p-bifa"><input type="hidden" name="assistant_enabled" value="0"><input type="checkbox" name="assistant_enabled" value="1" @checked($assistant['enabled'])> Asistentul este pornit (debifează pentru oprire imediată)</label></fieldset>
  @else<input type="hidden" name="assistant_name" value="{{ $assistant['name'] }}">@endcan
  <button class="p-btn" type="submit">Salvează</button>
</form>
@endsection
