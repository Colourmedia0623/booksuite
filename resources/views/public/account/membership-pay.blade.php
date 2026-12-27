@extends('public.account.layout', ['title' => 'Pay for your membership'])
@push('head')<script src="https://js.stripe.com/endive/stripe.js"></script>@endpush
@section('acc')
@php
  $plan = $m->plan;
  $first = $m->status === 'pending';
  $join = $first ? (int) $plan->joining_pence : 0;
  $per = $plan->period === 'year' ? 'year' : 'month';
  $money = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $font = str_contains((string) ($ds['bodyFont'] ?? ''), 'Plus Jakarta') || empty($ds['bodyFont']) ? 'Plus Jakarta Sans' : trim(explode(',', $ds['bodyFont'])[0], "\"' ");
@endphp
<h1 style="margin:6px 0 14px">{{ $first ? 'Join ' . $plan->name : 'Pay for ' . $plan->name }}</h1>
<section class="acc-card">
  <ul class="mp-lines">
    <li><span>{{ $plan->name }} <small>{{ $m->pay_method === 'card' ? 'Renews every ' . $per . ' by card' : 'One ' . $per }}</small></span><b>{{ $money($m->price_pence) }}</b></li>
    @if ($join)<li><span>{{ __('Joining fee') }} <small>{{ __('Once only') }}</small></span><b>{{ $money($join) }}</b></li>@endif
  </ul>
  <div class="mp-total"><span>{{ __('To pay today') }}</span><b>{{ $money($m->price_pence + $join) }}</b></div>
  @if ($m->pay_method === 'card')<p class="acc-muted" style="margin:6px 0 0">{{ __('Then :v1 a :v2, taken automatically. Cancel any time from your account.', ['v1' => ($money($m->price_pence)), 'v2' => ($per)]) }}</p>@endif
</section>
<section class="acc-card">
  <h2 style="margin-top:0;font-size:18px">{{ __('Payment') }}</h2>
  <div id="pay-element"><p class="acc-muted" data-pay-loading>{{ __('Loading the secure payment form…') }}</p></div>
  <p class="acc-err" id="pay-error" role="alert" hidden></p>
  <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap">
    <a class="acc-btn ghost" href="{{ route('public.account.membership', $r) }}">{{ __('← Back') }}</a>
    <button type="button" class="acc-btn" style="flex:1" id="pay-button" disabled>{{ __('Pay :v1', ['v1' => ($money($m->price_pence + $join))]) }}</button>
  </div>
  <p class="acc-muted" style="font-size:13px;margin:10px 0 0">{{ __('Payments are handled securely by Stripe. Your card details never touch our systems.') }}</p>
</section>
<style>
.mp-lines { list-style: none; padding: 0; margin: 0; }
.mp-lines li { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #eee9e0; }
.mp-lines small { display: block; color: #7a7d72; font-size: 13px; }
.mp-total { display: flex; justify-content: space-between; padding-top: 12px; font-size: 18px; }
</style>
<script>
(function () {
  var err = document.getElementById('pay-error'), btn = document.getElementById('pay-button');
  function fail(msg) { err.textContent = msg; err.hidden = false; }
  if (!window.Stripe) { fail('The payment form didn’t load. Please check your connection and refresh the page.'); return; }
  var stripe = Stripe(@json($el['pk']), @json($el['account'] ? ['stripeAccount' => $el['account']] : (object) []));
  var appearance = {
    theme: 'stripe',
    variables: { colorPrimary: @json($ds['accent'] ?? '#3f6b52'), colorText: @json($ds['ink'] ?? '#2b2f27'), colorBackground: '#ffffff', colorDanger: '#b3261e',
      fontFamily: @json('"' . $font . '", system-ui, sans-serif'), borderRadius: @json(((int) ($ds['radius'] ?? 12)) . 'px'), spacingUnit: '4px' },
    rules: { '.Input': { boxShadow: 'none', borderColor: '#e2ddd2' }, '.Label': { fontWeight: '600' } }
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
      actions.confirm().then(function (r) { if (r.type === 'error') { fail(r.error.message); btn.disabled = false; btn.textContent = was; } });
    });
  });
})();
</script>
@endsection
