/* BookSuite: checkout sums (several rooms, gift voucher, what's due now), "Add another room", and Apple Pay / Google Pay. */
(function () {
  var f = document.querySelector('form[data-pay]'); if (!f) { return; }
  var money = function (p) { return window.bsMoney ? window.bsMoney(p, true) : (p / 100).toFixed(2); };
  var items = []; try { items = JSON.parse(f.dataset.items || '[]'); } catch (e) { items = []; }
  var kind = f.dataset.paykind || 'none', pct = +f.dataset.pct || 0, firstNight = +f.dataset.firstnight || 0;
  var current = null, voucher = 0;
  // Treatments booked with the rooms and paid in the same payment (the voucher doesn't cover them).
  var spa = +f.dataset.spa || 0;
  if (f.dataset.room) { current = +f.dataset.room; }

  function dueFor(total) {
    if (kind === 'full') { return total; }
    if (kind === 'percent') { return Math.round(total * Math.max(1, Math.min(100, pct)) / 100); }
    if (kind === 'night') { return Math.min(total, firstNight); }
    return 0;
  }
  /** Same order as the server: the basket's rooms first, then this one; the voucher pays each room up to its cost. */
  function figures() {
    var list = items.slice();
    if (current !== null) { list.push({ total: current, due: dueFor(current) }); }
    var left = voucher, grand = 0, due = 0, used = 0;
    list.forEach(function (it) {
      var take = Math.min(left, it.total); left -= take; used += take;
      grand += it.total; due += Math.max(0, it.due - take);
    });
    return { grand: grand + spa, due: due + spa, used: used };
  }
  function render() {
    var x = figures();
    document.querySelectorAll('[data-grand]').forEach(function (o) { o.textContent = money(x.grand); });
    var vl = document.querySelector('[data-vline]');
    if (vl) { vl.hidden = !x.used; vl.querySelector('[data-vamount]').textContent = '−' + money(x.used); }
    var dl = document.querySelector('[data-dueline]');
    if (dl) { dl.hidden = x.due === 0 && !x.used; dl.querySelector('[data-due]').textContent = money(x.due); }
    if (express) { express.amount(x.due); }
  }
  window.bsPay = { current: function (t) { current = t; render(); } };

  // Gift voucher: checked here, used when booking.
  var vb = document.querySelector('[data-voucherbox]');
  if (vb) {
    var vin = vb.querySelector('input'), vmsg = document.querySelector('[data-vmsg]');
    var check = function () {
      var code = vin.value.trim();
      if (!code) { voucher = 0; vmsg.textContent = ''; render(); return; }
      vmsg.textContent = 'Checking…';
      fetch(vb.dataset.check + '?code=' + encodeURIComponent(code), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
        voucher = j.ok ? j.balance : 0; vmsg.textContent = j.ok ? j.label : j.message; vmsg.classList.toggle('bad', !j.ok); render();
      }).catch(function () { vmsg.textContent = 'Couldn’t check the code just now.'; });
    };
    vb.querySelector('[data-vapply]').addEventListener('click', check);
    vin.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); check(); } });
    if (vin.value.trim()) { check(); }
  }

  // "Add another room": keep this room in the basket and go back to the rooms.
  var add = f.querySelector('[data-addroom]');
  if (add) {
    add.addEventListener('click', function () { f.noValidate = true; f.action = add.dataset.url; f.submit(); });
  }

  // Apple Pay / Google Pay with Stripe's Express Checkout.
  var express = null;
  var box = document.querySelector('[data-express]');
  if (box && f.dataset.pk && window.Stripe) {
    var stripe = f.dataset.acct ? window.Stripe(f.dataset.pk, { stripeAccount: f.dataset.acct }) : window.Stripe(f.dataset.pk), start = Math.max(50, figures().due);
    var elements = stripe.elements({ mode: 'payment', amount: start, currency: f.dataset.currency, onBehalfOf: f.dataset.acct || undefined, appearance: { variables: { borderRadius: '99px' } } });
    var ece = elements.create('expressCheckout', { emailRequired: true, phoneNumberRequired: true, billingAddressRequired: true, buttonType: { applePay: 'book', googlePay: 'book' }, buttonHeight: 48 });
    ece.mount('#bs-express');
    var avail = false;
    ece.on('ready', function (e) { avail = !!(e.availablePaymentMethods && (e.availablePaymentMethods.applePay || e.availablePaymentMethods.googlePay)); box.hidden = !avail || figures().due < 50; });
    ece.on('click', function (e) {
      var x = figures();
      if (x.due < 50) { return; }
      e.resolve({});
    });
    ece.on('confirm', function (ev) {
      var err = document.querySelector('[data-vmsg]');
      var fail = function (msg) { ev.paymentFailed && ev.paymentFailed({ reason: 'fail' }); alertBox(msg); };
      elements.submit().then(function (r) {
        if (r.error) { fail(r.error.message); return; }
        var bd = ev.billingDetails || {}, name = (bd.name || '').trim().split(/\s+/);
        var set = function (n, v) { var i = f.querySelector('[name="' + n + '"]'); if (i && v && !i.value) { i.value = v; } };
        set('email', bd.email); set('phone', bd.phone); set('first_name', name[0]); set('last_name', name.slice(1).join(' '));
        var ad = bd.address || {}; set('address', [ad.line1, ad.line2].filter(Boolean).join(', ')); set('town', ad.city); set('postcode', ad.postal_code);
        var body = new FormData(f); body.set('express', '1'); body.set('terms', '1');
        fetch(f.action, { method: 'POST', body: body, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (res) { return res.json().then(function (j) { return [res.status, j]; }); })
          .then(function (a) {
            var j = a[1];
            if (a[0] >= 400) { fail((j.errors && Object.values(j.errors)[0][0]) || j.message || 'Something went wrong.'); return; }
            if (j.done) { location.href = j.done; return; }
            stripe.confirmPayment({ elements: elements, clientSecret: j.client_secret, confirmParams: { return_url: j.return_url } }).then(function (c) { if (c.error) { fail(c.error.message); } });
          }).catch(function () { fail('Couldn’t reach us. Please try again.'); });
      });
    });
    express = { amount: function (n) { try { elements.update({ amount: Math.max(50, n) }); } catch (e) {} box.hidden = !avail || n < 50; } };
  }
  function alertBox(msg) {
    var p = document.querySelector('[data-payerr]');
    if (!p) { p = document.createElement('p'); p.className = 'err'; p.setAttribute('data-payerr', ''); (box || f).insertAdjacentElement('afterend', p); }
    p.textContent = msg;
  }
  render();
})();
