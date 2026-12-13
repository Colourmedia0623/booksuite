/* BookSuite: the diner's booking form (standalone page and website widget). */
(function () {
	'use strict';
	var root = document.querySelector('[data-book]');
	if (!root) { return; }
	var $ = function (s) { return root.querySelector(s); };
	var $$ = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
	var party = parseInt(root.getAttribute('data-party-start'), 10) || 2, time = null, deposit = 0, seq = 0;
	var minutes = 0, picked = false, autoJumps = 0;
	/** Move to another day: the Modern layout redraws its week strip too. */
	function goTo(s) {
		if (window.bmPick) { window.bmPick(s); return; }
		date.value = s; date.dispatchEvent(new Event('change'));
	}
	var date = $('[data-date]'), times = $('[data-times]'), msg = $('[data-msg]');
	var pick = $('[data-step=pick]'), form = $('[data-step=details]'), done = $('[data-step=done]');
	if (!pick) { return; }

	// Inside a website widget: tell the parent page how tall we are.
	function fit() {
		if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); }
	}
	window.addEventListener('load', fit);
	if (window.ResizeObserver) { new ResizeObserver(fit).observe(document.body); }

	function nice(hm) {
		var h = +hm.slice(0, 2), m = hm.slice(3);
		return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? 'am' : 'pm');
	}
	var CUR = (function () { try { return JSON.parse(document.querySelector('meta[name="bs-money"]').content); } catch (e) { return { s: '£', b: true, d: '.', t: ',', sp: false }; } })();
	function fmtMoney(p, keep2) { var neg = p < 0; p = Math.abs(p || 0); var whole = Math.floor(p / 100), cents = p % 100; var n = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, CUR.t) + (keep2 || cents ? CUR.d + (cents < 10 ? '0' : '') + cents : ''); return (neg ? '−' : '') + (CUR.b ? CUR.s + (CUR.sp || /^[A-Za-z]{2,}$/.test(CUR.s) ? ' ' : '') + n : n + ' ' + CUR.s); }
	function money(p) { return fmtMoney(p, false); }

	function load() {
		var n = ++seq;
		time = null;
		times.innerHTML = '';
		msg.textContent = 'Finding tables…';
		fetch(root.getAttribute('data-slots') + '?date=' + encodeURIComponent(date.value) + '&party=' + party, { headers: { Accept: 'application/json' } })
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (n !== seq) { return; }
				deposit = d.deposit || 0; minutes = d.minutes || 0;
				var rb = root.querySelector('[data-returnby]'); if (rb) { rb.hidden = true; }
				var bar = root.querySelector('[data-reservebar]'); if (bar) { bar.hidden = true; }
				var any = false;
				(d.slots || []).forEach(function (s) {
					var b = document.createElement('button');
					b.type = 'button'; b.className = 'slot'; b.textContent = nice(s.time); b.disabled = !s.ok;
					if (s.ok) { any = true; }
					b.addEventListener('click', function () { choose(s.time, b); });
					times.appendChild(b);
				});
				msg.textContent = d.message || (any ? '' : 'No times available.');
				// Nothing free: on the first look, go straight to the next day with a table; after that, offer it.
				if (!any && d.next) {
					if (!picked && autoJumps < 1) { autoJumps++; goTo(d.next); return; }
					var nx = document.createElement('button'); nx.type = 'button'; nx.className = 'btn btn-ghost btn-sm bm-nextday';
					nx.textContent = 'Next available: ' + new Date(d.next + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
					nx.addEventListener('click', function () { goTo(d.next); });
					msg.appendChild(document.createTextNode(' ')); msg.appendChild(nx);
				}
				if (d.waitlist) {
					var wl = document.createElement('a');
					wl.href = d.waitlist; wl.className = 'btn btn-ghost btn-sm'; wl.style.marginLeft = any ? '0' : '8px';
					wl.textContent = any ? 'Time you want is full? Join the waitlist' : 'Join the waitlist';
					if (any) { msg.textContent = ''; }
					msg.appendChild(wl);
				}
				fit();
			})
			.catch(function () { if (n === seq) { msg.textContent = 'Couldn’t load times. Please try again.'; } });
	}

	function choose(t, btn) {
		time = t;
		$$('.slot').forEach(function (b) { b.classList.toggle('on', b === btn); });
		var d = new Date(date.value + 'T12:00:00');
		$('[data-chosen]').textContent = party + (party === 1 ? ' person' : ' people') + ' · ' + d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + ' at ' + nice(t);
		var dep = $('[data-deposit]');
		var agree = $('[data-agree]');
		if (agree && agree.getAttribute('data-agree-mode') === 'deposit') { agree.hidden = !deposit; }
		if (deposit) {
			dep.hidden = false;
			dep.textContent = 'A deposit of ' + money(deposit) + ' secures this table. You’ll pay securely on the next page.';
			$('[data-submit]').textContent = 'Continue to deposit';
		} else {
			dep.hidden = true;
			$('[data-submit]').textContent = 'Confirm booking';
		}
		// The Modern layout keeps guests on this step (to add notes) until they press Reserve.
		var bar = root.querySelector('[data-reservebar]');
		if (bar) {
			bar.hidden = false;
			var back = root.querySelector('[data-returnby]');
			if (back && minutes) {
				var p = t.split(':'), m = +p[0] * 60 + +p[1] + minutes;
				back.hidden = false; back.querySelector('b').textContent = nice(pad2(Math.floor(m / 60) % 24) + ':' + pad2(m % 60));
			}
			return;
		}
		goDetails();
	}
	function pad2(n) { return (n < 10 ? '0' : '') + n; }
	function goDetails() {
		pick.hidden = true; form.hidden = false;
		var bar = root.querySelector('[data-reservebar]'); if (bar) { bar.hidden = true; }
		window.scrollTo(0, 0);
		form.querySelector('input[name=name]').focus();
		fit();
	}
	var reserve = root.querySelector('[data-reserve]');
	if (reserve) { reserve.addEventListener('click', function () { if (time) { goDetails(); } }); }

	$$('[data-party] button').forEach(function (b) {
		b.addEventListener('click', function () {
			party = +b.getAttribute('data-n');
			$$('[data-party] button').forEach(function (x) { x.classList.toggle('on', x === b); });
			var more = $('[data-more]'); if (more) { more.value = ''; }
			load();
		});
	});
	var more = $('[data-more]');
	if (more) {
		more.addEventListener('change', function () {
			if (!more.value) { return; }
			party = +more.value;
			$$('[data-party] button').forEach(function (x) { x.classList.remove('on'); });
			load();
		});
	}
	date.addEventListener('change', function (e) { if (e.isTrusted || window.bmPicked) { picked = true; } load(); });
	$('[data-back]').addEventListener('click', function () { form.hidden = true; pick.hidden = false; var bar = root.querySelector('[data-reservebar]'); if (bar && time) { bar.hidden = false; } fit(); });

	form.addEventListener('submit', function (e) {
		var ag = $('[data-agree]');
		if (ag && !ag.hidden && !ag.querySelector('input').checked) {
			e.preventDefault();
			var er = $('[data-err]'); er.textContent = 'Please tick to agree to the booking policy.'; er.hidden = false;
			return;
		}
		e.preventDefault();
		var err = $('[data-err]'), btn = $('[data-submit]'), label = btn.textContent;
		err.hidden = true; btn.disabled = true; btn.textContent = 'Booking…';
		var body = new FormData(form);
		body.append('date', date.value); body.append('time', time); body.append('party', party); body.append('src', root.getAttribute('data-src'));
		fetch(root.getAttribute('data-post'), { method: 'POST', body: body, headers: { Accept: 'application/json' } })
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (d.redirect) {
					try { window.top.location.href = d.redirect; } catch (x) { window.open(d.redirect, '_blank'); }
					return;
				}
				if (d.ok) {
					form.hidden = true; done.hidden = false;
					$('[data-done-title]').textContent = d.title;
					$('[data-done-msg]').textContent = d.message;
					$('[data-done-link]').href = d.manage;
					if (window.parent !== window) { $('[data-done-link]').target = '_blank'; }
					fit();
					return;
				}
				err.hidden = false; err.textContent = d.error || (d.message || 'Something went wrong. Please try again.');
				if (d.taken) { form.hidden = true; pick.hidden = false; load(); setTimeout(function () { msg.textContent = d.error; }, 900); }
				btn.disabled = false; btn.textContent = label; fit();
			})
			.catch(function () { err.hidden = false; err.textContent = 'Couldn’t send your booking. Please check your connection and try again.'; btn.disabled = false; btn.textContent = label; });
	});

	load();
})();
