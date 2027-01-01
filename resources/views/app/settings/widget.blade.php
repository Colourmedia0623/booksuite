@extends('layouts.app')
@section('title', __('Website widget'))
@section('heading', __('Website widget'))
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @unless ($r->isLive())<div class="notice notice-warn">{{ __('Online booking is off, so the widget will say bookings aren’t available. Switch it on in') }} <a href="{{ route('app.settings', $r) }}">{{ __('Settings') }}</a>.</div>@endunless
    <div class="card">
      <h2>{{ __('Your booking page') }}</h2>
      <p>{{ __('Share this link anywhere: Instagram bio, Google Business Profile, emails.') }}</p>
      <div class="row"><input class="input" readonly value="{{ $r->publicUrl() }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ $r->publicUrl() }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div>
      @if ($r->ownAddress())<p class="muted" style="font-size:13px;margin:8px 0 0">{{ __('Also at your own address,') }} <a href="{{ $r->ownAddress() }}" target="_blank" rel="noopener">{{ $r->ownAddress() }}</a>{{ __('. Your menu is at :v1/menu and takeaway at :v2/order.', ['v1' => ($r->ownAddress()), 'v2' => ($r->ownAddress())]) }}</p>@endif
    </div>
    <div class="card">
      <h2>{{ __('Booking form on your website') }}</h2>
      <p>{{ __('Paste this where you want the booking form to appear. It works with WordPress, Squarespace, Wix and most website builders.') }}</p>
      <div class="code">&lt;div data-booksuite="{{ $r->slug }}"&gt;&lt;/div&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
      <h3 style="margin-top:20px">{{ __('Or a “Book a table” button') }}</h3>
      <p>{{ __('Opens the booking form in a pop-up over your page.') }}</p>
      <div class="code">&lt;a href="{{ $r->publicUrl() }}" data-booksuite-button="{{ $r->slug }}"&gt;Book a table&lt;/a&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
    </div>
    <div class="card" id="builders">
      <h2>{{ __('Add it to WordPress, Wix, Squarespace, GoDaddy or Shopify') }}</h2>
      <p>{{ __('Step-by-step help for each website builder. Your venue code is') }} <b>{{ $r->slug }}</b>.</p>
      @include('partials.builder-guides', ['slug' => $r->slug])
    </div>
    @if ($r->allows('stays'))
    <div class="card" id="rooms">
      <h2>{{ __('Room booking on your website') }}</h2>
      <p>{{ __('Guests search dates, choose a room, add extras and a table for dinner, all without leaving your site. Paying opens securely in a new page.') }}</p>
      <div class="code">&lt;div data-booksuite-stay="{{ $r->slug }}"&gt;&lt;/div&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
      <h3 style="margin-top:20px">{{ __('Or a “Book a room” button') }}</h3>
      <div class="code">&lt;a href="{{ route('public.stay.search', $r) }}" data-booksuite-stay-button="{{ $r->slug }}"&gt;Book a room&lt;/a&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
      <p class="muted" style="font-size:13px;margin-top:10px">{{ __('Use both widgets on the same page if you like: the script only needs adding once. Or link straight to') }} <a href="{{ route('public.stay.search', $r) }}" target="_blank" rel="noopener">{{ route('public.stay.search', $r) }}</a>.</p>
    </div>
    @endif
    @if ($r->allows('leisure') && ($lzAreas = \App\Support\Leisure::enabled($r)))
    <div class="card" id="leisure">
      <h2>{{ __('Spa, golf and leisure booking on your website') }}</h2>
      <p>{{ __('Link to your booking pages from your website, emails or social media. Guests pick a treatment, tee time, court or class and book it straight away.') }}</p>
      @if (count($lzAreas) > 1)<label class="field" style="margin-bottom:8px"><span>{{ __('Everything') }}</span><div class="row"><input class="input" readonly value="{{ route('public.leisure', $r) }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ route('public.leisure', $r) }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div></label>@endif
      @foreach ($lzAreas as $k)
        <label class="field" style="margin-bottom:8px"><span>{{ \App\Support\Leisure::AREAS[$k][0] }}</span><div class="row"><input class="input" readonly value="{{ route('public.leisure', [$r, $k]) }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ route('public.leisure', [$r, $k]) }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div></label>
      @endforeach
      <h3 style="margin-top:16px">{{ __('Or a “Book now” button') }}</h3>
      <div class="code">&lt;a href="{{ route('public.leisure', [$r, $lzAreas[0]]) }}" target="_blank" rel="noopener"&gt;Book {{ strtolower(\App\Support\Leisure::AREAS[$lzAreas[0]][0]) }}&lt;/a&gt;</div>
      <p class="muted" style="font-size:13px;margin-top:10px">{{ __('Change the end of the link to point the button at a different area.') }}</p>
    </div>
    @endif
    @if ($r->allows('weddings'))
    <div class="card" id="weddings">
      <h2>{{ __('Wedding enquiries') }}</h2>
      <p>{{ __('Link to your wedding enquiry page from your website, wedding fair flyers or social media. It uses your wedding colours, and enquiries arrive in Weddings.') }}</p>
      <label class="field"><div class="row"><input class="input" readonly value="{{ route('public.groups', [$r, 'kind' => 'wedding']) }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ route('public.groups', [$r, 'kind' => 'wedding']) }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div></label>
      <h3 style="margin-top:16px">{{ __('Or an “Enquire” button') }}</h3>
      <div class="code">&lt;a href="{{ route('public.groups', [$r, 'kind' => 'wedding']) }}" target="_blank" rel="noopener"&gt;Enquire about your wedding&lt;/a&gt;</div>
    </div>
    @endif
    @if ($r->allows('functions'))
    <div class="card" id="functions">
      <h2>{{ __('Conference and party enquiries') }}</h2>
      <p>{{ __('Link to your enquiry form from your website, emails or social media. Guests choose what they’re planning, and the enquiry arrives in Conferencing.') }}</p>
      @foreach (['conference' => 'Conferences and meetings', 'dining' => 'Parties and private dining'] as $k => $label)
        <label class="field" style="margin-bottom:8px"><span>{{ $label }}</span><div class="row"><input class="input" readonly value="{{ route('public.groups', [$r, 'kind' => $k]) }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ route('public.groups', [$r, 'kind' => $k]) }}" target="_blank" rel="noopener">{{ __('Open') }}</a></div></label>
      @endforeach
      <h3 style="margin-top:16px">{{ __('Or an “Enquire” button') }}</h3>
      <div class="code">&lt;a href="{{ route('public.groups', [$r, 'kind' => 'conference']) }}" target="_blank" rel="noopener"&gt;Enquire about your event&lt;/a&gt;</div>
    </div>
    @endif
    <form class="card" method="post" action="{{ route('app.settings.widget', $r) }}" data-colours>
      @csrf
      <h2>{{ __('Colours') }}</h2>
      <p>{{ __('Match the booking form to your website. Changes show in the preview below straight away, and go live when you save.') }}</p>
      @php $auto = ($s['w_on_brand'] ?? '') === ''; @endphp
      <div class="swatches">
        <label class="swatch"><input type="color" name="brand_colour" value="{{ old('brand_colour', $r->brand_colour) }}" data-var="--brand">
          <span><b>{{ __('Header and buttons') }}</b><small>{{ __('Background of the top bar, buttons and chosen times') }}</small></span></label>
        <div class="swatch"><input type="color" name="w_on_brand" value="{{ old('w_on_brand', $r->brandInk()) }}" data-var="--brand-ink" aria-label="{{ __('Text on header and buttons') }}">
          <span><b>{{ __('Text on header and buttons') }}</b><small>{{ __('Restaurant name, button labels') }}</small>
          <label class="auto"><input type="checkbox" name="auto_on_brand" value="1" @checked($auto) data-auto> {{ __('Choose automatically') }}</label>
          <span class="contrast" data-check="--brand-ink:--brand"></span></span></div>
        <label class="swatch"><input type="color" name="w_text" value="{{ old('w_text', $s['w_text']) }}" data-var="--w-text">
          <span><b>{{ __('Main text') }}</b><small>{{ __('Headings, labels, times and what diners type') }}</small>
          <span class="contrast" data-check="--w-text:#ffffff"></span></span></label>
        <label class="swatch"><input type="color" name="w_muted" value="{{ old('w_muted', $s['w_muted']) }}" data-var="--w-muted">
          <span><b>{{ __('Small print') }}</b><small>{{ __('Hints, your booking policy and notes') }}</small>
          <span class="contrast" data-check="--w-muted:#ffffff"></span></span></label>
      </div>
      <div class="row" style="margin-top:18px;gap:10px">
        <button class="btn btn-primary">{{ __('Save colours') }}</button>
        <button type="button" class="btn btn-ghost" data-reset>{{ __('Reset to default') }}</button>
      </div>
    </form>
    <div class="card">
      <h2>{{ __('Preview') }}</h2>
      <iframe data-preview src="{{ route('public.embed', $r) }}" style="width:100%;height:640px;border:0;border-radius:16px" title="{{ __('Booking widget preview') }}"></iframe>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  var form = document.querySelector('[data-colours]'); if (!form) { return; }
  var frame = document.querySelector('[data-preview]');
  var auto = form.querySelector('[data-auto]');
  var onBrand = form.querySelector('[name=w_on_brand]');
  var defaults = { brand_colour: '#5f6d52', w_text: '#2b2f27', w_muted: '#6f7468' };
  function lum(hex) {
    var c = [1, 3, 5].map(function (i) { var x = parseInt(hex.substr(i, 2), 16) / 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }
  function ratio(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
  function val(v) { if (v.charAt(0) === '#') { return v; } var el = form.querySelector('[data-var="' + v + '"]'); return el ? el.value : '#ffffff'; }
  function apply() {
    var brand = form.querySelector('[name=brand_colour]').value;
    if (auto.checked) { onBrand.value = lum(brand) > 0.45 ? '#1f2420' : '#ffffff'; }
    onBrand.disabled = auto.checked;
    var root = frame && frame.contentDocument && frame.contentDocument.documentElement;
    form.querySelectorAll('[data-var]').forEach(function (el) {
      if (root) { root.style.setProperty(el.getAttribute('data-var'), el.value); }
    });
    if (root) { root.style.setProperty('--brand-soft', brand + '1f'); }
    form.querySelectorAll('[data-check]').forEach(function (el) {
      var p = el.getAttribute('data-check').split(':'), r = ratio(val(p[0]), val(p[1]));
      var ok = r >= 4.5;
      el.className = 'contrast ' + (ok ? 'ok' : 'bad');
      el.textContent = (ok ? 'Easy to read' : 'Hard to read') + ' · ' + r.toFixed(1) + ':1';
    });
  }
  form.addEventListener('input', apply);
  form.addEventListener('change', apply);
  form.addEventListener('submit', function () { onBrand.disabled = false; });
  form.querySelector('[data-reset]').addEventListener('click', function () {
    Object.keys(defaults).forEach(function (k) { form.querySelector('[name=' + k + ']').value = defaults[k]; });
    auto.checked = true; apply();
  });
  if (frame) { frame.addEventListener('load', apply); }
  apply();
})();
</script>
@endpush
