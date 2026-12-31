{{--
  Checking out the spa basket on the website's own page: every treatment chosen (each can be taken off), the total,
  then the guest's details. BookSuite books them all in one go; when the venue takes payment online, one payment
  for them all with Stripe's card form here on the page.
--}}
@php
  $scItems = $r->allows('leisure') ? app(\App\Http\Controllers\Public\LeisureController::class)->basket($r) : [];
  $scBack = $bookingUrl('spa') ?? '#';
  $scPost = $demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('spa')]) : ($preview ? '' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost));
  $scFake = $demo || $preview;
  $scTotal = array_sum(array_column($scItems, 'price'));
  $scMedical = collect($scItems)->contains(fn ($it) => $it['service']->area === 'spa');
  // Rooms in the booking too: everything is booked and paid together on the room checkout.
  $scRooms = \App\Support\SiteBuilder::has($r, 'stays') ? app(\App\Http\Controllers\Public\StayController::class)->siteBasket($r) : [];
  $scRoomsUrl = $scRooms ? $bookingUrl('stay') : null;
@endphp
@if (! $scItems)
  <p class="mform-ok">{{ __('Nothing in your booking yet.') }} <a href="{{ $scBack }}">{{ __('Choose a treatment') }}</a></p>
@else
<div class="nstep sc-page" data-nspc data-post="{{ $scPost }}" data-fake="{{ $scFake ? 1 : 0 }}" data-token="{{ csrf_token() }}">
  <div class="sc-list">
    @foreach ($scItems as $it)
      <div class="sc-item">
        <div><b>{{ $it['service']->name }}</b>
          <span class="nstep-small">{{ $it['at']->translatedFormat('l j F') }} · {{ $it['at']->format('H:i') }} · {{ $it['service']->duration_min }} {{ __('minutes') }}@if ($it['people'] > 1) · {{ $it['people'] }} {{ __('people') }}@endif @if ($it['staff']) · {{ __('with :v1', ['v1' => $it['staff']]) }}@endif</span></div>
        <div class="sc-side"><b>{{ $it['price'] ? \App\Models\Booking::money($it['price']) : __('Free') }}</b>
          <form method="post" action="{{ $scPost ?: '#' }}">@csrf<input type="hidden" name="spa_remove" value="{{ $it['i'] }}"><button class="sc-rm" type="submit">{{ __('Remove') }}</button></form></div>
      </div>
    @endforeach
    <div class="sc-foot"><a class="btn line" href="{{ $scBack }}">{{ __('+ Add another treatment') }}</a><p class="sc-total">{{ __('Total') }} <b>{{ \App\Models\Booking::money($scTotal) }}</b></p></div>
  </div>
  @if ($scRoomsUrl)
    <div class="mform sc-together">
      <p class="mform-ok">{{ count($scRooms) === 1 ? __('You also have a room in your booking. Your treatments are booked and paid together with it, in one payment.') : __('You also have :v1 rooms in your booking. Your treatments are booked and paid together with them, in one payment.', ['v1' => count($scRooms)]) }}</p>
      <a class="btn" href="{{ $scRoomsUrl }}?basket=1">{{ __('Go to checkout') }}</a>
    </div>
  @endif
  <form class="mform" data-form @if ($scRoomsUrl) hidden @endif>
    <h3 class="sc-h">{{ __('Your details') }}</h3>
    <div class="mform-row">
      <label><span>{{ __('Your name') }}</span><input name="name" required maxlength="120" autocomplete="name"></label>
      <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel"></label>
    </div>
    <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email"></label>
    @if (collect($scItems)->contains(fn ($it) => $it['price'] > 0 && \App\Support\Leisure::paysOnline($r, $it['service']->area)))@include('site.partials.naddress', ['baStyle' => 'site'])@endif
    <label><span>{{ __('Anything we should know? (optional)') }}</span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
    @if ($scMedical)<label><span>{{ __('Health notes for your therapist (optional)') }}</span><textarea name="medical" rows="2" maxlength="500"></textarea></label>@endif
    <label class="mform-check"><input type="checkbox" name="marketing" value="1"> <span>{{ __('Send me news and offers by email. I can unsubscribe at any time.') }}</span></label>
    <label class="hp" aria-hidden="true">{{ __('Website') }}<input name="website" tabindex="-1" autocomplete="off"></label>
    <div id="sc-pay" data-pay hidden></div>
    <p class="mform-err" data-err role="alert" hidden></p>
    <button class="btn" type="submit" data-go>{{ count($scItems) === 1 ? __('Book') : __('Book all :v1', ['v1' => count($scItems)]) }}</button>
    @if ($scFake)<p class="mform-demo" data-demo hidden>{{ __('This is a demo, so nothing was booked.') }}</p>@endif
  </form>
  <div class="nstep-done" data-done hidden><h3 data-dtitle></h3><ul data-dlines></ul><p data-dmsg></p><div class="btns"><a class="btn" href="{{ $scBack }}">{{ __('Book something else') }}</a></div></div>
</div>
<style>
.sc-page { max-width: 760px; }
.sc-list { display: grid; gap: 10px; margin-bottom: 26px; }
.sc-item { display: flex; justify-content: space-between; gap: 16px; padding: 16px 18px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); }
.sc-item b { display: block; font-size: 17px; } .sc-side { display: grid; justify-items: end; gap: 6px; white-space: nowrap; }
.sc-rm { background: none; border: 0; padding: 0; font: inherit; font-size: 14px; text-decoration: underline; cursor: pointer; color: inherit; opacity: .75; }
.sc-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.sc-total { margin: 0; font-size: 18px; } .sc-total b { font-size: 22px; margin-left: 8px; }
.sc-h { margin: 0 0 4px; font-size: 22px; font-weight: 500; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-nspc]'); if (!box) return;
  var form = box.querySelector('[data-form]'), err = form.querySelector('[data-err]'), btn = form.querySelector('[data-go]'), paying = null;
  function done(j) {
    form.hidden = true; box.querySelector('.sc-list').hidden = true; var dn = box.querySelector('[data-done]'); dn.hidden = false;
    dn.querySelector('[data-dtitle]').textContent = j.title || 'You’re booked in'; dn.querySelector('[data-dmsg]').textContent = j.text || '';
    (j.lines || []).forEach(function (l) { var li = document.createElement('li'); li.textContent = l; dn.querySelector('[data-dlines]').appendChild(li); });
    dn.scrollIntoView({ block: 'center' });
  }
  function payHere(p) {
    form.querySelectorAll('input, textarea').forEach(function (i) { i.readOnly = true; });
    var holder = form.querySelector('[data-pay]'); holder.hidden = false; holder.innerHTML = '<p class="nstep-small">' + @json(__('Your times are held for 30 minutes while you pay. Payments are handled securely by Stripe.')) + '</p><div id="sc-pay-el"></div>';
    btn.textContent = @json(__('Pay')) + ' ' + p.amount; btn.disabled = true;
    var go = function () {
      var stripe = Stripe(p.pk, p.account ? { stripeAccount: p.account } : {}), co;
      try { co = stripe.initCheckoutElementsSdk({ clientSecret: p.secret, elementsOptions: { appearance: { theme: 'stripe', variables: { colorPrimary: getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#333', fontFamily: getComputedStyle(document.body).fontFamily } } } }); } catch (e) { err.textContent = @json(__('The payment form didn’t load. Please refresh the page.')); err.hidden = false; return; }
      co.on('change', function (s) { btn.disabled = !s.canConfirm; });
      co.loadActions().then(function (res) {
        if (res.type !== 'success') { err.textContent = @json(__('The payment form didn’t load. Please refresh the page.')); err.hidden = false; return; }
        co.createPaymentElement({ layout: { type: 'accordion', defaultCollapsed: false } }).mount('#sc-pay-el');
        paying = function () { btn.disabled = true; res.actions.confirm().then(function (x) { if (x.type === 'error') { err.textContent = x.error.message; err.hidden = false; btn.disabled = false; } }); };
      });
    };
    if (window.Stripe) { go(); } else { var sc = document.createElement('script'); sc.src = 'https://js.stripe.com/endive/stripe.js'; sc.onload = go; document.head.appendChild(sc); }
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault(); err.hidden = true;
    if (paying) { paying(); return; }
    if (box.dataset.fake === '1') { form.querySelector('[data-demo]').hidden = false; return; }
    var d = { spa_checkout: 1 }; new FormData(form).forEach(function (v, k) { d[k] = v; }); btn.disabled = true;
    fetch(box.dataset.post, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': box.dataset.token, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(d) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (res.j.pay) { btn.disabled = false; payHere(res.j.pay); return; }
        if (res.ok && res.j.ok) { done(res.j); return; }
        err.textContent = (res.j.errors ? Object.values(res.j.errors)[0][0] : '') || res.j.message || @json(__('Something went wrong. Please try again.')); err.hidden = false; btn.disabled = false;
      }).catch(function () { err.textContent = @json(__('No connection. Please try again.')); err.hidden = false; btn.disabled = false; });
  });
});
</script>
@endif
@include('site.partials.nstep')
