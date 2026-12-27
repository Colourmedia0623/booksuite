@extends('layouts.bare')
@section('title', 'Pay · ' . $r->name)
@push('head')<script src="https://js.stripe.com/endive/stripe.js"></script>@endpush
@section('content')
@php
  // What they're paying for, as on the basket: hampers with what's in them (the same thing twice reads "×2").
  $group = function (array $xs) { $c = []; foreach ($xs as $x) { $c[$x] = ($c[$x] ?? 0) + 1; } return collect($c)->map(fn ($n, $x) => $n > 1 ? $x . ' ×' . $n : $x)->values()->all(); };
  $font = str_contains((string) ($ds['bodyFont'] ?? ''), 'Plus Jakarta') || empty($ds['bodyFont']) ? 'Plus Jakarta Sans' : trim(explode(',', $ds['bodyFont'])[0], "\"' ");
@endphp
<div class="bm bm-full om" style="{{ $vars }}">
  <div class="bm-split">
    <div class="sh-hero bm-hero">@include('public.partials.hero-media', ['fallback' => $D['photo'], 'only' => null])</div>
    <div class="bm-side">
      <div class="om-brand">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" class="bm-logo">@else<span class="sh-name">{{ $r->name }}</span>@endif</div>
      <div class="bm-progress" aria-hidden="true"><i class="on"></i><i class="on"></i><i class="on"></i></div>
      <h1 class="bm-big">{{ __('Last step.') }} <span>{{ __('Pay securely, and your order’s on its way.') }}</span></h1>

      <div class="pay-card">
        <h2 class="pay-head">{{ __('Your order') }} <small class="muted">{{ $o->label() }}</small>@if ($edit ?? null)<a class="pay-edit" href="{{ $edit }}">{{ __('Edit') }}</a>@endif</h2>
        <ul class="pay-lines">
          @foreach ($o->shownLines() as [$i, $qty, $pence])
            <li>
              <div><b>{{ $qty > 1 ? $qty . ' × ' : '' }}{{ $i->name }}</b>
                @if ($i->options)<small class="muted">{{ implode(', ', $group((array) $i->options)) }}</small>@endif
                @foreach ($i->details($o) as [$dl, $dv])<small class="muted"><span class="pay-dl">{{ $dl }}:</span> {{ $dv }}</small>@endforeach
              </div>
              <span>{{ \App\Models\Booking::money($pence) }}</span>
            </li>
          @endforeach
          @if ($o->delivery_fee_pence > 0)<li><div>{{ __('Delivery') }}</div><span>{{ \App\Models\Booking::money($o->delivery_fee_pence) }}</span></li>@endif
          @foreach ($o->adjustments() as [$label, $p])<li><div>{{ $label }}</div><span>{{ $p < 0 ? '−' : '' }}{{ \App\Models\Booking::money(abs($p)) }}</span></li>@endforeach
          @if ($o->tip_pence > 0)<li><div>{{ __('Tip for the team') }}</div><span>{{ \App\Models\Booking::money($o->tip_pence) }}</span></li>@endif
        </ul>
        <div class="pay-total"><span>{{ __('To pay') }}</span><b>{{ \App\Models\Booking::money($o->dueOnline()) }}</b></div>
        @if ($edit ?? null)<p class="muted" style="font-size:13.5px;margin:8px 0 0">{{ __('Something not right?') }} <a class="pay-edit-red" href="{{ $edit }}">{{ __('Edit your basket') }}</a> {{ __('to change a message, date or address, then check out again.') }}</p>@endif

        <h2 style="margin-top:22px">{{ __('Payment') }}</h2>
        <div id="pay-element" class="pay-element"><p class="muted" data-pay-loading>{{ __('Loading the secure payment form…') }}</p></div>
        <p class="err" id="pay-error" role="alert" hidden></p>
        <div class="row" style="gap:8px;margin-top:16px">
          <a class="btn btn-ghost" href="{{ $back }}">{{ __('← Back to the shop') }}</a>
          <button type="button" class="btn btn-primary btn-lg" style="flex:1" id="pay-button" disabled>{{ __('Pay :v1', ['v1' => (\App\Models\Booking::money($o->dueOnline()))]) }}</button>
        </div>
        <p class="muted pay-safe">{{ __('Payments are handled securely by Stripe. Your card details never touch our systems.') }}</p>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var err = document.getElementById('pay-error'), btn = document.getElementById('pay-button');
  function fail(msg) { err.textContent = msg; err.hidden = false; }
  if (!window.Stripe) { fail('The payment form didn’t load. Please check your connection and refresh the page.'); return; }
  var stripe = Stripe(@json($el['pk']), @json($el['account'] ? ['stripeAccount' => $el['account']] : (object) []));
  // Stripe's fields in the shop's own colours, corners and type.
  var appearance = {
    theme: 'stripe',
    variables: {
      colorPrimary: @json($ds['accent'] ?? '#4d5a35'),
      colorText: @json($ds['ink'] ?? '#2b2f27'),
      colorBackground: '#ffffff',
      colorDanger: '#b3261e',
      fontFamily: @json('"' . $font . '", system-ui, sans-serif'),
      borderRadius: @json(((int) ($ds['radius'] ?? 12)) . 'px'),
      spacingUnit: '4px'
    },
    rules: { '.Input': { boxShadow: 'none', borderColor: '#e2ddd2' }, '.Input:focus': { borderColor: @json($ds['accent'] ?? '#4d5a35') }, '.Label': { fontWeight: '600' } }
  };
  var fonts = @json($font === 'Plus Jakarta Sans' ? [['cssSrc' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600&display=swap']] : []);
  var checkout;
  try { checkout = stripe.initCheckoutElementsSdk({ clientSecret: @json($el['secret']), elementsOptions: { appearance: appearance, fonts: fonts } }); }
  catch (e) { fail('The payment form didn’t load. Please refresh the page.'); return; }
  checkout.on('change', function (session) { btn.disabled = !session.canConfirm; });
  checkout.loadActions().then(function (res) {
    if (res.type !== 'success') { fail('The payment form didn’t load. Please refresh the page.'); return; }
    var actions = res.actions, loading = document.querySelector('[data-pay-loading]');
    if (loading) { loading.remove(); }
    checkout.createPaymentElement({ layout: { type: 'accordion', defaultCollapsed: false } }).mount('#pay-element');
    btn.addEventListener('click', function () {
      err.hidden = true; btn.disabled = true; var was = btn.textContent; btn.textContent = 'Paying…';
      actions.confirm().then(function (r) {
        // On success Stripe takes them to their order page; anything else is shown here.
        if (r.type === 'error') { fail(r.error.message); btn.disabled = false; btn.textContent = was; }
      });
    });
  });
})();
</script>
@endsection
