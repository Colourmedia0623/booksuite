<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __(':v1 cards · :v2', ['v1' => ($x['name']), 'v2' => ($restaurant->name)]) }}</title>
<style>
  @page { size: A4; margin: 12mm 10mm; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #2b2f27; background: #eeeae4; }
  .bar { position: sticky; top: 0; display: flex; gap: 12px; align-items: center; padding: 12px 18px; background: #2b2f27; color: #fff; font-size: 14px; }
  .bar button { border: 0; border-radius: 999px; padding: 9px 18px; font: inherit; font-weight: 700; background: #fff; color: #2b2f27; cursor: pointer; }
  .sheet { display: grid; grid-template-columns: repeat(2, 85.6mm); gap: 6mm 8mm; justify-content: center; padding: 10mm 0; }
  .lc { width: 85.6mm; height: 54mm; border-radius: 3.5mm; background: #fff; border: .3mm dashed #b9b0a5; padding: 4mm 4.5mm; display: grid; grid-template-columns: 1fr 19mm; grid-template-rows: auto 1fr auto; gap: 1.5mm 3mm; overflow: hidden; break-inside: avoid; }
  .lc-top { grid-column: 1; }
  .lc-top b { display: block; font-size: 11pt; line-height: 1.15; }
  .lc-top span { display: block; font-size: 7pt; color: #6f7468; margin-top: .6mm; text-transform: uppercase; letter-spacing: .08em; }
  .lc-qr { grid-column: 2; grid-row: 1 / span 2; align-self: start; }
  .lc-qr svg { width: 19mm; height: 19mm; display: block; }
  .lc-stamps { grid-column: 1; align-self: center; display: grid; grid-template-columns: repeat(var(--cols), 1fr); gap: 1.3mm; }
  .lc-stamps i { aspect-ratio: 1; border: .3mm solid #2b2f27; border-radius: 50%; }
  .lc-stamps i:last-child { background: #2b2f27; position: relative; }
  .lc-stamps i:last-child::after { content: '★'; color: #fff; position: absolute; inset: 0; display: grid; place-items: center; font-size: 6pt; }
  .lc-pts { grid-column: 1; align-self: center; font-size: 7.5pt; line-height: 1.35; color: #4a4f45; }
  .lc-foot { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: end; font-size: 6.5pt; color: #6f7468; gap: 3mm; }
  .lc-code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 9pt; font-weight: 700; color: #2b2f27; letter-spacing: .08em; white-space: nowrap; }
  @media print { body { background: #fff; } .bar { display: none; } .sheet { padding: 0; } }
</style>
</head>
<body>
<div class="bar"><span>{{ __(':v1 :v2 for :v3. Print on card, cut along the dashed lines.', ['v1' => ($cards->count()), 'v2' => ($cards->count() === 1 ? 'card' : 'cards'), 'v3' => ($restaurant->name)]) }}</span><button type="button" onclick="window.print()">{{ __('Print') }}</button></div>
@php $cols = $x['stamps_needed'] + 1 > 10 ? (int) ceil(($x['stamps_needed'] + 1) / 2) : $x['stamps_needed'] + 1; @endphp
<div class="sheet">
  @foreach ($cards as $c)
    <div class="lc">
      <div class="lc-top"><b>{{ $restaurant->name }}</b><span>{{ $x['name'] }}</span></div>
      <div class="lc-qr" data-qr="{{ $c->code }}"></div>
      @if ($x['stamps'])
        <div class="lc-stamps" style="--cols:{{ $cols }}">@for ($i = 0; $i <= $x['stamps_needed']; $i++)<i></i>@endfor</div>
      @else
        <div class="lc-pts">{{ $summary }}</div>
      @endif
      <div class="lc-foot"><span>{{ $x['stamps'] ? 'Collect ' . $x['stamps_needed'] . ' stamps: ' . ($x['stamp_reward'] === 'item' ? $x['stamp_reward_text'] : \App\Models\Booking::money($x['stamp_reward_pence'], $restaurant) . ' off') : __('Show this card when you pay') }}</span><span class="lc-code">{{ $c->shownCode() }}</span></div>
    </div>
  @endforeach
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) { return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 2, margin: 0, scalable: true }); });</script>
</body>
</html>
