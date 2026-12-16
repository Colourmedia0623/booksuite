@php
  use App\Models\MenuItem;
  use App\Models\MenuPrint;
  $papers = ['A4' => [210, 297], 'A5' => [148, 210], 'A3' => [297, 420], 'DL' => [99, 210], 'Letter' => [216, 279]];
  [$pw, $ph] = $papers[$d['paper']];
  if ($d['landscape']) { [$pw, $ph] = [$ph, $pw]; }
  $scale = $d['size'] / 100 * ($pw < 150 ? .82 : ($pw > 280 ? 1.25 : 1));
  $money = fn ($p) => $p === null ? '' : ($d['show_currency'] ? \App\Support\Region::money((int) $p) : preg_replace('/[.,]00$/', '', number_format($p / 100, 2, \App\Support\Region::of()['money'][1], \App\Support\Region::of()['money'][2])));
  $used = $sections->flatMap(fn ($s) => $s->items->flatMap(fn ($i) => $i->dietary ?? []))->unique();
  // Share the sections between the columns, keeping each column about the same length.
  $cols = array_fill(0, $d['columns'], []); $weight = array_fill(0, $d['columns'], 0);
  foreach ($sections as $sec) { $i = array_keys($weight, min($weight))[0]; $cols[$i][] = $sec; $weight[$i] += 2 + $sec->items->count() * ($d['show_desc'] ? 1.6 : 1); }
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
  :root { --bg: {{ $d['bg'] }}; --ink: {{ $d['ink'] }}; --accent: {{ $d['accent'] }}; --head: {!! MenuPrint::FONTS[$d['head']][1] !!}; --body: {!! MenuPrint::FONTS[$d['body']][1] !!}; --display: {!! MenuPrint::FONTS[$d['display']][1] !!}; --s0: {{ $scale }}; --s: {{ $scale }}; }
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
  .has-tree .sheet-in { width: 58%; }
  .has-sprig header, .has-sprig .cols { margin-right: 0; }
  .has-sprig header { padding-right: 30%; min-height: 58mm; }
  .has-leaves .sheet-in { padding: 18mm 8mm 22mm; }
  .bar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; align-items: center; padding: 10px; background: #2b2f27; color: #fff; font: 14px system-ui, sans-serif; }
  .bar button, .bar a { background: #5f6d52; color: #fff; border: 0; border-radius: 8px; padding: 8px 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
</style>
</head>
<body class="frame-{{ $d['frame'] }} rule-{{ $d['rule'] }} t-{{ $ts }} {{ $d['dishcase'] === 'upper' ? 'dish-upper' : '' }} {{ $d['deco'] !== 'none' ? 'has-' . $d['deco'] : '' }}">
@if (! empty($shared))
  <div class="bar noprint"><button onclick="window.print()">Print or save as PDF</button><span>{{ $r->name }}: {{ $d['paper'] }} paper, margins “None”, background graphics on.</span></div>
@endif
@unless ($live)
  <div class="bar noprint"><a href="{{ route('app.menu.prints.edit', [$r, $p]) }}">← Edit design</a><button onclick="window.print()">Print or save as PDF</button><span>Set your printer to “{{ $d['paper'] }}”, margins “None”, and turn on background graphics.</span></div>
@endunless
<div class="sheet">
  @unless (in_array($d['deco'], ['leaf', 'cutlery'], true))@include('partials.menu-print-deco')@endunless
  @if ($ts === 'side')<div class="side-word"><span>{{ $big }}</span></div>@endif
  <div class="sheet-in">
  <header>
    @if ($d['deco'] === 'leaf')@include('partials.menu-print-deco')@endif
    @switch($ts)
      @case('script')
        @if ($d['word'] !== '' && $d['title'])<div class="kick">{{ $d['title'] }}</div>@endif
        <div class="word">{{ $big }}</div>
        @if ($d['subtitle'])<div class="sub-x">{{ $d['subtitle'] }}</div>@endif
        @break
      @case('stacked')
        @if ($d['word2'] !== '')<span class="word2">{{ $d['word2'] }}</span>@endif
        <div class="word">{{ $big }}</div>
        @if ($d['title'] && $d['word'] !== '')<div class="sub-x">{{ $d['title'] }}</div>@endif
        @break
      @case('spaced')
        @if ($d['title'] && $d['word'] !== '')<div class="kick">{{ $d['title'] }}</div>@endif
        <div class="word">{{ $big }}</div>
        @if ($d['subtitle'])<div class="sub-x">{{ $d['subtitle'] }}</div>@endif
        @break
      @case('swash')
        <svg viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 44C60 46 110 40 150 30C190 20 210 36 240 40C290 46 330 30 400 12" fill="none" stroke="{{ $d['ink'] }}" stroke-width="1.1" stroke-linecap="round"/></svg>
        <div class="word">{{ $big }}</div>
        @if ($d['title'] && $d['word'] !== '')<div class="sub-x" style="margin-top:6mm">{{ $d['title'] }}</div>@endif
        @break
      @case('festive')
        <div class="word">{{ $big }}</div>
        @if ($d['word2'] !== '')<span class="word2">{{ $d['word2'] }}</span>@endif
        @if ($d['title'] && $d['word'] !== '')<div class="sub-x">{{ $d['title'] }}</div>@endif
        @break
      @case('side')
        <h1 style="font-size:calc(16pt * var(--s))">{{ $d['title'] }}</h1>
        @if ($d['subtitle'])<div class="sub">{{ $d['subtitle'] }}</div>@endif
        @break
      @default
        <h1>{{ $d['title'] }}</h1>
        @if ($d['subtitle'])<div class="sub">{{ $d['subtitle'] }}</div>@endif
    @endswitch
    @if ($menu && $menu->is_set && $menu->set_price_pence && $d['show_prices'])<div class="sub">{{ $money($menu->set_price_pence) }} per person</div>@endif
    @if ($d['intro'])<p class="intro">{{ $d['intro'] }}</p>@endif
  </header>
  <div class="cols">
    @if ($sections->isEmpty())<p>This menu has no dishes yet. Add them in Menu.</p>@endif
    @foreach ($cols as $colSections)
    <div class="col">
    @foreach ($colSections as $sec)
      <section>
        <h2>{{ $sec->name }}</h2>
        @if ($orn)<span class="orn">{{ $orn }}</span>@endif
        @if ($sec->note)<p class="snote">{{ $sec->note }}</p>@endif
        @foreach ($sec->items as $it)
          @continue(! $it->available && ! $d['show_soldout'])
          @php $price = $d['show_prices'] && $it->price_pence !== null ? ($menu->is_set ? ($it->price_pence ? '+' . $money($it->price_pence) : '') : $money($it->price_pence)) : ''; @endphp
          <div class="dish">
            <div class="dl">
              <span class="dn {{ $it->available ? '' : 'out' }}">{{ $it->name }}</span>
              @if ($d['show_diet'] && $it->dietary)<span class="tags">{{ collect($it->dietary)->map(fn ($k) => MenuItem::DIETARY[$k][0] ?? '')->implode(' ') }}</span>@endif
              @if ($price !== '')
                @if ($d['price'] === 'dots')<span class="lead"></span><span class="pr">{{ $price }}</span>
                @elseif ($d['price'] === 'right')<span class="sp"></span><span class="pr">{{ $price }}</span>
                @else<span class="pr after">{{ $price }}</span>@endif
              @endif
            </div>
            @if ($d['show_desc'] && $it->description)<div class="dd">{{ $it->description }}</div>@endif
            @if (($d['show_allergens'] && $it->allergens) || ($d['show_kcal'] && $it->kcal))<div class="alg">@if ($d['show_allergens'] && $it->allergens)Contains: {{ collect($it->allergens)->map(fn ($a) => strtolower(MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') }}@endif @if ($d['show_kcal'] && $it->kcal) · {{ $it->kcal }} kcal @endif</div>@endif
          </div>
        @endforeach
      </section>
    @endforeach
    </div>
    @endforeach
  </div>
  <footer>
    @if ($d['show_diet'] && $used->isNotEmpty())<div class="key">@foreach ($used as $k)<span><b>{{ MenuItem::DIETARY[$k][0] ?? '' }}</b> {{ MenuItem::DIETARY[$k][1] ?? '' }}</span>@endforeach</div>@endif
    @if ($d['show_notice'])<p class="notice">Please tell us about any allergies before you order. Information on the 14 major allergens in each dish is available on request.@if ($menu && $menu->sections->flatMap->items->contains(fn ($i) => $i->kcal)) Adults need around 2000 kcal a day.@endif</p>@endif
    @if ($d['footer'])<div>{{ $d['footer'] }}</div>@endif
    @if ($d['deco'] === 'cutlery')@include('partials.menu-print-deco')@endif
  </footer>
  </div>
</div>
<script>
(function () {
  var fit = @json((bool) ($d['fit'] ?? true)), sheet = document.querySelector('.sheet'), root = document.documentElement;
  var pageH = {{ $ph }} * 96 / 25.4, base = {{ $scale }};
  function shrink() {
    if (!fit || !sheet) { return; }
    sheet.classList.remove('fitted');
    var s = base;
    root.style.setProperty('--s', s);
    while (sheet.scrollHeight > pageH + 1 && s > base * 0.42) { s -= 0.02; root.style.setProperty('--s', s.toFixed(3)); }
    if (sheet.scrollHeight <= pageH + 1) { sheet.classList.add('fitted'); }
    else { root.style.setProperty('--s', base); }
  }
  var ready = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
  ready.then(shrink).then(function () {
    @if (request()->query('autoprint')) setTimeout(function () { window.print(); }, 300); @endif
  });
  window.addEventListener('beforeprint', shrink);
})();
</script>
</body>
</html>
