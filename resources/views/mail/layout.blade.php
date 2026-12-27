@php
  $isR = isset($r) && $r instanceof \App\Models\Restaurant;
  $D = $isR ? $r->emailDesign() : null;
@endphp
@if (! $D)
<!doctype html>
<html><body style="margin:0;background:#faf6f2;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#2b2f27">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#faf6f2;padding:28px 12px"><tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;overflow:hidden">
<tr><td style="background:{{ $brand ?? '#5f6d52' }};padding:22px 28px;color:{{ $brandInk ?? '#ffffff' }};font-size:20px;font-weight:800">{{ $heading }}</td></tr>
<tr><td style="padding:26px 28px;font-size:15px;line-height:1.6">@yield('body')</td></tr>
</table>
<p style="font-size:12px;color:#8e9283;margin:16px 0 0">{{ __('Sent by BookSuite on behalf of :v1.', ['v1' => ($sender ?? 'your restaurant')]) }}</p>
</td></tr></table>
</body></html>
@else
@php
  $s = $D['style'];
  $bar = $s['layout'] === 'bar';
  $centred = $s['layout'] !== 'bar';
  $hf = e($s['headFont']); $bf = e($s['bodyFont']);
  $rad = (int) $s['radius'];
  $frame = $s['layout'] === 'boxed' ? 'border:3px solid ' . $s['accent'] . ';' : '';
  $headBg = $bar ? 'background:' . $s['accent'] . ';color:' . $s['accentInk'] . ';' : '';
  $outerMuted = \App\Support\DesignKit::mix($s['bgInk'], $s['bg'], 0.55);
@endphp
<!doctype html>
<html><head><meta name="viewport" content="width=device-width"><meta name="color-scheme" content="light only"></head>
<body style="margin:0;background:{{ $s['bg'] }};font-family:{{ $bf }};color:{{ $s['ink'] }}">
<table width="100%" cellpadding="0" cellspacing="0" style="background:{{ $s['bg'] }};padding:28px 12px"><tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:{{ $s['panel'] }};border-radius:{{ $rad }}px;overflow:hidden;{{ $frame }}">
@foreach ($D['blocks'] as $blk)
  @continue(! $blk['on'])
  @switch($blk['type'])
    @case('logo')
      @if ($D['logo'])<tr><td align="{{ $centred ? 'center' : 'left' }}" style="{{ $headBg }}padding:22px 28px 4px"><img src="{{ $D['logo'] }}" alt="{{ $r->name }}" style="max-height:64px;max-width:220px;display:inline-block"></td></tr>@endif
      @break
    @case('name')
      <tr><td align="{{ $centred ? 'center' : 'left' }}" style="{{ $headBg }}padding:18px 28px;font-family:{{ $hf }};font-size:{{ $centred ? 26 : 22 }}px;font-weight:800;{{ $bar ? '' : 'color:' . $s['accent'] . ';' }}">{{ $r->name }}</td></tr>
      @if ($centred)<tr><td align="center" style="padding:0 28px"><div style="height:2px;width:56px;background:{{ $s['accent'] }}"></div></td></tr>@endif
      @break
    @case('photo')
      @if ($D['photo'])<tr><td style="padding:0;line-height:0"><img src="{{ $D['photo'] }}" alt="" width="560" style="width:100%;max-width:560px;height:auto;display:block"></td></tr>@endif
      @break
    @case('message')
      <tr><td style="padding:24px 28px;font-size:15px;line-height:1.6;color:{{ $s['ink'] }};font-family:{{ $bf }}">@yield('body')</td></tr>
      @break
    @case('contact')
      @php $addr = collect([$r->address, $r->town, $r->postcode])->filter()->implode(', '); @endphp
      @if ($addr || $r->phone)<tr><td align="{{ $centred ? 'center' : 'left' }}" style="padding:4px 28px 20px;font-size:13px;color:{{ $s['muted'] }};border-top:1px solid {{ $s['line'] }}"><div style="padding-top:14px">{{ $addr }}@if ($r->phone)<br>{{ $r->phone }}@endif</div></td></tr>@endif
      @break
    @case('website')
      <tr><td align="{{ $centred ? 'center' : 'left' }}" style="padding:0 28px 22px"><a href="{{ $r->publicUrl() }}" style="{{ $r->emailButton() }}">{{ __('Book a table') }}</a></td></tr>
      @break
    @case('note')
      @if (trim((string) $blk['text']) !== '')<tr><td align="{{ $centred ? 'center' : 'left' }}" style="padding:0 28px 18px;font-size:14px;line-height:1.55;color:{{ $s['ink'] }}">{!! nl2br(e($blk['text'])) !!}</td></tr>@endif
      @break
  @endswitch
@endforeach
</table>
<p style="font-size:12px;color:{{ $outerMuted }};margin:16px 0 0;max-width:560px">{{ $r->legalLine() }}@if ($r->privacyUrl()) · <a href="{{ $r->privacyUrl() }}" style="color:{{ $outerMuted }}">{{ __('Privacy notice') }}</a>@endif @if (! empty($unsubscribe)) · <a href="{{ $unsubscribe }}" style="color:{{ $outerMuted }}">{{ __('Unsubscribe from news and offers') }}</a>@endif</p>
<p style="font-size:12px;color:{{ $outerMuted }};margin:8px 0 0">{{ __('Sent by BookSuite on behalf of :v1.', ['v1' => ($sender ?? $r->name)]) }}</p>
</td></tr></table>
</body></html>
@endif
