<!doctype html>
<html lang="en-GB"><head><meta charset="utf-8"><title>{{ __('Table QR codes · :v1', ['v1' => ($restaurant->name)]) }}</title>
<style>body{font-family:system-ui,sans-serif;margin:20px;color:#222}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px}.q{border:1px dashed #999;border-radius:14px;padding:16px;text-align:center;page-break-inside:avoid}.q svg{width:170px;height:170px}.q h2{margin:0 0 2px;font-size:22px}.q p{margin:4px 0;color:#555;font-size:13px}@media print{.no-print{display:none}body{margin:0}}</style></head>
<body>
<p class="no-print"><a href="{{ route('app.orders', $restaurant) }}">{{ __('← Orders') }}</a> · <button onclick="window.print()">{{ __('Print') }}</button> {{ __('· Each code only works for its own table.') }}</p>
<div class="grid">
  @foreach ($tables as $t)
    <div class="q"><h2>{{ $t->name }}</h2><p>{{ $restaurant->name }}</p><div data-qr="{{ $t->orderUrl() }}"></div><p><b>{{ __('Scan to order') }}</b></p></div>
  @endforeach
</div>
@if ($tables->isEmpty())<p>{{ __('Add your tables first (Tables & dining areas).') }}</p>@endif
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) { b.textContent = b.getAttribute('data-qr'); return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 5, margin: 1, scalable: true }); });</script>
</body></html>
