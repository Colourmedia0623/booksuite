<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/kiosk.css') }}?v={{ @filemtime(public_path('assets/kiosk.css')) }}">
<title>{{ __('Orders · :v1', ['v1' => ($r->name)]) }}</title>
<style>:root { {!! $r->widgetVars() !!} }</style>
</head>
<body>
<div class="ks" data-feed="{{ route('public.kiosk.screen', $token) }}">
  <header class="ks-head">@if ($logo)<img src="{{ $logo }}" alt="">@endif {{ $r->name }}</header>
  <div class="ks-cols">
    <section class="ks-col"><h2>{{ __('Being prepared') }}</h2><div class="ks-nums" data-col="preparing">@foreach ($data['preparing'] as $n)<span>{{ $n }}</span>@endforeach</div></section>
    <section class="ks-col"><h2>{{ __('Ready to collect') }}</h2><div class="ks-nums" data-col="ready">@foreach ($data['ready'] as $n)<span>{{ $n }}</span>@endforeach</div></section>
  </div>
</div>
<script>
(function () {
  var root = document.querySelector('[data-feed]'), seen = {};
  document.querySelectorAll('[data-col="ready"] span').forEach(function (s) { seen[s.textContent] = 1; });
  function draw(col, nums) {
    var box = root.querySelector('[data-col="' + col + '"]'); box.innerHTML = '';
    nums.forEach(function (n) { var s = document.createElement('span'); s.textContent = n; if (col === 'ready' && !seen[n]) { s.className = 'new'; seen[n] = 1; } box.appendChild(s); });
  }
  function tick() {
    fetch(root.getAttribute('data-feed'), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); })
      .then(function (d) { draw('preparing', d.preparing); draw('ready', d.ready); }).catch(function () {});
  }
  setInterval(tick, 5000);
  setTimeout(function () { location.reload(); }, 3600 * 1000);
  if ('wakeLock' in navigator) { navigator.wakeLock.request('screen').catch(function () {}); }
})();
</script>
</body>
</html>
