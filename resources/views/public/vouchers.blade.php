@extends('layouts.bare')
@section('title', 'Gift vouchers · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  $amounts = $r->voucherAmounts(); $exp = $r->voucherExperiences(); $first = old('choice', $exp ? 'e0' : ($amounts[1] ?? $amounts[0] ?? 'custom'));
  // Modern: the booking page's look, with the venue's photo filling the left.
  $modern = $r->orderModern() || (\App\Support\DesignKit::resolve($r, 'booking')['style']['layout'] ?? '') === 'modern';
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
      <h1 class="bm-big">Give a gift voucher. <span>For a meal at {{ $r->name }}, sent by email.</span></h1>
@else
<div class="bookpage">
@endif
  <div class="bookcard {{ $modern ? 'om-card' : '' }}">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Gift vouchers</p></div>
    <div class="bookcard-body">
      @if (! $on)
        <p style="font-size:16px">Gift vouchers aren’t on sale online just now.@if ($r->phone) Please call us on <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
      @else
        @if (request('cancelled'))<div class="notice notice-warn">Payment cancelled. Nothing has been charged.</div>@endif
        @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('public.vouchers.buy', $r) }}" data-vform>@csrf
          <div class="step-title"><i>1</i> Choose a voucher</div>
          <div class="vchoices">
            @foreach ($exp as $i => [$title, $pence])
              <label class="vchoice"><input type="radio" name="choice" value="e{{ $i }}" @checked($first === 'e' . $i)><b>{{ $title }}</b><span>{{ \App\Models\Booking::money($pence) }}</span></label>
            @endforeach
            @foreach ($amounts as $p)
              <label class="vchoice"><input type="radio" name="choice" value="{{ $p }}" @checked((string) $first === (string) $p)><b>{{ \App\Models\Booking::money($p) }}</b><span>to spend</span></label>
            @endforeach
            @if ($r->setting('voucher_custom'))
              <label class="vchoice"><input type="radio" name="choice" value="custom" @checked($first === 'custom')><b>Your amount</b><span class="row" style="gap:4px">@cur<input class="input" type="number" name="custom" min="10" max="500" step="1" value="{{ old('custom') }}" style="width:90px;height:36px" aria-label="Amount in pounds"></span></label>
            @endif
          </div>
          <div class="step-title" style="margin-top:20px"><i>2</i> Who is it for?</div>
          <div class="seg" style="margin-bottom:12px">
            <label><input type="radio" name="for" value="them" @checked(old('for', 'them') === 'them')> Send it to someone</label>
            <label><input type="radio" name="for" value="me" @checked(old('for') === 'me')> Send it to me to give</label>
          </div>
          <div data-them>
            <div class="grid-2">
              <label class="field"><span>Their name</span><input name="recipient_name" value="{{ old('recipient_name') }}" maxlength="120"></label>
              <label class="field"><span>Their email</span><input type="email" name="recipient_email" value="{{ old('recipient_email') }}" maxlength="190"></label>
            </div>
            <label class="field"><span>Your message <small>(optional)</small></span><textarea name="message" rows="2" maxlength="500" placeholder="Happy birthday! Have a lovely meal on us.">{{ old('message') }}</textarea></label>
            <label class="field"><span>Send it on <small>(leave empty to send straight away)</small></span><input type="date" name="send_on" min="{{ now()->toDateString() }}" value="{{ old('send_on') }}"></label>
          </div>
          <div class="step-title" style="margin-top:12px"><i>3</i> Your details</div>
          <div class="grid-2">
            <label class="field"><span>Your name</span><input name="buyer_name" value="{{ old('buyer_name') }}" required maxlength="120" autocomplete="name"></label>
            <label class="field"><span>Your email</span><input type="email" name="buyer_email" value="{{ old('buyer_email') }}" required maxlength="190" autocomplete="email"></label>
          </div>
          <p class="muted" style="font-size:13px">Vouchers are valid for {{ max(6, (int) $r->setting('voucher_months')) }} months and can be used over more than one visit. You’ll pay securely with Stripe; the money goes straight to {{ $r->name }}.</p>
          @if ($demo ?? false)
            <div class="notice notice-info">This is a demo: card payments aren’t switched on, so nothing is charged and no voucher is sent.</div>
            <button type="button" class="btn btn-primary btn-lg" style="width:100%" disabled>Continue to payment</button>
          @else
            <button class="btn btn-primary btn-lg" style="width:100%">Continue to payment</button>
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
      <p style="text-align:center;margin-top:16px"><a href="{{ $r->publicUrl() }}">Book a table instead</a>@if ($r->allows('ordering')) · <a href="{{ route('public.order', $r) }}">Order food</a>@endif</p>
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Vouchers by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
@if ($modern)
    </div>
  </div>
</div>
@else
</div>
@endif
@endsection
