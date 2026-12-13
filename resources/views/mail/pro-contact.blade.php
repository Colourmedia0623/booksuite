{{-- Footer block of the guest emails: name, address, phone, email, directions. Needs $r, $S; optional $directions. --}}
@php $addr = collect([$r->address, $r->town, $r->postcode])->filter()->implode(', '); @endphp
<tr><td style="padding:26px 40px 30px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid {{ $S['line'] }}"><tr><td style="padding-top:20px;font-size:14px;line-height:1.6;color:{{ $S['ink'] }}">
    <div style="font-weight:700;margin-bottom:4px">{{ $r->name }}</div>
    @if ($addr)<div style="color:{{ $S['muted'] }}">{{ $addr }}</div>@endif
    @if ($r->phone || $r->email)<div style="color:{{ $S['muted'] }}">@if ($r->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}" style="color:{{ $S['muted'] }};text-decoration:none">{{ $r->phone }}</a>@endif @if ($r->phone && $r->email) · @endif @if ($r->email)<a href="mailto:{{ $r->email }}" style="color:{{ $S['muted'] }};text-decoration:none">{{ $r->email }}</a>@endif</div>@endif
    @if ($addr && ($directions ?? false))<div style="margin-top:8px"><a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($r->name . ', ' . $addr) }}" style="color:{{ $S['accent'] }};font-weight:600;text-decoration:none">Get directions →</a></div>@endif
  </td></tr></table>
</td></tr>
