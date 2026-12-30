@php $c = \App\Support\Settings::contact(); @endphp
<dl>
  <dt>{{ __('site.showroom') }}</dt><dd>{{ $c['showroom_address'] }}</dd>
  <dt>{{ __('site.phone') }}</dt><dd><a href="tel:{{ $c['phone_e164'] }}" data-ev="telefon">{{ $c['phone_display'] }}</a></dd>
  <dt>{{ __('site.email') }}</dt><dd><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></dd>
  @if (! empty($c['opening_hours_text']))<dt>Program</dt><dd>{{ $c['opening_hours_text'] }}</dd>@endif
</dl>
@if (empty($c['opening_hours_text']))<p class="lead">{{ __('site.schedule_unconfirmed') }}</p>@endif
