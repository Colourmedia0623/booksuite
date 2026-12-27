@php
  use App\Models\MenuItem;
  use App\Models\MenuPrint;
  $papers = ['A4' => [210, 297], 'A5' => [148, 210], 'A3' => [297, 420], 'DL' => [99, 210], 'Letter' => [216, 279]];
  [$pw, $ph] = $papers[$d['paper']];
  if ($d['landscape']) { [$pw, $ph] = [$ph, $pw]; }
  $scale = $d['size'] / 100 * ($pw < 150 ? .82 : ($pw > 280 ? 1.25 : 1));
  $money = fn ($p) => $p === null ? '' : ($d['show_currency'] ? \App\Support\Region::money((int) $p) : preg_replace('/[.,]00$/', '', number_format($p / 100, 2, \App\Support\Region::of()['money'][1], \App\Support\Region::of()['money'][2])));
  $used = collect($pages)->flatMap(fn ($pg) => $pg['secs'])->flatMap(fn ($s) => $s->items->flatMap(fn ($i) => $i->dietary ?? []))->unique();
  $orn = ['ornament' => '❦', 'leaf' => '❧', 'wave' => '〰', 'dot' => '•'][$d['rule']] ?? null;
  $caps = in_array($d['case'], ['upper', 'wide'], true);
  $ts = $d['title_style']; $big = $d['word'] !== '' ? $d['word'] : $d['title'];
  $fontLink = MenuPrint::fontLink([$d['head'], $d['body'], $d['display']]);
@endphp
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex">
<title>{{ $p->name }}</title>
@if ($fontLink)<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="{{ $fontLink }}">@endif
<style>
  @page { size: {{ $pw }}mm {{ $ph }}mm; margin: 0; }
  :root { --bg: {{ $d['bg'] }}; --ink: {{ $d['ink'] }}; --accent: {{ $d['accent'] }}; --head: {!! MenuPrint::FONTS[$d['head']][1] !!}; --body: {!! MenuPrint::FONTS[$d['body']][1] !!}; --display: {!! MenuPrint::FONTS[$d['display']][1] !!}; --s0: {{ $scale }}; --dx: {{ $d['deco_x'] }}mm; --dy: {{ $d['deco_y'] }}mm; --ds: {{ $d['deco_size'] / 100 }}; --room: {{ $d['room'] }}%; --s: {{ $scale }}; }
  * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  html, body { margin: 0; background: #888; }
  .sheet { width: {{ $pw }}mm; min-height: {{ $ph }}mm; margin: 12px auto; background: var(--bg); color: var(--ink); font-family: var(--body); font-size: calc(10.5pt * var(--s)); line-height: 1.38; padding: {{ $pw < 150 ? 10 : 15 }}mm; position: relative; box-shadow: 0 4px 24px rgba(0,0,0,.3); }
  @media print { html, body { background: var(--bg); } .sheet { margin: 0; box-shadow: none; } .noprint { display: none !important; } }
  .frame-line .sheet::before, .frame-double .sheet::before, .frame-double .sheet::after { content: ""; position: absolute; pointer-events: none; border: 1.2pt solid var(--accent); inset: 6mm; }
  .frame-double .sheet::after { inset: 7.5mm; border-width: .5pt; }
  header { text-align: {{ $d['align'] === 'center' ? 'center' : 'left' }}; margin-bottom: calc(9mm * var(--s)); }
  h1 { font-family: var(--head); font-weight: 700; font-size: calc(30pt * var(--s)); margin: 0; line-height: 1.1; color: var(--ink); letter-spacing: {{ $d['case'] === 'wide' ? '.2em' : ($d['case'] === 'upper' ? '.08em' : '0') }}; text-transform: {{ $caps ? 'uppercase' : 'none' }}; font-variant: {{ $d['case'] === 'small' ? 'small-caps' : 'normal' }}; }
  .sub { font-family: var(--head); color: var(--accent); font-size: calc(13pt * var(--s)); margin-top: 2mm; letter-spacing: .12em; text-transform: uppercase; }
  .intro { max-width: 140mm; margin: 4mm {{ $d['align'] === 'center' ? 'auto' : '0' }} 0; font-style: italic; }
  .cols { display: grid; grid-template-columns: repeat({{ $d['columns'] }}, minmax(0, 1fr)); gap: 0 calc(10mm * var(--s)); align-items: start; }
  section { margin-bottom: calc(7mm * var(--s)); }
  h2, .orn, .snote { break-after: avoid; }
  .sheet.fitted { height: {{ $ph }}mm; min-height: 0; overflow: hidden; }
  @media print {
    /* Grids don't split across pages in every browser; floated columns do. */
    .cols { display: block; }
    .cols::after { content: ""; display: block; clear: both; }
    .col { float: left; width: calc((100% - {{ $d['columns'] - 1 }} * 10mm * var(--s)) / {{ $d['columns'] }}); margin-right: calc(10mm * var(--s)); }
    .col:last-child { margin-right: 0; }
  }
  h2 { font-family: var(--head); font-size: calc(15pt * var(--s)); color: var(--accent); margin: 0 0 calc(3mm * var(--s)); text-align: {{ $d['align'] === 'center' ? 'center' : 'left' }}; text-transform: {{ $caps ? 'uppercase' : 'none' }}; letter-spacing: {{ $d['case'] === 'wide' ? '.3em' : ($d['case'] === 'upper' ? '.1em' : '0') }}; font-variant: {{ $d['case'] === 'small' ? 'small-caps' : 'normal' }}; font-weight: {{ $d['case'] === 'wide' ? 600 : 700 }}; }
  .rule-line h2 { border-bottom: .8pt solid var(--accent); padding-bottom: 1.5mm; }
  .rule-dash h2 { border-bottom: 1.2pt dashed var(--accent); padding-bottom: 1.5mm; }
  .rule-bar h2 { border-left: 4pt solid var(--accent); padding-left: 3mm; color: var(--ink); }
  .rule-pill h2 { display: inline-block; background: var(--accent); color: #fff; border-radius: 99px; padding: 1mm 4mm; }
  .rule-card section { background: rgba(255,255,255,.75); border-radius: 4mm; padding: 5mm; border-top: 3pt solid var(--accent); }
  .orn { display: block; text-align: center; color: var(--accent); font-size: calc(13pt * var(--s)); margin: -1mm 0 2mm; }
  .snote { font-style: italic; opacity: .8; margin: -1mm 0 3mm; text-align: {{ $d['align'] === 'center' ? 'center' : 'left' }}; }
  .dish { margin-bottom: calc(3.2mm * var(--s)); text-align: {{ $d['align'] === 'center' ? 'center' : 'left' }}; break-inside: avoid; }
  .dl { display: flex; gap: 2mm; align-items: baseline; justify-content: {{ $d['align'] === 'center' && $d['price'] !== 'right' && $d['price'] !== 'dots' ? 'center' : 'flex-start' }}; }
  .dn { font-weight: 700; font-family: var(--head); font-size: 1.06em; }
  .lead { flex: 1 1 auto; border-bottom: 1pt dotted currentColor; opacity: .5; margin-bottom: 1mm; min-width: 6mm; height: 1px; }
  .sp { flex: 1; }
  .pr { font-weight: 700; white-space: nowrap; }
  .pr.after { color: var(--accent); font-weight: 600; }
  .dd { font-size: .92em; opacity: .85; margin-top: .4mm; }
  .tags { font-size: .78em; color: var(--accent); font-weight: 700; letter-spacing: .04em; }
  .alg { font-size: .76em; opacity: .7; }
  .out { text-decoration: line-through; opacity: .5; }
  footer { margin-top: 8mm; text-align: center; font-size: .82em; opacity: .85; }
  .key { display: flex; gap: 4mm; justify-content: center; flex-wrap: wrap; margin-bottom: 2mm; }
  .notice { max-width: 150mm; margin: 0 auto 2mm; }
  /* Title styles */
  .kick { font-family: var(--head); font-size: calc(9pt * var(--s)); letter-spacing: .22em; text-transform: uppercase; opacity: .8; margin-bottom: 1mm; }
  .word { font-family: var(--display); font-weight: 400; line-height: 1; color: var(--ink); }
  .t-script .word { font-size: calc(62pt * var(--s0)); }
  .t-stacked .word2 { font-family: var(--display); font-size: calc(40pt * var(--s0)); line-height: .8; display: block; margin-bottom: calc(-3mm * var(--s0)); {{ $d['align'] === 'center' ? 'margin-left: -36%;' : 'margin-left: 6mm;' }} }
  .t-stacked .word { font-family: var(--head); font-size: calc(40pt * var(--s0)); letter-spacing: .22em; text-transform: uppercase; font-weight: 400; }
  .t-spaced .word { font-family: var(--display); font-size: calc(46pt * var(--s0)); letter-spacing: .38em; text-transform: uppercase; margin-right: -.38em; font-weight: 400; }
  .t-swash { position: relative; }
  .t-swash .word { font-size: calc(78pt * var(--s0)); position: relative; z-index: 1; }
  .t-swash svg { position: absolute; left: -15mm; right: -15mm; top: calc(22mm * var(--s0)); width: calc(100% + 30mm); height: calc(16mm * var(--s0)); }
  .t-festive .word { font-family: var(--head); font-size: calc(46pt * var(--s0)); text-transform: uppercase; letter-spacing: .04em; font-weight: 400; }
  .t-festive .word2 { font-family: var(--display); font-size: calc(44pt * var(--s0)); color: var(--accent); display: block; line-height: .9; margin-top: calc(-1.5mm * var(--s0)); }
  .t-side header { text-align: right; }
  .side-word { position: absolute; left: 6mm; top: 0; bottom: 0; display: flex; align-items: center; justify-content: center; width: 34mm; pointer-events: none; }
  .side-word span { font-family: var(--display); font-size: calc(110pt * var(--s0)); line-height: 1; writing-mode: vertical-rl; transform: rotate(180deg); color: var(--ink); }
  .t-side .sheet-in { margin-left: 34mm; }
  .sub-x { font-family: var(--head); font-size: calc(10pt * var(--s)); letter-spacing: .2em; text-transform: uppercase; color: var(--accent); margin-top: 2mm; }
  /* Headings: short centred line, or dots either side */
  .rule-short section::after { content: ""; display: block; width: 22mm; border-bottom: .6pt solid var(--accent); margin: calc(5mm * var(--s)) {{ $d['align'] === 'center' ? 'auto' : '0' }} 0; }
  .rule-short .col section:last-child::after { display: none; }
  .rule-bullets h2::before, .rule-bullets h2::after { content: "•"; margin: 0 .6em; font-weight: 400; }
  .dish-upper .dn { text-transform: uppercase; letter-spacing: .12em; font-size: .92em; font-weight: 600; }
  .dish-upper .dd { font-style: italic; }
  /* Drawings sit behind the words */
  .sheet-in { position: relative; z-index: 1; }
  .deco { position: absolute; pointer-events: none; z-index: 0; }
  .deco-full { inset: 0; width: 100%; height: 100%; }
  .deco-sprig { top: 6mm; right: 6mm; width: 30%; max-width: 64mm; }
  .deco-leaf { display: block; position: static; width: 26mm; margin: 0 auto 3mm; }
  .deco-cutlery { display: block; position: static; width: 20mm; margin: 6mm auto 2mm; }
  .deco-tree { right: 2mm; top: 10%; width: 44%; height: 82%; }
  .deco-leaves-tl { top: 0; left: 0; width: 42%; max-width: 90mm; }
  .deco-leaves-br { bottom: 0; right: 0; width: 38%; max-width: 80mm; }
  .sheet-in { width: var(--room); }
  .deco-layer { position: absolute; inset: 0; pointer-events: none; transform: translate(var(--dx), var(--dy)) scale(var(--ds)); transform-origin: 50% 50%; }
  .has-tree .deco-layer { transform-origin: 100% 55%; } .has-sprig .deco-layer { transform-origin: 100% 0; }
  .deco-inline { transform: translate(var(--dx), var(--dy)) scale(var(--ds)); }
  .live-edit [data-deco] svg * { pointer-events: visiblePainted; cursor: move; }
  .live-edit [data-deco] .deco-art { pointer-events: auto; cursor: move; }
  .deco-art { display: block; object-fit: contain; }
  .deco-art-tr { top: 0; right: 0; width: 42%; } .deco-art-tl { top: 0; left: 0; width: 42%; }
  .deco-art-br { bottom: 0; right: 0; width: 42%; } .deco-art-bl { bottom: 0; left: 0; width: 42%; }
  .deco-art-side { top: 0; right: 0; height: 100%; width: 40%; object-fit: cover; object-position: left center; }
  .deco-art-top { top: 0; left: 0; width: 100%; height: 32%; object-fit: cover; }
  .deco-art-full { inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: .16; }
  .has-image.art-top .sheet-in { padding-top: 32%; }
  .has-image.art-tr header, .has-image.art-tl header { min-height: 40mm; }
  .live-edit [data-deco].dragging svg * { cursor: grabbing; }
  .has-sprig header, .has-sprig .cols { margin-right: 0; }
  .has-sprig header { padding-right: 30%; min-height: 58mm; }
  .has-leaves .sheet-in { padding: 18mm 8mm 22mm; }
  /* Front and back */
  @media print { .sheet + .sheet { break-before: page; } }
  .side-tag { display: block; text-align: center; font: 600 12px system-ui, sans-serif; color: #eee; margin: 14px 0 -6px; }
  .cover-text { max-width: 120mm; margin: calc(14mm * var(--s)) {{ $d['align'] === 'center' ? 'auto' : '0' }} 0; font-size: 1.12em; line-height: 1.6; text-align: {{ $d['align'] === 'center' ? 'center' : 'left' }}; }
  .sheet-cover .sheet-in { min-height: calc({{ $ph }}mm - {{ $pw < 150 ? 20 : 30 }}mm); display: flex; flex-direction: column; justify-content: center; }
  .sheet-cover footer { margin-top: auto; padding-top: 10mm; }
  .bar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; align-items: center; padding: 10px; background: #2b2f27; color: #fff; font: 14px system-ui, sans-serif; }
  .bar button, .bar a { background: #5f6d52; color: #fff; border: 0; border-radius: 8px; padding: 8px 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
</style>
</head>
<body class="{{ $live && empty($shared) ? 'live-edit' : '' }} frame-{{ $d['frame'] }} rule-{{ $d['rule'] }} t-{{ $ts }} {{ $d['dishcase'] === 'upper' ? 'dish-upper' : '' }} {{ $d['deco'] !== 'none' ? 'has-' . $d['deco'] : '' }} {{ $d['deco'] === 'image' ? 'art-' . $d['art_place'] : '' }}">
@if (! empty($shared))
  <div class="bar noprint"><button onclick="window.print()">{{ __('Print or save as PDF') }}</button><span>{{ __(':v1: :v2 paper, margins “None”, background graphics on.', ['v1' => ($r->name), 'v2' => ($d['paper'])]) }}@if (count($pages) > 1) {{ __('Both sides, flipping on the :v1 edge.', ['v1' => ($d['landscape'] ? 'short' : 'long')]) }}@endif</span></div>
@endif
@unless ($live)
  <div class="bar noprint"><a href="{{ route('app.menu.prints.edit', [$r, $p]) }}">{{ __('← Edit design') }}</a><button onclick="window.print()">{{ __('Print or save as PDF') }}</button><span>{{ __('Set your printer to “:v1”, margins “None”, and turn on background graphics.', ['v1' => ($d['paper'])]) }}@if (count($pages) > 1) {{ __('Print on both sides, flipping on the :v1 edge.', ['v1' => ($d['landscape'] ? 'short' : 'long')]) }}@endif</span></div>
@endunless
@foreach ($pages as $pg)
  @if (count($pages) > 1)<span class="side-tag noprint">{{ $pg['side'] === 'front' ? __('Front') : __('Back') }}</span>@endif
  @include('app.partials.menu-print-sheet')
@endforeach
<script>
(function () {
  var fit = @json((bool) ($d['fit'] ?? true));
  var pageH = {{ $ph }} * 96 / 25.4, base = {{ $scale }};
  // Each side fits its own page: a long front doesn't make a short back tiny.
  function shrink() {
    if (!fit) { return; }
    document.querySelectorAll('.sheet').forEach(function (sheet) {
      sheet.classList.remove('fitted');
      var s = base;
      sheet.style.setProperty('--s', s);
      while (sheet.scrollHeight > pageH + 1 && s > base * 0.42) { s -= 0.02; sheet.style.setProperty('--s', s.toFixed(3)); }
      if (sheet.scrollHeight <= pageH + 1) { sheet.classList.add('fitted'); }
      else { sheet.style.setProperty('--s', base); }
    });
  }
  var ready = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
  ready.then(shrink).then(function () {
    @if (request()->query('autoprint')) setTimeout(function () { window.print(); }, 300); @endif
  });
  window.addEventListener('beforeprint', shrink);
  // In the editor's preview: drag the drawing to move it. The editor saves where it ends up.
  if (document.body.classList.contains('live-edit') && window.parent !== window) {
    var root = document.documentElement, mm = 25.4 / 96, dx = {{ $d['deco_x'] }}, dy = {{ $d['deco_y'] }};
    document.querySelectorAll('[data-deco]').forEach(function (el) {
      el.addEventListener('pointerdown', function (e) {
        var sx = e.clientX, sy = e.clientY, ox = dx, oy = dy;
        el.classList.add('dragging'); e.preventDefault();
        function mv(ev) { dx = Math.round(ox + (ev.clientX - sx) * mm); dy = Math.round(oy + (ev.clientY - sy) * mm); root.style.setProperty('--dx', dx + 'mm'); root.style.setProperty('--dy', dy + 'mm'); }
        function up() { el.classList.remove('dragging'); window.removeEventListener('pointermove', mv); window.removeEventListener('pointerup', up); window.parent.postMessage({ bsDeco: true, x: dx, y: dy }, location.origin); }
        window.addEventListener('pointermove', mv); window.addEventListener('pointerup', up);
      });
    });
  }
})();
</script>
</body>
</html>
