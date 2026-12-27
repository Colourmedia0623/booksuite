@php
  use App\Support\DesignKit;
  $s = $D['style'];
  $purpose = $s['purpose'] ?? 'order';
  if ($purpose === 'order' && ! $r->allows('ordering')) { $purpose = 'menu'; }
  $size = $s['size'] ?? 'small';
  $layout = $s['layout'];
  $cards = $tables->isNotEmpty() ? $tables : collect([(object) ['name' => 'Table 1', 'id' => 0]]);
  $url = fn ($t) => $purpose === 'order' && method_exists($t, 'orderUrl') ? $t->orderUrl() : DesignKit::purposeUrl($r, $purpose);
  $cols = $layout === 'slim' ? 3 : ($size === 'large' || $layout === 'tent' ? 1 : 2);
  $rows = $layout === 'slim' ? 2 : 2;
  $cellH = $layout === 'tent' || $size === 'large' ? 148 : 148;
  $cellW = $layout === 'slim' ? 70 : ($cols === 1 ? 210 : 105);
@endphp
<!doctype html>
<html lang="en-GB"><head><meta charset="utf-8"><title>{{ __('Table QR cards · :v1', ['v1' => ($r->name)]) }}</title>
<meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; background: {{ $preview ? '#e9e7e2' : '#fff' }}; font-family: {!! $s['bodyFont'] !!}; color: {{ $s['ink'] }}; }
  .sheet { width: 210mm; min-height: 297mm; margin: {{ $preview ? '16px auto' : '0 auto' }}; background: #fff; display: grid; grid-template-columns: repeat({{ $cols }}, {{ $cellW }}mm); grid-auto-rows: {{ $cellH }}mm; justify-content: center; {{ $preview ? 'box-shadow: 0 4px 24px rgba(0,0,0,.12);' : '' }} page-break-after: always; }
  .cell { display: flex; align-items: center; justify-content: center; padding: 6mm; outline: 1px dashed #c9c6bf; outline-offset: -1px; }
  .card { width: 100%; height: 100%; background: {{ $s['bg'] }}; border-radius: {{ $s['radius'] }}px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2.4mm; text-align: center; padding: 7mm; overflow: hidden; }
  .round .card { width: auto; height: 92%; aspect-ratio: 1; border-radius: 50%; }
  .tent .card { justify-content: flex-start; padding: 0; gap: 0; }
  .tent .half { height: 50%; width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2mm; padding: 6mm; }
  .tent .half.top { transform: rotate(180deg); border-bottom: 1px dashed {{ $s['line'] }}; }
  .card h2 { font-family: {!! $s['headFont'] !!}; margin: 0; font-size: {{ $size === 'large' ? '30px' : '20px' }}; color: {{ $s['bg'] === $s['accent'] ? $s['ink'] : $s['accent'] }}; line-height: 1.1; }
  .tbl { font-family: {!! $s['headFont'] !!}; font-weight: 800; font-size: {{ $size === 'large' ? '38px' : '26px' }}; line-height: 1; color: {{ $s['ink'] }}; }
  .cta { font-weight: 800; font-size: {{ $size === 'large' ? '22px' : '15px' }}; letter-spacing: .02em; color: {{ $s['ink'] }}; }
  .note { font-size: {{ $size === 'large' ? '14px' : '11px' }}; color: {{ $s['muted'] }}; white-space: pre-line; }
  .qr { background: {{ $s['panel'] }}; padding: 3mm; border-radius: {{ min(12, $s['radius']) }}px; line-height: 0; }
  .qr svg { width: {{ $size === 'large' ? '62mm' : ($layout === 'slim' ? '44mm' : '40mm') }}; height: auto; display: block; }
  .round .qr svg { width: 34mm; }
  .logo { max-height: {{ $size === 'large' ? '22mm' : '13mm' }}; max-width: 70%; }
  .bar { position: sticky; top: 0; background: #1f2420; color: #fff; padding: 10px 16px; font: 14px/1.4 system-ui, sans-serif; display: flex; gap: 12px; align-items: center; }
  .bar button { font: inherit; padding: 6px 14px; border-radius: 8px; border: 0; cursor: pointer; }
  @media print { .bar { display: none; } body { background: #fff; } .sheet { margin: 0; box-shadow: none; } .cell { outline: 1px dashed #ddd; } }
</style></head>
<body class="{{ $layout }}">
@unless ($preview)<div class="bar"><b>{{ $cards->count() }} {{ $cards->count() === 1 ? 'card' : 'cards' }}</b> {{ __('· Print on thick paper or card, then cut along the dashed lines:v1.', ['v1' => ($layout === 'tent' ? ' and fold in the middle' : '')]) }} <button onclick="window.print()">{{ __('Print') }}</button></div>@endunless
@php $perPage = $cols * $rows; @endphp
@foreach ($cards->chunk($perPage) as $page)
  <div class="sheet">
    @foreach ($page as $t)
      @php
        $inner = function () use ($D, $r, $t, $url) {
            $out = '';
            foreach ($D['blocks'] as $b) {
                if (! $b['on']) { continue; }
                $out .= match ($b['type']) {
                    'logo' => $D['logo'] ? '<img class="logo" src="' . e($D['logo']) . '" alt="">' : '',
                    'name' => '<h2>' . e($r->name) . '</h2>',
                    'table' => '<div class="tbl">' . e($t->name) . '</div>',
                    'qr' => '<div class="qr" data-qr="' . e($url($t)) . '"></div>',
                    'cta' => trim((string) $b['text']) !== '' ? '<div class="cta">' . e($b['text']) . '</div>' : '',
                    'note' => trim((string) $b['text']) !== '' ? '<div class="note">' . e($b['text']) . '</div>' : '',
                    default => '',
                };
            }
            return $out;
        };
      @endphp
      <div class="cell"><div class="card">
        @if ($layout === 'tent')<div class="half top">{!! $inner() !!}</div><div class="half">{!! $inner() !!}</div>@else{!! $inner() !!}@endif
      </div></div>
    @endforeach
  </div>
@endforeach
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) { b.textContent = b.getAttribute('data-qr'); b.style.fontSize = '9px'; b.style.lineHeight = '1.2'; return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true }); var svg = b.querySelector('svg'); if (svg) { svg.querySelectorAll('path, rect').forEach(function (p) { if (p.getAttribute('fill') === '#000000' || p.getAttribute('fill') === 'black') { p.setAttribute('fill', @json($s['panel'] === '#ffffff' || \App\Models\Restaurant::luminance($s['panel']) > 0.5 ? '#111111' : '#ffffff')); } }); } });</script>
</body></html>
