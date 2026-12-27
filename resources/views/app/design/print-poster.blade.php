@php
  use App\Support\DesignKit;
  $s = $D['style'];
  $purpose = $s['purpose'] ?? 'book';
  $paper = $s['paper'] ?? 'A4';
  $dims = ['A5' => [148, 210], 'A4' => [210, 297], 'A3' => [297, 420]][$paper] ?? [210, 297];
  $scale = $dims[0] / 210;
  $url = DesignKit::purposeUrl($r, $purpose);
  $layout = $s['layout'];
  $photoOn = $D['photo'] && collect($D['blocks'])->contains(fn ($b) => $b['type'] === 'photo' && $b['on']);
@endphp
<!doctype html>
<html lang="en-GB"><head><meta charset="utf-8"><title>{{ __('Poster · :v1', ['v1' => ($r->name)]) }}</title>
<meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  @page { size: {{ $paper }} portrait; margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; background: {{ $preview ? '#e9e7e2' : '#fff' }}; font-family: {!! $s['bodyFont'] !!}; }
  .page { width: {{ $dims[0] }}mm; height: {{ $dims[1] }}mm; margin: {{ $preview ? '16px auto' : '0 auto' }}; background: {{ $s['bg'] }}; color: {{ $s['ink'] }}; position: relative; overflow: hidden; display: flex; flex-direction: column; {{ $preview ? 'box-shadow: 0 4px 24px rgba(0,0,0,.12);' : '' }} }
  .inner { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: {{ 6 * $scale }}mm; padding: {{ 16 * $scale }}mm {{ 18 * $scale }}mm; }
  .framed .inner { margin: {{ 9 * $scale }}mm; border: 3px double {{ $s['accent'] }}; }
  .photo { width: 100%; height: {{ $layout === 'split' ? '50%' : '38%' }}; object-fit: cover; display: block; flex: none; }
  .stack .photo, .band .photo { border-radius: 0 0 {{ $s['radius'] }}px {{ $s['radius'] }}px; }
  h1 { font-family: {!! $s['headFont'] !!}; font-size: {{ 22 * $scale }}mm; line-height: 1.02; margin: 0; color: {{ $layout === 'band' ? $s['accentInk'] : $s['accent'] }}; }
  .band h1 { background: {{ $s['accent'] }}; padding: {{ 6 * $scale }}mm {{ 10 * $scale }}mm; border-radius: {{ $s['radius'] }}px; }
  .text { font-size: {{ 7 * $scale }}mm; line-height: 1.35; max-width: 85%; white-space: pre-line; }
  .cta { font-family: {!! $s['headFont'] !!}; font-weight: 800; font-size: {{ 8 * $scale }}mm; color: {{ $s['ink'] }}; }
  .qr { background: #fff; padding: {{ 4 * $scale }}mm; border-radius: {{ min(16, $s['radius']) }}px; line-height: 0; }
  .qr svg { width: {{ 58 * $scale }}mm; height: auto; display: block; }
  .logo { max-height: {{ 26 * $scale }}mm; max-width: 60%; }
  .addr { font-size: {{ 4.6 * $scale }}mm; color: {{ $s['muted'] }}; }
  .note { font-size: {{ 5.4 * $scale }}mm; white-space: pre-line; }
  .bar { position: sticky; top: 0; background: #1f2420; color: #fff; padding: 10px 16px; font: 14px/1.4 system-ui, sans-serif; display: flex; gap: 12px; align-items: center; z-index: 2; }
  .bar button { font: inherit; padding: 6px 14px; border-radius: 8px; border: 0; cursor: pointer; }
  @media print { .bar { display: none; } body { background: #fff; } .page { margin: 0; box-shadow: none; } }
</style></head>
<body>
@unless ($preview)<div class="bar"><b>{{ __(':v1 poster', ['v1' => ($paper)]) }}</b> {{ __('· The code opens :v1', ['v1' => ($url)]) }} <button onclick="window.print()">{{ __('Print or save as PDF') }}</button></div>@endunless
<div class="page {{ $layout }}">
  @if ($photoOn && in_array($layout, ['stack', 'split', 'band'], true) && (collect($D['blocks'])->firstWhere('on', true)['type'] ?? null) === 'photo')<img class="photo" src="{{ $D['photo'] }}" alt="">@endif
  <div class="inner">
    @foreach ($D['blocks'] as $b)
      @continue(! $b['on'])
      @switch($b['type'])
        @case('logo')@if ($D['logo'])<img class="logo" src="{{ $D['logo'] }}" alt="{{ $r->name }}">@endif @break
        @case('photo')@if ($photoOn && ! ($loop->first && in_array($layout, ['stack', 'split', 'band'], true)))<img class="photo" style="height:auto;max-height:40%;border-radius:{{ $s['radius'] }}px" src="{{ $D['photo'] }}" alt="">@endif @break
        @case('headline')@if (trim((string) $b['text']) !== '')<h1>{{ $b['text'] }}</h1>@endif @break
        @case('text')@if (trim((string) $b['text']) !== '')<div class="text">{{ $b['text'] }}</div>@endif @break
        @case('qr')<div class="qr" data-qr="{{ $url }}"></div>@break
        @case('cta')@if (trim((string) $b['text']) !== '')<div class="cta">{{ $b['text'] }}</div>@endif @break
        @case('address')<div class="addr">{{ $r->name }} · {{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone) · {{ $r->phone }}@endif</div>@break
        @case('note')@if (trim((string) $b['text']) !== '')<div class="note">{{ $b['text'] }}</div>@endif @break
      @endswitch
    @endforeach
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) { b.textContent = b.getAttribute('data-qr'); b.style.fontSize = '10px'; b.style.lineHeight = '1.2'; return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true }); });</script>
</body></html>
