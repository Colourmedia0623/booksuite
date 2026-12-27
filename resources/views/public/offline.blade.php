<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __('You’re offline · BookSuite') }}</title>
<style>
body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f6f4ef; color: #2b2f27; font: 16px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; padding: 24px; box-sizing: border-box; }
.box { max-width: 460px; background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 8px 30px rgba(43, 47, 39, .08); }
h1 { font-size: 22px; margin: 0 0 8px; }
p { margin: 0 0 12px; color: #575d50; }
button { background: #5f6d52; color: #fff; border: 0; border-radius: 10px; padding: 12px 18px; font: inherit; font-weight: 600; cursor: pointer; }
</style>
</head>
<body>
<div class="box">
  <h1>{{ __('You’re offline') }}</h1>
  <p>{{ __('This page wasn’t saved on this device, so it can’t open without the internet.') }}</p>
  <p>{{ __('The till, kiosk, calendar and menu screens keep working offline once they’ve been opened here while online.') }}</p>
  <button type="button" onclick="location.reload()">{{ __('Try again') }}</button>
</div>
<script>window.addEventListener('online', function () { location.reload(); });</script>
</body>
</html>
