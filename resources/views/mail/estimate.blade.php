@php $c = \App\Support\Settings::contact(); @endphp
<div style="font-family:Arial,sans-serif;color:#173c2a;max-width:640px">
  <p>{{ __('mail.confirm_hello', ['name' => $lead->name]) }}</p>
  <p style="line-height:1.6">{{ __('mail.estimate_body', ['number' => $e->number]) }}</p>
  <p style="line-height:1.6">{{ $c['phone_display'] }} · {{ $c['email'] }}<br>{{ $c['showroom_address'] }}</p>
  <p style="font-size:12px;color:#4a6355">{{ __('config.orientative') }}</p>
</div>
