@php $c = \App\Support\Settings::contact(); $f = __('mail.fields'); @endphp
<div style="font-family:Arial,sans-serif;background:#eaf6ef;padding:28px;color:#173c2a">
  <div style="max-width:640px;margin:0 auto;background:#fff;border-radius:6px;border:1px solid #cfe5d8;padding:28px">
    <h2 style="margin:0 0 12px;color:#0d422c">{{ __('mail.confirm_hello', ['name' => $lead->name]) }}</h2>
    <p style="line-height:1.6">{{ __('mail.confirm_body') }}</p>
    <table style="width:100%;border-collapse:collapse;font-size:14px;margin:16px 0">
      @foreach ([$f['door_count'] => $lead->door_count ?? $lead->exact_quantity, $f['service_type'] => $lead->service_type, $f['location'] => $lead->location, $f['product'] => $lead->selection['produs'] ?? null, $f['estimate'] => $lead->selection['estimare'] ?? null] as $label => $value)
        @if ($value)<tr><td style="padding:8px 0;border-bottom:1px solid #e3efe8;color:#4a6355;width:180px">{{ $label }}</td><td style="padding:8px 0;border-bottom:1px solid #e3efe8;font-weight:600">{{ $value }}</td></tr>@endif
      @endforeach
    </table>
    <p style="line-height:1.6">{{ $c['phone_display'] }} · {{ $c['email'] }}<br>{{ $c['showroom_address'] }}</p>
    <p style="font-size:12px;color:#4a6355">{{ __('mail.confirm_footer') }}</p>
  </div>
</div>
