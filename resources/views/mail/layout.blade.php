<!doctype html>
<html><body style="margin:0;background:#f7f6fd;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#14142b">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f7f6fd;padding:28px 12px"><tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;overflow:hidden">
<tr><td style="background:{{ $brand ?? '#6d4aff' }};padding:22px 28px;color:#ffffff;font-size:20px;font-weight:800">{{ $heading }}</td></tr>
<tr><td style="padding:26px 28px;font-size:15px;line-height:1.6">@yield('body')</td></tr>
</table>
<p style="font-size:12px;color:#8a88a3;margin:16px 0 0">Sent by BookSuite on behalf of {{ $sender ?? 'your restaurant' }}.</p>
</td></tr></table>
</body></html>
