{{--
  Booking a treatment or session on the website's own page: the day, a free time, then the guest's details.
  BookSuite makes the booking through this page's address; when it's paid online, Stripe's card form shows here.
--}}
@php
  $sbOff = (array) ($r->setting('leisure_offline') ?: []);
  $sbAreas = $r->allows('leisure') ? array_values(array_filter(\App\Support\Leisure::enabled($r), fn ($k) => ! in_array($k, $sbOff, true))) : [];
  $sbSvc = $r->spaServices()->where('active', true)->whereIn('area', $sbAreas ?: ['-'])->find((int) request('service'));
  $sbToday = $r->wallNow()->format('Y-m-d');
  $sbBack = $bookingUrl('spa') ?? '#';
  $sbFake = $demo || $preview;
@endphp
@if (! $sbSvc)
  <p class="mform-ok">{{ __('Choose a treatment first.') }} <a href="{{ $sbBack }}">{{ __('See them all') }}</a></p>
@else
<div class="nstep" data-nspa data-slots="{{ $bsUrl(route('public.leisure.slots', $r)) }}" data-service="{{ $sbSvc->id }}" data-fake="{{ $sbFake ? 1 : 0 }}" data-post="{{ $sbFake ? '' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}">
  <div class="nstep-sum">
    <div><span class="nb-lbl">{{ __(\App\Support\Leisure::area($r, $sbSvc->area)['name']) }}</span><b>{{ $sbSvc->name }}</b>
      <p class="nstep-small" style="margin-top:4px">{{ $sbSvc->duration_min }} {{ __('minutes') }}@if ($sbSvc->price_pence) · {{ \App\Models\Booking::money((int) $sbSvc->price_pence) }}{{ $sbSvc->per_person ? ' ' . __('each') : '' }}@endif</p></div>
    <a class="btn line" href="{{ $sbBack }}">{{ __('Change') }}</a>
  </div>
  <div class="mform" data-pick>
    <div class="mform-row">
      <label><span>{{ __('Day') }}</span><input type="date" data-day min="{{ $sbToday }}" value="{{ $sbToday }}"></label>
      @if ($sbSvc->max_people > 1)<label><span>{{ __('People') }}</span><select data-people>@for ($n = 1; $n <= $sbSvc->max_people; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></label>@endif
    </div>
    <div><span class="nb-lbl">{{ __('Time') }}</span><p class="nstep-small" data-msg></p><div class="co-times" data-times></div></div>
  </div>
  <form class="mform" data-form hidden style="margin-top:22px">
    <p class="mform-ok" data-chosen></p>
    <label data-withbox hidden><span>{{ __('With') }}</span><select data-with></select></label>
    <div class="mform-row">
      <label><span>{{ __('Your name') }}</span><input name="name" required maxlength="120" autocomplete="name"></label>
      <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel"></label>
    </div>
    <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email"></label>
    @if ((int) $sbSvc->price_pence > 0 && \App\Support\Leisure::paysOnline($r, $sbSvc->area))@include('site.partials.naddress', ['baStyle' => 'site'])@endif
    <label><span>{{ __('Anything we should know? (optional)') }}</span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
    @if ($sbSvc->area === 'spa')<label><span>{{ __('Health notes for your therapist (optional)') }}</span><textarea name="medical" rows="2" maxlength="500"></textarea></label>@endif
    <label class="hp" aria-hidden="true">{{ __('Website') }}<input name="website" tabindex="-1" autocomplete="off"></label>
    <div id="sp-pay" data-pay hidden></div>
    <p class="mform-err" data-err role="alert" hidden></p>
    <button class="btn" type="submit" data-go>{{ __('Book') }}</button>
    @if ($sbFake)<p class="mform-demo" data-demo hidden>{{ __('This is a demo, so nothing was booked.') }}</p>@endif
  </form>
  <div class="nstep-done" data-done hidden><h3 data-dtitle></h3><p data-dmsg></p><div class="btns"><a class="btn" href="{{ request()->fullUrl() }}">{{ __('Book another time') }}</a><a class="btn line" href="{{ $sbBack }}">{{ __('Book another treatment') }}</a></div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-nspa]'); if (!box) { return; }
  var day = box.querySelector('[data-day]'), ppl = box.querySelector('[data-people]'), times = box.querySelector('[data-times]'), msg = box.querySelector('[data-msg]');
  var form = box.querySelector('[data-form]'), err = form.querySelector('[data-err]'), btn = form.querySelector('[data-go]'), chosen = null, seq = 0, jumped = false, paying = null;
  function load() {
    var n = ++seq; times.innerHTML = ''; msg.textContent = 'Finding times…'; form.hidden = true;
    fetch(box.dataset.slots + '?service=' + box.dataset.service + '&date=' + day.value + '&people=' + (ppl ? ppl.value : 1), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (n !== seq) { return; }
      if (!(d.slots || []).length && d.next && !jumped) { jumped = true; day.value = d.next; day.dispatchEvent(new Event('change')); return; }
      msg.textContent = (d.slots || []).length ? '' : (d.message || 'Nothing free that day.');
      (d.slots || []).forEach(function (s) { var b = document.createElement('button'); b.type = 'button'; b.textContent = s.time; b.onclick = function () { chosen = s.time; var wb = form.querySelector('[data-withbox]'), ws = form.querySelector('[data-with]'), st = s.staff || []; wb.hidden = st.length < 2; ws.innerHTML = '<option value="">Anyone free</option>' + st.map(function (x) { return '<option value="' + x.id + '">' + x.name.replace(/</g, '&lt;') + '</option>'; }).join(''); times.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); form.hidden = false; form.querySelector('[data-chosen]').textContent = new Date(day.value + 'T12:00:00').toLocaleDateString(document.documentElement.lang || 'en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + ' at ' + s.time + (ppl && +ppl.value > 1 ? ' · ' + ppl.value + ' people' : ''); form.scrollIntoView({ block: 'nearest' }); }; times.appendChild(b); });
    }).catch(function () { if (n === seq) { msg.textContent = 'Couldn’t load times. Please try again.'; } });
  }
  day.addEventListener('change', function () { jumped = true; load(); });
  if (ppl) { ppl.addEventListener('change', load); }
  function done(t, m) { form.hidden = true; box.querySelector('[data-pick]').hidden = true; var dn = box.querySelector('[data-done]'); dn.hidden = false; dn.querySelector('[data-dtitle]').textContent = t; dn.querySelector('[data-dmsg]').textContent = m; dn.scrollIntoView({ block: 'center' }); }
  // Paid online: Stripe's card form, here on the page, into the venue's own Stripe account.
  function payHere(p) {
    form.querySelectorAll('input, textarea').forEach(function (i) { i.readOnly = true; });
    var holder = form.querySelector('[data-pay]'); holder.hidden = false; holder.innerHTML = '<p class="nstep-small">Your time is held for 30 minutes while you pay. Payments are handled securely by Stripe.</p><div id="sp-pay-el"></div>';
    btn.textContent = 'Pay ' + p.amount; btn.disabled = true;
    var go = function () {
      var stripe = Stripe(p.pk, p.account ? { stripeAccount: p.account } : {}), co;
      try { co = stripe.initCheckoutElementsSdk({ clientSecret: p.secret, elementsOptions: { appearance: { theme: 'stripe', variables: { colorPrimary: getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#333', fontFamily: getComputedStyle(document.body).fontFamily } } } }); } catch (e) { err.textContent = 'The payment form didn’t load. Please refresh the page.'; err.hidden = false; return; }
      co.on('change', function (s) { btn.disabled = !s.canConfirm; });
      co.loadActions().then(function (res) {
        if (res.type !== 'success') { err.textContent = 'The payment form didn’t load. Please refresh the page.'; err.hidden = false; return; }
        co.createPaymentElement({ layout: { type: 'accordion', defaultCollapsed: false } }).mount('#sp-pay-el');
        paying = function () { btn.disabled = true; res.actions.confirm().then(function (x) { if (x.type === 'error') { err.textContent = x.error.message; err.hidden = false; btn.disabled = false; } }); };
      });
    };
    if (window.Stripe) { go(); } else { var sc = document.createElement('script'); sc.src = 'https://js.stripe.com/endive/stripe.js'; sc.onload = go; document.head.appendChild(sc); }
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault(); err.hidden = true;
    if (paying) { paying(); return; }
    if (box.dataset.fake === '1') { form.querySelector('[data-demo]').hidden = false; return; }
    var d = {}; new FormData(form).forEach(function (v, k) { d[k] = v; });
    d.service = +box.dataset.service; d.start = day.value + ' ' + chosen; d.people = ppl ? +ppl.value : 1; btn.disabled = true;
    var wsel = form.querySelector('[data-with]'); if (wsel && wsel.value) { d.staff_id = +wsel.value; }
    var tok = document.querySelector('meta[name=csrf-token]');
    fetch(box.dataset.post, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(d) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (res.j.pay) { btn.disabled = false; payHere(res.j.pay); return; }
        if (res.ok && res.j.ok) { done(res.j.title || 'You’re booked in', res.j.text || ''); return; }
        err.textContent = res.j.error || (res.j.errors ? Object.values(res.j.errors)[0][0] : '') || res.j.message || 'Something went wrong. Please try again.'; err.hidden = false; btn.disabled = false;
      }).catch(function () { err.textContent = 'No connection. Please try again.'; err.hidden = false; btn.disabled = false; });
  });
  load();
});
</script>
@endif
@include('site.partials.nstep')
