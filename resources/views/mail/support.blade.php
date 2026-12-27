@php
  // BookSuite support emails: received (to the person), staff (new request), staff-reply (they replied), answered (our reply).
  $last = collect((array) $s->replies)->last();
  [$heading, $intro] = match ($kind) {
      'received' => [__('We’ve got your request'), __('Thanks, ') . $s->name . __('. We’ll reply by email. You can follow your request and add more details at the link below.')],
      'answered' => [__('We’ve replied to your request'), ''],
      'staff' => [($s->priority === 'critical' ? 'BUSINESS CRITICAL: ' : '') . 'New support request', $s->name . ' <' . $s->email . '>' . ($s->venue ? ', ' . $s->venue : '')],
      default => [$s->name . ' replied', ''],
  };
  $body = in_array($kind, ['answered', 'staff-reply'], true) ? ($last['text'] ?? '') : $s->message;
  $link = in_array($kind, ['staff', 'staff-reply'], true) ? route('admin.support.show', $s) : $s->url();
@endphp
<!doctype html>
<html><body style="margin:0;background:#faf6f2;font-family:Arial,Helvetica,sans-serif;color:#2b2f27">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf6f2;padding:30px 12px"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px">
  <tr><td style="background:#5f6d52;color:#ffffff;padding:20px 32px;border-radius:14px 14px 0 0;font-weight:bold;font-size:16px">BookSuite support</td></tr>
  <tr><td style="padding:30px 32px">
    <h1 style="margin:0 0 12px;font-size:24px;font-weight:bold">{{ $heading }}</h1>
    @if ($intro)<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ $intro }}</p>@endif
    <p style="margin:0 0 6px;font-size:13px;color:#6f7468">{{ $s->ref }} · {{ \App\Models\SupportRequest::PRIORITIES[$s->priority] ?? '' }}{{ $s->topic ? ' · ' . (\App\Support\SupportArticles::TOPICS[$s->topic][0] ?? '') : '' }}</p>
    <p style="margin:0 0 8px;font-size:16px;font-weight:bold">{{ $s->subject }}</p>
    <div style="background:#faf6f2;border-radius:10px;padding:14px 16px;font-size:15px;line-height:1.6;white-space:pre-line">{{ $body }}</div>
    <p style="margin:24px 0 0"><a href="{{ $link }}" style="display:inline-block;background:#5f6d52;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:999px">{{ in_array($kind, ['staff', 'staff-reply'], true) ? 'Open in admin' : 'See your request' }}</a></p>
  </td></tr>
</table>
<p style="font-size:12px;color:#8e9283;margin:16px 0 0">BookSuite will never ask for your password or card details.</p>
</td></tr></table>
</body></html>
