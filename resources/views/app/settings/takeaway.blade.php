@extends('layouts.app')
@section('title', __('Takeaway'))
@section('heading', __('Takeaway'))
@section('content')
@php
  $r = $restaurant;
  $url = route('public.order', $r);
  $open = $r->ordersOpen('collection') || $r->ordersOpen('delivery');
  $btn = $s['order_button'] ?: __('Order online');
  $btnStyle = 'display:inline-block;background:' . $r->brand_colour . ';color:' . $r->brandInk() . ';padding:14px 26px;border-radius:999px;font-weight:700;text-decoration:none;font-family:inherit';
@endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @unless ($open)<div class="notice notice-warn">{{ __('You’re not taking collection or delivery orders at the moment, so the page and widget will say ordering isn’t available. Switch it on in') }} <a href="{{ route('app.orders', $r) }}">{{ __('Ordering settings') }}</a>.</div>@endunless
    <div class="card">
      <h2>{{ __('Your takeaway page') }}</h2>
      <p>{{ __('Share this link anywhere: your website, Instagram bio, Google Business Profile, flyers and texts.') }}</p>
      <div class="row"><input class="input" readonly value="{{ $url }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ $url }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div>
      <p class="muted" style="font-size:13px;margin:10px 0 0">{{ __('Collection times, delivery areas, notice and payment are in') }} <a href="{{ route('app.orders', $r) }}">{{ __('Ordering settings') }}</a>.</p>
    </div>
    <div class="card">
      <h2>{{ __('Takeaway menu on your website') }}</h2>
      <p>{{ __('Paste this where you want your menu to appear. Guests choose their food and order without leaving your site. If they pay by card, the payment opens securely in the full window. It works with WordPress, Squarespace, Wix and most website builders.') }}</p>
      <div class="code">&lt;div data-booksuite-order="{{ $r->slug }}"&gt;&lt;/div&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
      <h3 style="margin-top:20px">{{ __('Or an “:v1” button', ['v1' => ($btn)]) }}</h3>
      <p>{{ __('Opens your takeaway page in a new tab. No script needed.') }}</p>
      <div class="code">{{ '<a href="' . $url . '" target="_blank" rel="noopener" style="' . $btnStyle . '">' . e($btn) . '</a>' }}</div>
      <p style="margin:14px 0 0"><span class="muted" style="font-size:13px">{{ __('How it looks:') }}</span> <a href="{{ $url }}" target="_blank" rel="noopener" style="{{ $btnStyle }}">{{ $btn }}</a></p>
      <p class="muted" style="font-size:13px;margin-top:12px">{{ __('Already using the booking widget? The script only needs adding once per page.') }}</p>
    </div>
    <form class="card" method="post" action="{{ route('app.settings.takeaway.save', $r) }}" id="times">
      @csrf <input type="hidden" name="part" value="times">
      <h2>{{ __('When guests can collect') }}</h2>
      <p class="muted" style="margin-top:0">{{ __('The times guests can choose for collection or delivery, and how far apart they are. Notice (currently :v1 minutes) is in', ['v1' => ($s['collection_lead'])]) }} <a href="{{ route('app.orders', $r) }}">{{ __('Ordering settings') }}</a>.</p>
      @include('app.partials.order-times')
      <button class="btn btn-primary" style="margin-top:12px">{{ __('Save times') }}</button>
    </form>
    <form class="card" method="post" action="{{ route('app.settings.takeaway.save', $r) }}">
      @csrf
      <h2>{{ __('How the page looks') }}</h2>
      <label class="field"><span>{{ __('Page layout') }}</span><select name="order_layout">
        <option value="auto" @selected($s['order_layout'] === 'auto')>{{ __('Match my booking page (recommended)') }}</option>
        <option value="standard" @selected($s['order_layout'] === 'standard')>{{ __('Standard: your menu in a card') }}</option>
        <option value="wide" @selected($s['order_layout'] === 'wide')>{{ __('Across the page, like your menu: three columns of dishes') }}</option>
        <option value="modern" @selected($s['order_layout'] === 'modern')>{{ __('Modern: big photo beside, like your booking page') }}</option>
      </select><small class="muted">{{ __('Modern uses the photo, colours and fonts from your') }} <a href="{{ route('app.design.edit', [$r, 'booking']) }}">{{ __('booking page design') }}</a> and <a href="{{ route('app.design.brand', $r) }}">{{ __('Brand kit') }}</a>{{ __('. On your own website the menu always shows in the standard layout, to fit your page.') }}</small></label>
      <label class="field"><span>{{ __('Note at the top of the page') }} <small>{{ __('(optional)') }}</small></span><input name="order_note" value="{{ old('order_note', $s['order_note']) }}" maxlength="300" placeholder="{{ __('e.g. Collection from 5pm. Free poppadoms over £25') }}"></label>
      <label class="field" style="max-width:320px"><span>{{ __('Button wording') }}</span><input name="order_button" value="{{ old('order_button', $btn) }}" maxlength="40" placeholder="{{ __('Order online') }}"></label>
      <p class="muted" style="font-size:13px">{{ __('Colours come from') }} <a href="{{ route('app.settings.widget', $r) }}">{{ __('Website widget') }}</a>{{ __(', so your booking and takeaway pages match.') }}</p>
      <button class="btn btn-primary">{{ __('Save') }}</button>
    </form>
    <div class="card">
      <h2>{{ __('Preview') }}</h2>
      <div class="row" style="gap:8px;margin-bottom:12px"><button type="button" class="btn btn-ghost btn-sm on" data-pv="{{ $url }}?embed=1">{{ __('On your website') }}</button><button type="button" class="btn btn-ghost btn-sm" data-pv="{{ $url }}">{{ __('Takeaway page') }}</button></div>
      <iframe data-preview src="{{ $url }}?embed=1" style="width:100%;height:720px;border:1px solid #eee;border-radius:16px" title="{{ __('Takeaway preview') }}"></iframe>
    </div>
  </div>
</div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-pv]'); if (!b) { return; }
  document.querySelectorAll('[data-pv]').forEach(function (x) { x.classList.toggle('on', x === b); });
  document.querySelector('[data-preview]').src = b.getAttribute('data-pv');
});
</script>
@endsection
