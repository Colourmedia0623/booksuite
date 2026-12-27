<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/kiosk.css') }}?v={{ @filemtime(public_path('assets/kiosk.css')) }}">
<title>{{ __('Order :v1 · :v2', ['v1' => ($o->number), 'v2' => ($r->name)]) }}</title>
<style>:root { {!! $r->widgetVars() !!} }</style>
</head>
<body>
<div class="k">
  @if ($cancelled)
    <section class="k-screen k-dine on">
      <h2>{{ __('Your payment didn’t go through') }}</h2>
      <p style="font-size:20px;margin:-14px 0 30px;color:var(--ink-2)">{{ __('Your order hasn’t been sent yet. You can pay at the counter instead.') }}</p>
      <form method="post" action="{{ route('public.kiosk.counter', [$token, $o->token]) }}" style="display:grid;gap:14px;width:min(520px,100%)">
        <button class="k-btn k-btn-lg">{{ __('Send my order, I’ll pay at the counter') }}</button>
        <a class="k-btn k-btn-lg k-btn-ghost" style="text-decoration:none;display:grid;place-items:center" href="{{ route('public.kiosk', $token) }}">{{ __('Cancel my order') }}</a>
      </form>
    </section>
  @else
    <section class="k-screen k-done on">
      <div class="k-done-in">
        <p class="k-done-k">{{ __('Thank you:v1', ['v1' => ($o->name ? ', ' . $o->name : '')]) }}</p>
        <p class="k-done-l">{{ __('Your order number') }}</p>
        <div class="k-num">{{ $o->number }}</div>
        <p class="k-done-msg">{{ __(':v1We’ll call your number when your order is ready.', ['v1' => ($o->paid === 'paid' ? 'Paid ' . $o->total() . '. ' : 'Please pay ' . $o->total() . ' at the counter. ')]) }}</p>
        <a class="k-btn k-btn-lg" style="text-decoration:none;display:inline-grid;place-items:center" href="{{ route('public.kiosk', $token) }}">{{ __('Done') }}</a>
        <p class="k-hint" id="kc">{{ __('This screen resets in 20 seconds') }}</p>
      </div>
    </section>
    <script>(function(){var n=20,el=document.getElementById('kc');setInterval(function(){n--;el.textContent='This screen resets in '+n+' seconds';if(n<=0){location.href=@json(route('public.kiosk', $token));}},1000);})();</script>
  @endif
</div>
</body>
</html>
