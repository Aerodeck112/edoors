@php
    $f = trans('mail.fields', [], 'ro');
    $rows = [
        $f['phone'] => $lead->phone, $f['email'] => $lead->email, $f['location'] => $lead->location, $f['door_count'] => $lead->door_count ?? ($lead->exact_quantity ? $lead->exact_quantity.' (cantitate exactă)' : null),
        $f['door_style'] => $lead->door_style, $f['service_type'] => $lead->service_type, $f['contact_time'] => $lead->contact_time, $f['message'] => $lead->message,
        $f['product'] => $lead->selection['produs'] ?? null, $f['estimate'] => $lead->selection['estimare'] ?? null,
        $f['origin'] => $lead->origin.' / '.$lead->kind, $f['locale'] => strtoupper($lead->locale),
        $f['source_title'] => $lead->source_title, $f['source_url'] => $lead->source_url,
        $f['consent'] => $lead->consent_request ? 'Da (versiunea '.$lead->consent_version.')' : 'Nu', $f['marketing'] => $lead->consent_marketing ? 'Da' : 'Nu',
        $f['duplicate'] => $lead->duplicate_of ? '#'.$lead->duplicate_of : null,
    ];
@endphp
<div style="font-family:Arial,sans-serif;background:#eaf6ef;padding:28px;color:#173c2a">
  <div style="max-width:720px;margin:0 auto;background:#fff;border-radius:6px;overflow:hidden;border:1px solid #cfe5d8">
    <div style="background:#0d422c;padding:24px 28px;color:#fff"><div style="font-size:13px;color:#b7e8c6">{{ trans('mail.team_kicker', [], 'ro') }} · #{{ $lead->id }}</div><h2 style="margin:8px 0 0;font-size:24px">{{ $lead->name }}</h2></div>
    <table style="width:100%;border-collapse:collapse;font-size:14px">
      @foreach ($rows as $label => $value)
        @if ($value !== null && $value !== '')
          <tr><td style="padding:10px 12px;border-bottom:1px solid #e3efe8;color:#4a6355;width:185px">{{ $label }}</td><td style="padding:10px 12px;border-bottom:1px solid #e3efe8;font-weight:600">{!! nl2br(e($value)) !!}</td></tr>
        @endif
      @endforeach
    </table>
    <div style="padding:18px 28px"><a href="{{ url('/panou/cereri/'.$lead->id) }}" style="color:#19764c;font-weight:bold">{{ trans('mail.open_in_panel', [], 'ro') }}</a></div>
  </div>
</div>
