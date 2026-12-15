@extends('layouts.app')
@section('title', 'Takeaway')
@section('heading', 'Takeaway')
@section('content')
@php
  $r = $restaurant;
  $url = route('public.order', $r);
  $open = $r->ordersOpen('collection') || $r->ordersOpen('delivery');
  $btn = $s['order_button'] ?: 'Order online';
  $btnStyle = 'display:inline-block;background:' . $r->brand_colour . ';color:' . $r->brandInk() . ';padding:14px 26px;border-radius:999px;font-weight:700;text-decoration:none;font-family:inherit';
@endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @unless ($open)<div class="notice notice-warn">You’re not taking collection or delivery orders at the moment, so the page and widget will say ordering isn’t available. Switch it on in <a href="{{ route('app.orders', $r) }}">Ordering settings</a>.</div>@endunless
    <div class="card">
      <h2>Your takeaway page</h2>
      <p>Share this link anywhere: your website, Instagram bio, Google Business Profile, flyers and texts.</p>
      <div class="row"><input class="input" readonly value="{{ $url }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ $url }}" target="_blank" rel="noopener">Open</a></div>
      <p class="muted" style="font-size:13px;margin:10px 0 0">Collection times, delivery areas, notice and payment are in <a href="{{ route('app.orders', $r) }}">Ordering settings</a>.</p>
    </div>
    <div class="card">
      <h2>Takeaway menu on your website</h2>
      <p>Paste this where you want your menu to appear. Guests choose their food and order without leaving your site. If they pay by card, the payment opens securely in the full window. It works with WordPress, Squarespace, Wix and most website builders.</p>
      <div class="code">&lt;div data-booksuite-order="{{ $r->slug }}"&gt;&lt;/div&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
      <h3 style="margin-top:20px">Or an “{{ $btn }}” button</h3>
      <p>Opens your takeaway page in a new tab. No script needed.</p>
      <div class="code">{{ '<a href="' . $url . '" target="_blank" rel="noopener" style="' . $btnStyle . '">' . e($btn) . '</a>' }}</div>
      <p style="margin:14px 0 0"><span class="muted" style="font-size:13px">How it looks:</span> <a href="{{ $url }}" target="_blank" rel="noopener" style="{{ $btnStyle }}">{{ $btn }}</a></p>
      <p class="muted" style="font-size:13px;margin-top:12px">Already using the booking widget? The script only needs adding once per page.</p>
    </div>
    <form class="card" method="post" action="{{ route('app.settings.takeaway.save', $r) }}" id="times">
      @csrf <input type="hidden" name="part" value="times">
      <h2>When guests can collect</h2>
      <p class="muted" style="margin-top:0">The times guests can choose for collection or delivery, and how far apart they are. Notice (currently {{ $s['collection_lead'] }} minutes) is in <a href="{{ route('app.orders', $r) }}">Ordering settings</a>.</p>
      @include('app.partials.order-times')
      <button class="btn btn-primary" style="margin-top:12px">Save times</button>
    </form>
    <form class="card" method="post" action="{{ route('app.settings.takeaway.save', $r) }}">
      @csrf
      <h2>How the page looks</h2>
      <label class="field"><span>Page layout</span><select name="order_layout">
        <option value="auto" @selected($s['order_layout'] === 'auto')>Match my booking page (recommended)</option>
        <option value="standard" @selected($s['order_layout'] === 'standard')>Standard: your menu in a card</option>
        <option value="modern" @selected($s['order_layout'] === 'modern')>Modern: big photo beside, like your booking page</option>
      </select><small class="muted">Modern uses the photo, colours and fonts from your <a href="{{ route('app.design.edit', [$r, 'booking']) }}">booking page design</a> and <a href="{{ route('app.design.brand', $r) }}">Brand kit</a>. On your own website the menu always shows in the standard layout, to fit your page.</small></label>
      <label class="field"><span>Note at the top of the page <small>(optional)</small></span><input name="order_note" value="{{ old('order_note', $s['order_note']) }}" maxlength="300" placeholder="e.g. Collection from 5pm. Free poppadoms over £25"></label>
      <label class="field" style="max-width:320px"><span>Button wording</span><input name="order_button" value="{{ old('order_button', $btn) }}" maxlength="40" placeholder="Order online"></label>
      <p class="muted" style="font-size:13px">Colours come from <a href="{{ route('app.settings.widget', $r) }}">Website widget</a>, so your booking and takeaway pages match.</p>
      <button class="btn btn-primary">Save</button>
    </form>
    <div class="card">
      <h2>Preview</h2>
      <div class="row" style="gap:8px;margin-bottom:12px"><button type="button" class="btn btn-ghost btn-sm on" data-pv="{{ $url }}?embed=1">On your website</button><button type="button" class="btn btn-ghost btn-sm" data-pv="{{ $url }}">Takeaway page</button></div>
      <iframe data-preview src="{{ $url }}?embed=1" style="width:100%;height:720px;border:1px solid #eee;border-radius:16px" title="Takeaway preview"></iframe>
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
