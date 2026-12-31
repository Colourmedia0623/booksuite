@extends('layouts.bare')
@section('title', 'Gift vouchers · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  $amounts = $r->voucherAmounts(); $exp = $r->voucherExperiences(); $first = old('choice', $exp ? 'e0' : ($amounts[1] ?? $amounts[0] ?? 'custom'));
  // A choice made on the venue's website (?choice=2500 or ?choice=e1) comes in already picked.
  $asked = (string) request('choice');
  if (! old('choice') && $asked !== '' && (in_array((int) $asked, $amounts, true) && ctype_digit($asked) || (preg_match('/^e(\d+)$/', $asked, $em) && isset($exp[(int) $em[1]])) || ($asked === 'custom' && $r->setting('voucher_custom')))) { $first = ctype_digit($asked) ? (int) $asked : $asked; }
  // Modern: the booking page's look, with the venue's photo filling the left.
  $embed = $embed ?? false;
  $modern = ! $embed && ($r->orderModern() || (\App\Support\DesignKit::resolve($r, 'booking')['style']['layout'] ?? '') === 'modern');
  if ($modern) {
    $D = \App\Support\DesignKit::resolve($r, 'booking'); $ds = $D['style'];
    $vars = '--bp-bg:' . $ds['bg'] . ';--bp-panel:' . $ds['panel'] . ';--bp-radius:' . $ds['radius'] . 'px;--bp-head:' . $ds['headFont'] . ';--bp-body:' . $ds['bodyFont'] . ';--brand:' . $ds['accent'] . ';--brand-soft:' . $ds['accent'] . '1f;--brand-ink:' . $ds['accentInk'] . ';--w-text:' . $ds['ink'] . ';';
  }
@endphp
@if ($modern)
<div class="bm bm-full om vm" style="{{ $vars }}">
  <div class="bm-split">
    <div class="sh-hero bm-hero">@if ($r->setting('voucher_photo'))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($r->setting('voucher_photo')) }}" alt="" style="object-position:center 60%">@else @include('public.partials.hero-media', ['fallback' => $D['photo']])@endif</div>
    <div class="bm-side">
      <div class="om-brand">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" class="bm-logo">@else<span class="sh-name">{{ $r->name }}</span>@endif</div>
      <h1 class="bm-big">{{ __('Give a gift voucher.') }} <span>{{ __('For a meal at :v1, sent by email.', ['v1' => ($r->name)]) }}</span></h1>
@else
<div class="bookpage {{ $embed ? 'vembed' : '' }}">
@endif
@if ($embed)
<style>
/* On the venue's website: just the form, across the section, on the page's own background. */
html, body { background: transparent !important; }
.vembed { padding: 0 !important; max-width: none !important; }
.vembed .bookcard { max-width: none; box-shadow: none; border: 0; background: transparent; margin: 0; }
.vembed .bookcard-head, .vembed .powered, .vembed .legal-links, .vembed .vback { display: none; }
.vembed .bookcard-body { padding: 4px 2px 10px; }
.vembed .vchoices { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; }
.vembed [data-them] .grid-2, .vembed form > .grid-2 { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
.vembed form > button { max-width: 360px; }
body:has(.vembed) .lang-pick { display: none !important; }
</style>
<style>.vembed { min-height: 0 !important; }</style>
{{-- The height of the form itself (not the window, which is as tall as the frame), so the frame fits it without growing. --}}
<script>(function () { var last = 0; function h() { var w = document.querySelector('.vembed'); var n = w ? Math.ceil(w.getBoundingClientRect().bottom + window.scrollY) : document.body.offsetHeight; if (window.parent !== window && Math.abs(n - last) > 2) { last = n; window.parent.postMessage({ booksuite: 'height', h: n }, '*'); } } addEventListener('load', h); new ResizeObserver(h).observe(document.querySelector('.vembed') || document.body); })();</script>
@endif
  <div class="bookcard {{ $modern ? 'om-card' : '' }}">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Gift vouchers') }}</p></div>
    <div class="bookcard-body">
      @if (! $on)
        <p style="font-size:16px">{{ __('Gift vouchers aren’t on sale online just now.') }}@if ($r->phone) {{ __('Please call us on') }} <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
      @else
        @if (request('cancelled'))<div class="notice notice-warn">{{ __('Payment cancelled. Nothing has been charged.') }}</div>@endif
        @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('public.vouchers.buy', $r) }}" data-vform @if ($embed) target="_top" @endif>@csrf
          <div class="step-title"><i>1</i> {{ __('Choose a voucher') }}</div>
          <div class="vchoices">
            @foreach ($exp as $i => [$title, $pence])
              <label class="vchoice"><input type="radio" name="choice" value="e{{ $i }}" @checked($first === 'e' . $i)><b>{{ $title }}</b><span>{{ \App\Models\Booking::money($pence) }}</span></label>
            @endforeach
            @foreach ($amounts as $p)
              <label class="vchoice"><input type="radio" name="choice" value="{{ $p }}" @checked((string) $first === (string) $p)><b>{{ \App\Models\Booking::money($p) }}</b><span>{{ __('to spend') }}</span></label>
            @endforeach
            @if ($r->setting('voucher_custom'))
              <label class="vchoice"><input type="radio" name="choice" value="custom" @checked($first === 'custom')><b>{{ __('Your amount') }}</b><span class="row" style="gap:4px">@cur<input class="input" type="number" name="custom" min="10" max="500" step="1" value="{{ old('custom', ctype_digit((string) request('amount')) && (int) request('amount') >= 10 && (int) request('amount') <= 500 ? (int) request('amount') : '') }}" style="width:90px;height:36px" aria-label="{{ __('Amount in pounds') }}"></span></label>
            @endif
          </div>
          <div class="step-title" style="margin-top:20px"><i>2</i> {{ __('Who is it for?') }}</div>
          <div class="seg" style="margin-bottom:12px">
            <label><input type="radio" name="for" value="them" @checked(old('for', 'them') === 'them')> {{ __('Send it to someone') }}</label>
            <label><input type="radio" name="for" value="me" @checked(old('for') === 'me')> {{ __('Send it to me to give') }}</label>
          </div>
          <div data-them>
            <div class="grid-2">
              <label class="field"><span>{{ __('Their name') }}</span><input name="recipient_name" value="{{ old('recipient_name') }}" maxlength="120"></label>
              <label class="field"><span>{{ __('Their email') }}</span><input type="email" name="recipient_email" value="{{ old('recipient_email') }}" maxlength="190"></label>
            </div>
            <label class="field"><span>{{ __('Your message') }} <small>{{ __('(optional)') }}</small></span><textarea name="message" rows="2" maxlength="500" placeholder="{{ __('Happy birthday! Have a lovely meal on us.') }}">{{ old('message', request('for') ? __('For our :v1 package. Enjoy!', ['v1' => mb_substr((string) request('for'), 0, 80)]) : '') }}</textarea></label>
            <label class="field"><span>{{ __('Send it on') }} <small>{{ __('(leave empty to send straight away)') }}</small></span><input type="date" name="send_on" min="{{ now()->toDateString() }}" value="{{ old('send_on') }}"></label>
          </div>
          <div class="step-title" style="margin-top:12px"><i>3</i> {{ __('Your details') }}</div>
          <div class="grid-2">
            <label class="field"><span>{{ __('Your name') }}</span><input name="buyer_name" value="{{ old('buyer_name') }}" required maxlength="120" autocomplete="name"></label>
            <label class="field"><span>{{ __('Your email') }}</span><input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required maxlength="190" autocomplete="email"></label>
          </div>
          <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel"></label>
          @include('site.partials.naddress', ['baStyle' => 'public'])
          <p class="muted" style="font-size:13px">{{ __('Vouchers are valid for :v1 months and can be used over more than one visit. You’ll pay securely with Stripe; the money goes straight to :v2.', ['v1' => (max(6, (int) $r->setting('voucher_months'))), 'v2' => ($r->name)]) }}</p>
          @if ($demo ?? false)
            <div class="notice notice-info">{{ __('This is a demo: card payments aren’t switched on, so nothing is charged and no voucher is sent.') }}</div>
            <button type="button" class="btn btn-primary btn-lg" style="width:100%" disabled>{{ __('Continue to payment') }}</button>
          @else
            <button class="btn btn-primary btn-lg" style="width:100%">{{ __('Continue to payment') }}</button>
          @endif
        </form>
        <script>
          (function () {
            var f = document.querySelector('[data-vform]'), them = f.querySelector('[data-them]');
            function upd() { them.hidden = f.querySelector('input[name=for]:checked').value !== 'them'; }
            f.addEventListener('change', upd); upd();
            var c = f.querySelector('input[name=custom]');
            c && c.addEventListener('focus', function () { f.querySelector('input[name=choice][value=custom]').checked = true; });
          })();
        </script>
      @endif
      <p class="vback" style="text-align:center;margin-top:16px"><a href="{{ $r->publicUrl() }}">{{ __('Book a table instead') }}</a>@if ($r->allows('ordering')) · <a href="{{ route('public.order', $r) }}">{{ __('Order food') }}</a>@endif</p>
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Vouchers by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
@if ($modern)
    </div>
  </div>
</div>
@else
</div>
@endif
@endsection
