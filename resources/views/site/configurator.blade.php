@extends('site.layout')
@php
    $u = fn ($p = '') => \App\Support\Urls::path($p);
    $loc = app()->getLocale();
    $fmt = fn ($b) => \App\Support\Money::format($b);
    $o = $rules['options'] ?? [];
    $tiers = $rules['transport'] ?? [];
@endphp
@section('content')
<div class="wrap cap-pagina"><h1>{{ __('config.title') }}</h1><p class="lead">{{ __('config.intro') }}</p></div>
<div class="wrap">
@if (! $tariff)
  <p class="nota">{{ __('config.tariff_unconfirmed') }}</p>
  @include('site.partials.lead-form')
@else
  @if (! $tariff->confirmed_by_owner)<p class="nota">{{ __('config.tariff_unconfirmed') }}</p>@endif
  <div class="config" data-config>
    <form class="config__panou" data-config-form novalidate>
      <div data-config-linii></div>
      <p><button type="button" class="btn btn--contur btn--mic" data-config-adauga>{{ __('config.add_room') }}</button></p>
      <fieldset class="config__servicii">
        <legend class="sr">{{ __('config.services_total') }}</legend>
        <label class="acord"><input type="checkbox" name="montaj" value="1" checked><span><strong>{{ __('config.montaj') }}</strong> — {{ __('config.montaj_hint', ['price' => $fmt($rules['montaj_bani_per_buc'])]) }}</span></label>
        <label class="acord"><input type="checkbox" name="transport" value="1" checked><span><strong>{{ __('config.transport') }}</strong> —
          @if (count($tiers) === 2 && $tiers[0]['max_qty'] && (int) $tiers[1]['bani'] === 0){{ __('config.transport_hint', ['price' => $fmt($tiers[0]['bani']), 'n' => $tiers[0]['max_qty'], 'm' => $tiers[0]['max_qty'] + 1]) }}@else{{ collect($tiers)->map(fn ($t) => ($t['max_qty'] ? '≤ '.$t['max_qty'] : '+').': '.((int) $t['bani'] === 0 ? __('config.free') : $fmt($t['bani'])))->implode('; ') }}@endif</span></label>
      </fieldset>
      <p class="mesaj-form" role="alert" data-config-eroare></p>
      <noscript><p class="nota">{{ __('form.subtitle') }} <a href="{{ $u('cere-o-oferta') }}">{{ __('site.nav_offer') }}</a></p></noscript>
    </form>

    <aside class="config__sumar" aria-labelledby="sumar-titlu">
      <h2 id="sumar-titlu">{{ __('config.summary') }}</h2>
      <div aria-live="polite" data-config-sumar>
        <table class="tabel-pret">
          <thead><tr><th scope="col">{{ __('config.col_item') }}</th><th scope="col">{{ __('config.col_qty') }}</th><th scope="col">{{ __('config.col_unit') }}</th><th scope="col">{{ __('config.col_total') }}</th></tr></thead>
          <tbody data-config-randuri></tbody>
          <tfoot><tr><td colspan="3" data-config-total-et>{{ __('config.total') }}</td><td data-config-total>—</td></tr></tfoot>
        </table>
        <ul class="config__motive" data-config-motive></ul>
      </div>
      <p class="config__nota">{{ __('config.orientative') }}</p>
      <label class="acord"><input type="checkbox" data-config-acord><span>{{ __('config.consent') }}</span></label>
      <p><button type="button" class="btn" data-config-pdf>{{ __('config.pdf') }}</button></p>
      <p class="mesaj-form" role="status" data-config-mesaj></p>
      <p data-config-descarca hidden><a class="btn btn--contur" href="#" target="_blank" rel="noopener" data-config-leg>PDF</a></p>

      <form class="config__trimite" data-config-trimite hidden novalidate>
        <h3>{{ __('config.send_title') }}</h3>
        <p>{{ __('config.send_text') }}</p>
        <div class="capcana" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label class="camp"><span>{{ __('form.name') }}</span><input type="text" name="name" required autocomplete="name" maxlength="160"></label>
        <label class="camp"><span>{{ __('form.phone') }}</span><input type="tel" name="phone" required autocomplete="tel" inputmode="tel" maxlength="22"></label>
        <label class="camp"><span>{{ __('form.email') }} <small>({{ __('form.optional') }})</small></span><input type="email" name="email" autocomplete="email" maxlength="190"></label>
        <label class="camp"><span>{{ __('form.location') }} <small>({{ __('form.optional') }})</small></span><input type="text" name="location" autocomplete="address-level2" maxlength="160"></label>
        <label class="acord"><input type="checkbox" name="gdpr" value="1" required><span>{!! __('form.consent', ['link' => '<a href="'.e($u('politica-de-confidentialitate')).'" target="_blank" rel="noopener">'.e(__('form.consent_link')).'</a>']) !!}</span></label>
        <button type="submit" class="btn">{{ __('config.send_submit') }}</button>
        <p class="mesaj-form" role="alert" data-mesaj></p>
      </form>
    </aside>
  </div>

  <template data-config-sablon>
    <fieldset class="linie-usa" data-linie>
      <legend class="sr">{{ __('config.door_type') }}</legend>
      <label class="camp camp--lat"><span>{{ __('config.door_type') }}</span>
        <select data-camp="item">
          <option value="t:nu-stiu">{{ __('config.type_unknown_option') }}</option>
          @if (! empty($rules['door_types']))<optgroup label="{{ __('config.door_type') }}">
            @foreach ($rules['door_types'] as $t)<option value="t:{{ $t['key'] }}">{{ $t['label'][$loc] ?? $t['label']['ro'] ?? $t['key'] }}@isset($t['price_bani']) — {{ $fmt($t['price_bani']) }}@endisset</option>@endforeach
          </optgroup>@endif
          <optgroup label="{{ __('config.choose_product') }}">
            @foreach ($products as $p)<option value="p:{{ $p->id }}" @selected($selected && $selected->id === $p->id)>{{ $p->tr('name') }}@if($p->price_bani) — {{ $fmt($p->price_bani) }}@endif</option>@endforeach
          </optgroup>
        </select></label>
      <label class="camp"><span>{{ __('config.quantity') }}</span><input type="number" data-camp="quantity" value="1" min="1" max="{{ $rules['max_qty'] }}" step="1" inputmode="numeric" required></label>
      <label class="camp"><span>{{ __('config.room') }}</span><input type="text" data-camp="room" maxlength="60" placeholder="{{ __('config.room_ph') }}"></label>
      <label class="camp"><span>{{ __('config.f_width_cm') }}</span><select data-camp="width_cm"><option value="">—</option>@foreach ($o['widths_cm'] as $w)<option>{{ $w }}</option>@endforeach<option value="nu-stiu">{{ __('config.unknown') }}</option></select></label>
      <label class="camp"><span>{{ __('config.f_opening') }}</span><select data-camp="opening"><option value="">—</option>@foreach ($o['opening'] as $v)<option value="{{ $v }}">{{ __('config.opening.'.$v) }}</option>@endforeach<option value="nu-stiu">{{ __('config.unknown') }}</option></select></label>
      <label class="camp"><span>{{ __('config.f_frame') }}</span><select data-camp="frame"><option value="">—</option>@foreach ($o['frame'] as $v)<option value="{{ $v }}">{{ __('config.frame.'.$v) }}</option>@endforeach<option value="nu-stiu">{{ __('config.unknown') }}</option></select></label>
      <label class="camp"><span>{{ __('config.f_wall_mm') }}</span><input type="number" data-camp="wall_mm" min="{{ $o['wall_min_mm'] }}" max="{{ $o['wall_max_mm'] }}" step="1" inputmode="numeric"></label>
      <label class="camp"><span>{{ __('config.f_glass') }}</span><select data-camp="glass"><option value="">—</option><option value="da">{{ __('site.yes') }}</option><option value="nu">{{ __('site.no') }}</option><option value="nu-stiu">{{ __('config.unknown') }}</option></select></label>
      <button type="button" class="leg linie-usa__sterge" data-linie-sterge>{{ __('config.remove_room') }}</button>
    </fieldset>
  </template>
@endif
</div>
<section class="sectiune"><div class="wrap">@if ($tariff)@include('site.partials.callback')@endif</div></section>
@endsection
