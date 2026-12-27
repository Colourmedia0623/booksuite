@php $land = $board->orientation !== 'portrait'; [$W, $H] = $land ? [1920, 1080] : [1080, 1920]; $n = $board->screenCount(); @endphp
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>{{ __(':v1 · all screens', ['v1' => ($board->name)]) }}</title>
<style>
  html, body { margin: 0; height: 100%; background: #2b2b2b; font-family: system-ui, sans-serif; }
  .wall { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 3vw 2vw; }
  .row { display: flex; gap: 14px; align-items: flex-start; }
  .tv { background: #0a0a0a; padding: 8px; border-radius: 10px; box-shadow: 0 18px 40px rgba(0,0,0,.45); }
  .tv iframe { display: block; border: 0; transform-origin: 0 0; width: {{ $W }}px; height: {{ $H }}px; }
  .tv .clip { overflow: hidden; }
  .lab { color: #bbb; font-size: 13px; text-align: center; margin-top: 8px; }
</style>
</head>
<body>
<div class="wall"><div class="row" data-row>
  @for ($i = 1; $i <= $n; $i++)
    <div><div class="tv"><div class="clip"><iframe src="{{ $board->screenUrl($i) }}" title="Screen {{ $i }}" loading="eager" scrolling="no"></iframe></div></div><div class="lab">{{ __('Screen :v1', ['v1' => ($i)]) }}</div></div>
  @endfor
</div></div>
<script>
(function () {
  var W = {{ $W }}, H = {{ $H }}, n = {{ $n }};
  function fit() {
    var availW = window.innerWidth * .96 - (n - 1) * 14 - n * 16, availH = window.innerHeight * .86 - 16;
    var s = Math.min(availW / (W * n), availH / H);
    document.querySelectorAll('.clip').forEach(function (c) { c.style.width = W * s + 'px'; c.style.height = H * s + 'px'; c.querySelector('iframe').style.transform = 'scale(' + s + ')'; });
  }
  window.addEventListener('resize', fit); fit();
})();
</script>
</body>
</html>
