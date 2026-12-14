/*
 * BookSuite offline mode for the app pages (the calendar and friends).
 * - Keeps a copy of key pages on this device (see /sw.js).
 * - Shows a banner while the internet is down.
 * - Forms marked data-offline are saved on this device while offline and sent, in order,
 *   when the internet comes back. Anything the server turns down is listed so staff can sort it.
 */
(function () {
	if (!('fetch' in window)) { return; }
	var KEY = 'bs.q.forms', BAD = 'bs.q.failed';
	var store = {
		get: function (k) { try { return JSON.parse(localStorage.getItem(k) || '[]'); } catch (e) { return []; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
	};

	if ('serviceWorker' in navigator && location.protocol === 'https:') {
		navigator.serviceWorker.register('/sw.js').catch(function () {});
	}

	// ---- Banner ----------------------------------------------------------
	var bar = document.createElement('div');
	bar.className = 'offbar'; bar.hidden = true; bar.setAttribute('role', 'status');
	document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(bar); paint(); });
	var online = navigator.onLine;
	function paint() {
		var q = store.get(KEY), bad = store.get(BAD), html = '';
		if (!online) {
			html = '<b>You’re offline.</b> You’re seeing bookings as they were when the internet went down. ' +
				(q.length ? q.length + ' change' + (q.length === 1 ? '' : 's') + ' saved on this device, to send when you’re back online.' : 'Changes you make are saved on this device and sent when you’re back online.');
		} else if (q.length) {
			html = '<b>Back online.</b> Sending ' + q.length + ' saved change' + (q.length === 1 ? '' : 's') + '…';
		} else if (bad.length) {
			html = '<b>' + bad.length + ' change' + (bad.length === 1 ? '' : 's') + ' made offline couldn’t be saved.</b> <button type="button" data-offbad>See what</button> <button type="button" data-offclear>Dismiss</button>';
		}
		bar.innerHTML = html; bar.hidden = !html; bar.className = 'offbar' + (online ? (bad.length && !q.length ? ' bad' : ' ok') : '');
		var b = bar.querySelector('[data-offbad]');
		if (b) { b.addEventListener('click', function () { window.alert(bad.map(function (x) { return '• ' + x.label + ': ' + x.error; }).join('\n')); }); }
		var c = bar.querySelector('[data-offclear]');
		if (c) { c.addEventListener('click', function () { store.set(BAD, []); paint(); }); }
	}
	window.addEventListener('offline', function () { online = false; paint(); });
	window.addEventListener('online', function () { check(); });

	/** navigator.onLine can't be trusted on its own: Wi-Fi may be up with no internet behind it. */
	function check() {
		return fetch('/up?ts=' + Date.now(), { cache: 'no-store' }).then(function (r) {
			online = r.ok || r.status < 500; if (online) { flush(); } paint(); return online;
		}).catch(function () { online = false; paint(); return false; });
	}
	setInterval(check, 20000);
	window.BookSuiteOffline = { isOnline: function () { return online; }, check: check };

	// ---- Saving forms while offline --------------------------------------
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (e.defaultPrevented || !f.hasAttribute || !f.hasAttribute('data-offline') || online) { return; }
		e.preventDefault();
		var fields = [];
		new FormData(f).forEach(function (v, k) { if (k !== '_token' && typeof v === 'string') { fields.push([k, v]); } });
		var now = new Date(), hhmm = ('0' + now.getHours()).slice(-2) + ':' + ('0' + now.getMinutes()).slice(-2);
		fields.push(['offline_time', hhmm], ['offline_uid', Date.now().toString(36) + Math.random().toString(36).slice(2, 8)]);
		var q = store.get(KEY);
		q.push({ action: f.action, fields: fields, label: f.getAttribute('data-offline-label') || 'Change', at: now.toISOString() });
		store.set(KEY, q);
		// Show the change straight away on this screen.
		var kind = f.getAttribute('data-offline');
		if (kind === 'status') {
			var card = f.closest('[data-booking]') || f.closest('.bk') || f.parentNode;
			var acts = f.parentNode; acts.innerHTML = '<span class="badge offwait">' + (f.getAttribute('data-offline-done') || 'Saved') + ' · will sync</span>';
			if (card && card.classList) { card.classList.add('offchanged'); }
		} else if (kind === 'booking') {
			var bg = document.querySelector('[data-drawer-bg]'), dr = f.closest('[data-drawer]');
			if (dr) { dr.classList.remove('open'); } if (bg) { bg.classList.remove('open'); }
			f.reset();
			var list = document.querySelector('[data-offline-new]');
			if (list) {
				var get = function (k) { var x = fields.filter(function (p) { return p[0] === k; })[0]; return x ? x[1] : ''; };
				var li = document.createElement('div'); li.className = 'offnew';
				li.textContent = (get('source') === 'walkin' ? 'Walk-in at ' + hhmm : get('date') + ' ' + get('time')) + ' · ' + (get('name') || 'Guest') + ' · ' + get('party') + ' people · waiting to sync';
				list.hidden = false; list.appendChild(li);
			}
		}
		paint();
	}, false);

	var flushing = false;
	function flush() {
		if (flushing) { return; }
		var q = store.get(KEY); if (!q.length) { return; }
		flushing = true;
		var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
		var item = q[0], body = new FormData();
		body.append('_token', csrf);
		item.fields.forEach(function (p) { body.append(p[0], p[1]); });
		fetch(item.action, { method: 'POST', body: body, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Offline-Sync': '1' } })
			.then(function (r) {
				if (r.status === 419) { throw { stop: true }; } // session expired: wait for the page to reload
				return r.json().catch(function () { return {}; }).then(function (j) {
					var rest = store.get(KEY).slice(1); store.set(KEY, rest);
					if (!r.ok) {
						var msg = j.errors ? j.errors[Object.keys(j.errors)[0]][0] : (j.message || 'The server said no.');
						var bad = store.get(BAD); bad.push({ label: item.label, error: msg, at: item.at }); store.set(BAD, bad);
					}
				});
			})
			.then(function () { flushing = false; paint(); if (store.get(KEY).length) { flush(); } else if (document.querySelector('[data-offline-reload]')) { location.reload(); } },
				function (x) { flushing = false; if (x && x.stop) { location.reload(); return; } online = false; paint(); });
	}

	// Log out: forget saved pages and anything kept on this device.
	document.addEventListener('submit', function (e) {
		if (!/\/logout$/.test(e.target.action || '')) { return; }
		try { Object.keys(localStorage).forEach(function (k) { if (k.indexOf('bs.cache.') === 0) { localStorage.removeItem(k); } }); } catch (x) {}
		if (navigator.serviceWorker && navigator.serviceWorker.controller) { navigator.serviceWorker.controller.postMessage('forget'); }
	}, true);

	check();
})();
