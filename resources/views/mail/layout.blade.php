<!doctype html>
<html><body style="margin:0;background:#faf6f2;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#2b2f27">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#faf6f2;padding:28px 12px"><tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;overflow:hidden">
<tr><td style="background:{{ $brand ?? '#5f6d52' }};padding:22px 28px;color:{{ $brandInk ?? '#ffffff' }};font-size:20px;font-weight:800">{{ $heading }}</td></tr>
<tr><td style="padding:26px 28px;font-size:15px;line-height:1.6">@yield('body')</td></tr>
</table>
@if (isset($r) && $r instanceof \App\Models\Restaurant)
<p style="font-size:12px;color:#8e9283;margin:16px 0 0;max-width:560px">{{ $r->legalLine() }}@if ($r->privacyUrl()) · <a href="{{ $r->privacyUrl() }}" style="color:#8e9283">Privacy notice</a>@endif @if (! empty($unsubscribe)) · <a href="{{ $unsubscribe }}" style="color:#8e9283">Unsubscribe from news and offers</a>@endif</p>
@endif
<p style="font-size:12px;color:#8e9283;margin:16px 0 0">Sent by BookSuite on behalf of {{ $sender ?? 'your restaurant' }}.</p>
</td></tr></table>
</body></html>
