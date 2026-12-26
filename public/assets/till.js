/* BookSuite till. Everything goes through the server: the browser never decides a price. */
(function () {
	var root = document.getElementById('till');
	if (!root) { return; }
	var base = root.getAttribute('data-base');
	var csrf = document.querySelector('meta[name=csrf-token]').content;
	var S = { state: null, check: null, menu: 0, section: null, pin: '', idleTimer: null, sale: null, split: {}, splitBack: null };
	var $ = function (s, el) { return (el || root).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
	var dlg = $('[data-dlg]'), dlgForm = $('[data-dlgform]');
	var CUR = (function () { try { return JSON.parse(document.querySelector('meta[name="bs-money"]').content); } catch (e) { return { s: '£', b: true, d: '.', t: ',', sp: false }; } })();
	function fmtMoney(p, keep2) { var neg = p < 0; p = Math.abs(p || 0); var whole = Math.floor(p / 100), cents = p % 100; var n = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, CUR.t) + (keep2 || cents ? CUR.d + (cents < 10 ? '0' : '') + cents : ''); return (neg ? '−' : '') + (CUR.b ? CUR.s + (CUR.sp || /^[A-Za-z]{2,}$/.test(CUR.s) ? ' ' : '') + n : n + ' ' + CUR.s); }
	function money(p) { return fmtMoney(p, true); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function toast(msg, bad) {
		var t = $('[data-toast]'); t.textContent = msg; t.className = 'ttoast' + (bad ? ' bad' : ''); t.hidden = false;
		clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 2600);
	}

	// ---- Server calls (with offline mode) -----------------------------------
	// If the internet drops, the till keeps working on this device: bills, dishes, sending and
	// payments by card machine or cash are saved here and sent to BookSuite, in order, when it's back.
	var DEV = (function () { var v = null; try { v = localStorage.getItem('bs.device'); if (!v) { v = Math.random().toString(36).slice(2, 8); localStorage.setItem('bs.device', v); } } catch (e) {} return (v || 'x').replace(/[^a-z0-9]/g, ''); })();
	var CKEY = 'bs.cache.till.' + base, QKEY = 'bs.q.till.' + base, PKEY = 'bs.cache.tillpin.' + base;
	function ld(k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v == null ? d : v; } catch (e) { return d; } }
	function sv(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
	var Off = { on: false, c: ld(CKEY, { state: null, checks: {}, seq: 0, problems: [] }), q: ld(QKEY, []), staff: null, lastTry: 0, syncing: null, lastOpen: 0, wrong: 0, waitUntil: 0 };
	if (!Off.c.checks) { Off.c.checks = {}; }
	function netErr() { var e = new Error('offline'); e.network = true; return e; }

	function net(method, path, body, ms) {
		var ctl = window.AbortController ? new AbortController() : null, t = ctl ? setTimeout(function () { ctl.abort(); }, ms || 10000) : null;
		return fetch(base + path, {
			method: method,
			headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Till': String(tillId() || '') },
			body: body ? JSON.stringify(body) : undefined,
			credentials: 'same-origin', cache: 'no-store', signal: ctl ? ctl.signal : undefined,
		}).then(function (r) {
			clearTimeout(t);
			if (r.status === 502 || r.status === 503 || r.status === 504) { throw netErr(); }
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.status === 423) { showLock(); throw new Error('locked'); }
				if (r.status === 419) { location.reload(); throw new Error('expired'); }
				if (!r.ok) { var e = new Error(firstError(j)); e.data = j; e.status = r.status; throw e; }
				return j;
			});
		}, function () { clearTimeout(t); throw netErr(); });
	}
	function api(method, path, body) {
		function viaNet() { return net(method, path, body).then(function (j) { keep(path, j); return j; }); }
		if (Off.on || Off.q.length) {
			return goOnline().then(function (ok) { return ok ? viaNet().catch(function (e) { if (e.network) { offline(true); return local(method, path, body); } throw e; }) : local(method, path, body); });
		}
		return viaNet().catch(function (e) { if (e.network) { offline(true); return local(method, path, body); } throw e; });
	}
	function firstError(j) {
		if (j && j.errors) { var k = Object.keys(j.errors)[0]; return j.errors[k][0]; }
		return (j && j.message) || 'Something went wrong. Please try again.';
	}

	/** Keep what the server tells us, so the till can carry on if the internet drops. */
	function keep(path, j) {
		if (!j) { return; }
		if ((path === '/state' || path === '/unlock') && !j.locked && j.tables) { Off.c.state = j; Off.staff = j.staff; prunePins(j); fetchOpen(false); }
		if (j.check) { if (j.check.status === 'open') { j.check._disc = null; Off.c.checks[j.check.id] = j.check; } else { delete Off.c.checks[j.check.id]; } }
		var m = path.match(/^\/checks\/(\d+)\/void$/); if (m && j.closed) { delete Off.c.checks[m[1]]; }
		sv(CKEY, Off.c);
	}
	function fetchOpen(force) {
		if (!force && Date.now() - Off.lastOpen < 60000) { return Promise.resolve(); }
		Off.lastOpen = Date.now();
		return net('GET', '/open', null, 15000).then(function (j) {
			if (Off.q.length) { return; } // don't overwrite bills changed offline that haven't synced yet
			Off.c.checks = {}; (j.checks || []).forEach(function (c) { Off.c.checks[c.id] = c; }); sv(CKEY, Off.c);
		}).catch(function () {});
	}

	function offline(on) {
		if (on && !Off.on && S.state && S.state.staff) { Off.staff = S.state.staff; }
		Off.on = on; paintOff();
	}
	function paintOff() {
		var el = $('[data-off]'); if (!el) { return; }
		var n = Off.q.length, probs = Off.c.problems || [], html = '', s = function (k) { return k === 1 ? '' : 's'; };
		if (Off.on) {
			html = '<b>Offline.</b> The till keeps working on this device' + (n ? '. ' + n + ' change' + s(n) + ' to send when the internet’s back.' : '.') + ' Tell the kitchen what you send, as their screen won’t get it. Paying on a phone is paused.';
		} else if (n) {
			html = '<b>Back online.</b> Sending ' + n + ' change' + s(n) + ' made offline…';
		} else if (probs.length) {
			html = '<b>' + probs.length + ' change' + s(probs.length) + ' made offline need' + (probs.length === 1 ? 's' : '') + ' checking.</b> <button type="button" data-offsee>See what</button>';
		}
		el.innerHTML = html; el.hidden = !html; el.className = 'toff' + (Off.on ? '' : (n ? ' ok' : ' bad'));
		var b = $('[data-offsee]', el);
		if (b) {
			b.addEventListener('click', function () {
				ask({ title: 'Offline changes to check', text: 'These were made while the internet was down and BookSuite couldn’t save them as they were. Please sort them out on the bills.', html: '<ul class="offlist">' + probs.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') + '</ul>', ok: 'Done, clear the list' })
					.then(function (v) { if (v) { Off.c.problems = []; sv(CKEY, Off.c); paintOff(); } });
			});
		}
	}

	/** Back online? Send anything saved first, in order. Resolves true when the server is reachable. */
	function goOnline() {
		if (Off.syncing) { return Off.syncing; }
		if (Off.on && Date.now() - Off.lastTry < 8000) { return Promise.resolve(false); }
		Off.lastTry = Date.now();
		Off.syncing = (Off.q.length ? pushQueue() : net('GET', '/state', null, 5000).then(function (j) { keep('/state', j); return true; }))
			.then(function (ok) { if (ok) { offline(false); } return ok; }, function (e) { if (e && e.network) { offline(true); return false; } offline(false); return true; })
			.then(function (ok) { Off.syncing = null; return ok; });
		return Off.syncing;
	}
	function pushQueue() {
		var ops = Off.q.slice(0, 400), sent = ops.length;
		paintOff();
		return net('POST', '/sync', { ops: ops }, 60000).then(function (j) {
			var done = {}; (j.done || []).forEach(function (u) { done[u] = 1; });
			var ch = j.checks || {}, it = j.items || {};
			Off.q = Off.q.filter(function (o) { return !done[o.uid]; }).map(function (o) {
				if (ch[o.check]) { o.check = ch[o.check]; } if (it[o.item]) { o.item = it[o.item]; } return o;
			});
			sv(QKEY, Off.q);
			if (j.problems && j.problems.length) { Off.c.problems = (Off.c.problems || []).concat(j.problems); }
			if (S.check && ch[S.check.id]) { S.check.id = ch[S.check.id]; }
			if (Off.q.length) { return pushQueue(); }
			Off.lastOpen = 0;
			return fetchOpen(true).then(function () {
				offline(false);
				toast('Back online. ' + sent + ' offline change' + (sent === 1 ? '' : 's') + ' saved.');
				if (S.check) {
					if (typeof S.check.id === 'number' || /^\d+$/.test(S.check.id)) { openCheck(S.check.id); } else { S.check = null; refresh(); show('tables'); }
				} else if (S.state) { refresh(); }
				return true;
			});
		});
	}

	// ---- PINs offline ----------------------------------------------------
	// When someone unlocks online, a one-way fingerprint of their PIN is kept on this device,
	// so they can unlock it again while offline. The PIN itself is never stored.
	function pinHash(pin) {
		if (!window.crypto || !crypto.subtle || !window.TextEncoder) { return Promise.resolve(null); }
		var salt = ld('bs.cache.tillsalt', null);
		if (!salt) { salt = Math.random().toString(36).slice(2) + Date.now().toString(36); sv('bs.cache.tillsalt', salt); }
		var enc = new TextEncoder();
		return crypto.subtle.importKey('raw', enc.encode(pin), 'PBKDF2', false, ['deriveBits'])
			.then(function (k) { return crypto.subtle.deriveBits({ name: 'PBKDF2', salt: enc.encode(salt + '|' + base), iterations: 150000, hash: 'SHA-256' }, k, 256); })
			.then(function (bits) { return Array.prototype.map.call(new Uint8Array(bits), function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); })
			.catch(function () { return null; });
	}
	function rememberPin(pin, staff) {
		pinHash(pin).then(function (h) { if (!h) { return; } var p = ld(PKEY, {}); p[staff.id] = { h: h, name: staff.name, manager: !!staff.manager }; sv(PKEY, p); });
	}
	function prunePins(st) {
		if (!st.offline || !st.offline.staff) { return; }
		var p = ld(PKEY, {}), keepIds = {}, changed = false;
		st.offline.staff.forEach(function (s) { keepIds[s.id] = s; });
		Object.keys(p).forEach(function (id) { if (!keepIds[id]) { delete p[id]; changed = true; } else if (p[id].manager !== keepIds[id].manager) { p[id].manager = keepIds[id].manager; changed = true; } });
		if (changed) { sv(PKEY, p); }
	}
	function whoseP(pin) {
		return pinHash(pin).then(function (h) {
			var p = ld(PKEY, {}), hit = null;
			Object.keys(p).forEach(function (id) { if (h && p[id].h === h) { hit = { id: +id, name: p[id].name, manager: p[id].manager }; } });
			return hit;
		});
	}

	// ---- The till, offline -------------------------------------------------
	function bad(msg, field) { var e = new Error(msg); e.data = { errors: {} }; e.data.errors[field || 'offline'] = [msg]; e.status = 422; return e; }
	function vals() { return Object.keys(Off.c.checks).map(function (k) { return Off.c.checks[k]; }).filter(function (c) { return c.status === 'open'; }); }
	function nid(p) { Off.c.seq = (Off.c.seq || 0) + 1; return p + DEV + '_' + Off.c.seq.toString(36); }
	function calc(c) {
		var sub = 0;
		c.items.forEach(function (i) { if (i.status !== 'void') { sub += i.qty * i.unit; } });
		if (c._disc == null) { c._disc = c.discount || 0; }
		c.subtotal = sub; c.discount = Math.min(sub, c._disc);
		c.service = Math.round((sub - c.discount) * (+c.service_percent || 0) / 100);
		c.total = sub - c.discount + c.service;
		c.paid = (c.payments || []).reduce(function (a, p) { return a + (p.status === 'done' ? p.amount : 0); }, 0);
		c.due = Math.max(0, c.total - c.paid);
		c.items.sort(function (a, b) { return a.course - b.course; });
		return c;
	}
	function queue(op, c, data, x) {
		Off.c.seq = (Off.c.seq || 0) + 1;
		Off.q.push(Object.assign({ uid: DEV + Date.now().toString(36) + Off.c.seq.toString(36), op: op, check: c ? c.id : null, data: data || {}, staff: Off.staff.id, till: tillId(), at: new Date().toISOString(), label: c ? c.label : null }, x || {}));
		sv(QKEY, Off.q); sv(CKEY, Off.c); paintOff();
	}
	function localState() {
		if (!Off.staff) { return { locked: true, hasStaff: true }; }
		var s = JSON.parse(JSON.stringify(Off.c.state)); s.locked = false; s.staff = Off.staff;
		var open = vals();
		s.tables.forEach(function (t) {
			var c = open.filter(function (x) { return String(x.table_id) === String(t.id); })[0];
			t.check = c ? { id: c.id, total: calc(c).total, covers: c.covers, held: c.items.filter(function (i) { return i.status === 'held'; }).length, mins: c.opened ? Math.max(0, Math.round((Date.now() - Date.parse(c.opened)) / 60000)) : 0 } : null;
		});
		s.tabs = open.filter(function (c) { return !c.table_id; }).map(function (c) { return { id: c.id, label: c.label, total: calc(c).total }; });
		return s;
	}
	function local(method, path, b) {
		b = b || {};
		if (path === '/unlock') {
			if (Date.now() < Off.waitUntil) { return Promise.reject(new Error('Too many tries. Wait a minute and try again.')); }
			if (!Off.c.state) { return Promise.reject(new Error('The internet is down and this till hasn’t been used online yet, so it can’t open.')); }
			return whoseP(String(b.pin || '')).then(function (s) {
				if (!s) {
					Off.wrong++; if (Off.wrong >= 6) { Off.wrong = 0; Off.waitUntil = Date.now() + 60000; }
					throw new Error('That PIN isn’t right. While offline, only people who have used this till online before can unlock it.');
				}
				Off.wrong = 0; Off.staff = s; return localState();
			});
		}
		var pinCheck = b.pin ? whoseP(String(b.pin)) : Promise.resolve(null);
		return pinCheck.then(function (appr) { return L(method, path, b, appr); });
	}
	function L(method, path, b, appr) {
		var m, st = Off.c.state, o = (st && st.offline) || {};
		if (path === '/state') { return st ? localState() : { locked: true, hasStaff: true }; }
		if (path === '/lock') { Off.staff = null; return { locked: true }; }
		if (!Off.staff) { showLock(); throw new Error('locked'); }
		if (!st) { throw bad('The till hasn’t been used online on this device yet, so it can’t work offline.'); }
		function manager() {
			if (Off.staff.manager) { return null; }
			if (appr && appr.manager) { return appr.id; }
			throw bad(appr ? 'That isn’t a manager’s PIN.' : 'A manager needs to enter their PIN for this.', 'manager');
		}
		function get(id) {
			var c = Off.c.checks[id];
			if (!c || c.status !== 'open') { throw bad('This bill isn’t saved on this device, so it can’t be opened while offline. It’ll be back when the internet is.'); }
			return c;
		}
		function reply(c, extra) { return Object.assign({ check: calc(c) }, extra || {}); }

		if (method === 'POST' && path === '/checks') {
			var tid = b.table_id ? +b.table_id : null;
			if (tid) { var have = vals().filter(function (x) { return +x.table_id === tid; })[0]; if (have) { return reply(have); } }
			var t = tid ? st.tables.filter(function (x) { return x.id === tid; })[0] : null, covers = Math.max(0, Math.min(200, +b.covers || 0));
			var sp = o.serviceOn ? ((o.serviceMin === 0 || covers >= o.serviceMin) ? o.servicePercent : 0) : (o.posService || 0);
			var c = { id: nid('L'), number: 'new', label: t ? t.name : (b.name || 'Bill (offline)'), table_id: t ? t.id : null, name: b.name || null, covers: covers, status: 'open', guest: null,
				items: [], payments: [], service_percent: sp, discount_note: null, _disc: 0, opened: new Date().toISOString() };
			Off.c.checks[c.id] = c;
			queue('open', c, { table_id: tid, covers: covers, name: b.name || null }, { ref: c.id, check: null });
			return reply(c);
		}
		if ((m = path.match(/^\/checks\/([^/]+)$/))) { return reply(get(m[1])); }
		if ((m = path.match(/^\/checks\/([^/]+)\/(\w+)$/))) {
			var ck = get(m[1]), what = m[2], line, mid;
			if (what === 'items') {
				var mi = null;
				st.menus.forEach(function (mm) { mm.sections.forEach(function (ss) { ss.items.forEach(function (x) { if (x.id === +b.item_id) { mi = x; } }); }); });
				if (!mi) { throw bad('That isn’t on the menu.'); }
				if (!mi.available) { throw bad(mi.name + ' is marked sold out.'); }
				var unit = mi.price, names = [];
				(b.opts || []).forEach(function (pr) { var g = mi.options[pr[0]], ch = g && g.choices[pr[1]]; if (ch) { unit += +ch.price_pence || 0; names.push(ch.name); } });
				var course = [1, 2, 3, 9].indexOf(+b.course) > -1 ? +b.course : (mi.course || 2);
				line = { id: nid('i'), name: mi.name, qty: Math.max(1, +b.qty || 1), unit: unit, course: course, options: names.length ? names : null, notes: b.notes || null, seat: b.seat || null, status: course === 9 ? 'sent' : 'held' };
				ck.items.push(line);
				queue('add', ck, { item_id: mi.id, qty: line.qty, opts: b.opts || [], notes: b.notes || null, seat: b.seat || null, course: b.course || null }, { ref: line.id });
				return reply(ck);
			}
			if (what === 'products') {
				var pr = (st.products || []).filter(function (x) { return x.id === +b.product_id; })[0];
				if (!pr) { throw bad('That product isn’t for sale on the till.'); }
				line = { id: nid('i'), name: pr.name, qty: Math.max(1, +b.qty || 1), unit: pr.price, course: ['beer', 'wine', 'spirits', 'soft', 'hot'].indexOf(pr.kind) > -1 ? 9 : 2, options: null, notes: null, seat: null, status: 'sent' };
				ck.items.push(line);
				queue('product', ck, { product_id: pr.id, qty: line.qty }, { ref: line.id });
				return reply(ck);
			}
			if (what === 'spa') { throw bad('Spa treatments need the internet. Try again when the till is back online.'); }
			if (what === 'custom') {
				mid = manager();
				line = { id: nid('i'), name: String(b.name || 'Item').slice(0, 120), qty: 1, unit: Math.round((+b.price || 0) * 100), course: 2, options: null, notes: null, seat: null, status: 'sent' };
				ck.items.push(line);
				queue('custom', ck, { name: line.name, pence: line.unit, vat: b.vat != null && b.vat !== '' ? +b.vat : (S.state.tax ? +S.state.tax.default : 20) }, { ref: line.id, approver: mid });
				return reply(ck);
			}
			if (what === 'send') {
				var sent = ck.items.filter(function (i) { return i.status === 'held' && (!b.course || i.course === +b.course); });
				sent.forEach(function (i) { i.status = 'sent'; });
				if (sent.length) { queue('send', ck, { course: b.course || null }); kitchenNote(ck, sent); }
				return reply(ck, { sent: sent.reduce(function (a, i) { return a + i.qty; }, 0) });
			}
			if (what === 'discount') {
				calc(ck);
				var amt = b.percent != null ? Math.round(ck.subtotal * Math.max(0, Math.min(100, +b.percent)) / 100) : Math.round((+b.amount || 0) * 100);
				amt = Math.min(amt, ck.subtotal);
				mid = (o.staffDiscount || amt === 0) ? null : manager();
				ck._disc = amt; ck.discount_note = b.note || (b.percent != null ? b.percent + '% off' : null);
				queue('discount', ck, b.percent != null ? { percent: +b.percent, note: b.note || null } : { pence: amt, note: b.note || null }, { approver: mid });
				return reply(ck);
			}
			if (what === 'service') { ck.service_percent = Math.max(0, Math.min(25, +b.percent || 0)); queue('service', ck, { percent: ck.service_percent }); return reply(ck); }
			if (what === 'details') {
				if (b.covers != null) { ck.covers = Math.max(0, Math.min(200, +b.covers || 0)); }
				if (b.name != null) { ck.name = b.name; if (!ck.table_id) { ck.label = b.name || ck.label; } }
				queue('details', ck, { covers: b.covers, name: b.name }); return reply(ck);
			}
			if (what === 'move') {
				var to = b.table_id ? +b.table_id : null, tt = to ? st.tables.filter(function (x) { return x.id === to; })[0] : null;
				if (to && vals().some(function (x) { return +x.table_id === to && x.id !== ck.id; })) { throw bad((tt ? tt.name : 'That table') + ' already has an open bill.'); }
				ck.table_id = to; ck.label = tt ? tt.name : (ck.name || 'Bill (offline)');
				queue('move', ck, { table_id: to }); return reply(ck);
			}
			if (what === 'void') {
				calc(ck);
				if (ck.paid > 0) { throw bad('This bill has payments on it. Refund them first.'); }
				var hasSent = ck.items.some(function (i) { return i.status === 'sent'; });
				mid = hasSent ? manager() : null;
				if (hasSent && !b.reason) { throw bad('Say why the bill is being cancelled.', 'reason'); }
				ck.status = 'void'; delete Off.c.checks[ck.id];
				queue('voidcheck', ck, { reason: b.reason || null }, { approver: mid });
				return { closed: true };
			}
			if (what === 'pay') {
				calc(ck);
				var amount = Math.max(0, Math.min(+b.amount || 0, ck.due)), tip = Math.max(0, +b.tip || 0);
				if (!amount && !tip) { throw bad('Nothing to pay on this bill.'); }
				ck.payments.push({ id: nid('p'), method: b.method === 'cash' ? 'cash' : 'card', amount: amount, tip: tip, status: 'done' });
				calc(ck);
				queue('pay', ck, { method: b.method, amount: amount, tip: tip, tendered: b.tendered || null });
				if (ck.due <= 0) { ck.status = 'paid'; delete Off.c.checks[ck.id]; sv(CKEY, Off.c); }
				return { check: ck };
			}
			if (what === 'paylink') { throw bad('Paying on a phone needs the internet. Use the card machine or cash for now.'); }
		}
		if ((m = path.match(/^\/items\/([^/]+)\/(qty|void)$/))) {
			var host = null, item = null;
			vals().forEach(function (c) { c.items.forEach(function (i) { if (String(i.id) === m[1]) { host = c; item = i; } }); });
			if (!item) { throw bad('That line isn’t saved on this device.'); }
			if (m[2] === 'qty') {
				if (item.status !== 'held') { throw bad('This has gone to the kitchen. Void it instead.', 'qty'); }
				var q = Math.max(0, Math.min(99, +b.qty || 0));
				if (q) { item.qty = q; } else { host.items.splice(host.items.indexOf(item), 1); }
				queue('qty', host, { qty: q }, { item: item.id });
				return reply(host);
			}
			if (item.status === 'held') { host.items.splice(host.items.indexOf(item), 1); queue('void', host, {}, { item: item.id }); return reply(host); }
			if (item.status === 'void') { return reply(host); }
			if (!b.reason) { throw bad('Say why it’s being taken off (e.g. sent back, wrong order).', 'reason'); }
			mid = manager();
			item.status = 'void'; item.void_reason = String(b.reason).slice(0, 120);
			queue('void', host, { reason: b.reason }, { item: item.id, approver: mid });
			return reply(host);
		}
		throw bad('That isn’t available while the internet is down.');
	}
	// ---- Card machines ---------------------------------------------------
	/** Sends the amount to this till's card machine, then waits for the guest's card. */
	function cardMachine(c, due, pence) {
		var cm = S.state.card;
		return ask({ title: 'Card machine · ' + money(due), text: 'Sends the amount to ' + cm.reader + '. Add a tip here if the guest asks.',
			fields: [{ name: 'amount', label: 'Towards the bill (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: (due / 100).toFixed(2) }, { name: 'tip', label: 'Tip (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: '0' }],
			ok: 'Send to card machine', choices: [{ label: 'Typed it on the machine instead', cls: 'ghost' }] })
			.then(function (x) {
				if (!x) { return; }
				if (x.choice === 0) {
					return ask({ title: 'Card machine · ' + money(due), text: 'Enter what went through on the card machine.', fields: [{ name: 'amount', label: 'Towards the bill (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: (due / 100).toFixed(2) }, { name: 'tip', label: 'Tip (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: '0' }], ok: 'Paid' })
						.then(function (y) { if (!y) { return; } return api('POST', '/checks/' + c.id + '/pay', { method: 'card', amount: pence(y.amount), tip: pence(y.tip) }).then(gotCheck); });
				}
				var amount = Math.min(due, pence(x.amount)), tip = pence(x.tip);
				if (amount <= 0) { toast('Nothing to send.', true); return; }
				return net('POST', '/checks/' + c.id + '/card', { amount: amount, tip: tip }).then(function (j) { return cardWait(c, j, amount + tip); });
			});
	}
	function cardWait(c, j, total) {
		var timer = null, last = 'pending', result = null;
		return ask({ title: 'Waiting for the card · ' + money(total), text: 'Ask the guest to tap, insert or swipe their card on ' + j.reader + '.',
			html: '<div class="cardwait" data-cw><i class="spin"></i><span data-cwmsg>Sent to the card machine…</span></div>' +
				'<div class="cwsig" data-cwsig hidden><button type="button" class="tbtn primary" data-sig="1">Signature matches</button> <button type="button" class="tbtn danger" data-sig="0">Doesn’t match</button></div>' +
				(S.state.card.simulate ? '<p><button type="button" class="tbtn ghost" data-sim>Test: tap a test card</button></p>' : ''),
			onOpen: function (form, finish) {
				var cancelBtn = $('[value=cancel]', form); if (cancelBtn) { cancelBtn.textContent = 'Cancel payment'; }
				var sim = $('[data-sim]', form);
				if (sim) { sim.addEventListener('click', function () { net('POST', '/card/' + j.attempt + '/simulate', {}).catch(fail); }); }
				$$('[data-sig]', form).forEach(function (b) { b.addEventListener('click', function () { net('POST', '/card/' + j.attempt + '/signature', { accepted: b.getAttribute('data-sig') === '1' }).catch(fail); $('[data-cwsig]', form).hidden = true; }); });
				function poll() {
					net('GET', '/card/' + j.attempt, null, 12000).then(function (k) {
						last = k.status;
						if (k.status === 'succeeded') { result = k; finish('paid'); return; }
						if (k.status === 'failed' || k.status === 'cancelled') { result = k; finish('failed'); return; }
						var sig = k.status === 'signature';
						$('[data-cwsig]', form).hidden = !sig;
						$('[data-cwmsg]', form).textContent = sig ? (k.message || 'Check the signature.') : 'Waiting for the card…';
						timer = setTimeout(poll, 1500);
					}).catch(function () { timer = setTimeout(poll, 3000); });
				}
				timer = setTimeout(poll, 1200);
			} })
			.then(function (v) {
				clearTimeout(timer);
				if (v === 'paid') { toast('Card payment of ' + money(total) + ' went through.'); return gotCheck(result); }
				if (v === 'failed') {
					return ask({ title: 'The card payment didn’t go through', text: (result && result.message) || 'Try again, or take another way to pay.', choices: [{ label: 'Try again', cls: 'primary' }] })
						.then(function (w) { if (w && w.choice === 0) { act('pay'); } });
				}
				// Closed by staff: cancel on the machine (it may already have gone through).
				return net('POST', '/card/' + j.attempt + '/cancel', {}).then(function (k) {
					if (k.status === 'succeeded') { toast('The card payment had already gone through.'); return gotCheck(k); }
					toast('Card payment cancelled.');
				});
			});
	}
	/** After putting a sale on a table or tab: say where it went, then back to the main screen for the next sale. */
	function allocated(j, where) {
		var c = j.check, lines = c ? heldLines(c, null) : [];
		if (lines.length) {
			api('POST', '/checks/' + c.id + '/send', {}).then(function (k) { printKitchen(c, lines); toast('Added to ' + where + '. ' + (k.sent || 0) + ' sent to the kitchen.'); }).catch(fail);
		} else { toast('Added to ' + where + '.'); }
		S.check = null; S.section = null; S.menuPicked = false;
		$('[data-mitems]').innerHTML = '';
		showSale(); refresh();
	}
	/** Leave a bill open (on its table or tab), send any food waiting to the kitchen, and go back to the main screen. */
	function parkBill(c, p) {
		var msg = c.table_id ? c.label + ' kept open' : 'Added to ' + (c.name ? c.name + '’s tab' : c.label);
		var lines = heldLines(c, null);
		if (lines.length) {
			api('POST', p + '/send', {}).then(function (k) { printKitchen(c, lines); toast(msg + '. ' + (k.sent || 0) + ' sent to the kitchen.'); }).catch(fail);
		} else { toast(msg + '.'); }
		S.check = null; S.section = null; S.menuPicked = false; $('[data-mitems]').innerHTML = '';
		var st = S.state && S.state.screen;
		if (!st || st.start !== 'tables') { showSale(); } else { show(S.view === 'tabs' ? 'tabs' : 'tables'); }
		refresh();
		return Promise.resolve();
	}
	function heldLines(c, course) { return (c.items || []).filter(function (i) { return i.status === 'held' && (!course || i.course === course); }).map(function (i) { return Object.assign({}, i); }); }

	// ---- Printing (through the device's normal printing: any printer) -----
	/** Print on this till's printer for that job (receipt, kitchen or bar): a network printer straight away, otherwise normal printing. */
	function device(role) { var D = (S.state && S.state.printing && S.state.printing.devices) || {}; return D[role] || null; }
	function printHtml(html, role) {
		var P = (S.state && S.state.printing) || { width: 80 }, d = device(role || 'receipt');
		if (!window.BSPrint) { return; }
		if (!d || d.connection === 'browser') { BSPrint.browserPrint(html, d ? d.width : P.width); return; }
		BSPrint.send(d, html).catch(function (e) { toast(e.message + ' Printing here instead.', true); BSPrint.browserPrint(html, d.width); });
	}
	/** Open the cash drawer plugged into this till's receipt printer, and note it in the audit. */
	function drawerReady() { var d = device('receipt'); return !!(d && d.drawer && d.connection !== 'browser' && d.address && window.BSPrint); }
	function openDrawer(why) {
		if (!drawerReady()) { return Promise.resolve(false); }
		return BSPrint.drawer(device('receipt')).then(function () { if (why !== 'nosale') { api('POST', '/drawer', { why: why }).catch(function () {}); } return true; }).catch(function (e) { toast(e.message, true); return false; });
	}
	function stamp() { var d = new Date(); return d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) + ' ' + d.toTimeString().slice(0, 5); }
	function printReceipt(c, kind) {
		var P = S.state.printing || {}, live = c.items.filter(function (i) { return i.status !== 'void'; }), html = '';
		html += '<h1>' + esc(P.name || '') + '</h1>' + (P.address ? '<div class="c s">' + esc(P.address) + '</div>' : '') + (P.phone ? '<div class="c s">' + esc(P.phone) + '</div>' : '') + (P.vat ? '<div class="c s">VAT no. ' + esc(P.vat) + '</div>' : '');
		html += '<hr><div class="r"><span>' + esc(c.label) + (c.covers ? ' · ' + c.covers + ' cov' : '') + '</span><span>#' + esc(String(c.number)) + '</span></div><div class="s">' + stamp() + (S.state.staff ? ' · ' + esc(S.state.staff.name) : '') + (P.till ? ' · ' + esc(P.till) : '') + '</div><hr>';
		live.forEach(function (i) {
			html += '<div class="r"><span>' + i.qty + ' ' + esc(i.name) + '</span><span>' + money(i.qty * i.unit) + '</span></div>';
			if (i.options && i.options.length) { html += '<div class="s ind">' + esc(i.options.join(', ')) + '</div>'; }
		});
		html += '<hr><div class="r"><span>Subtotal</span><span>' + money(c.subtotal) + '</span></div>';
		if (c.discount) { html += '<div class="r"><span>Discount' + (c.discount_note ? ' (' + esc(c.discount_note) + ')' : '') + '</span><span>-' + money(c.discount) + '</span></div>'; }
		if (c.service) { html += '<div class="r"><span>Service ' + (+c.service_percent) + '%' + (P.serviceOptional ? ' (optional)' : '') + '</span><span>' + money(c.service) + '</span></div>'; }
		html += '<div class="r b big"><span>Total</span><span>' + money(c.total) + '</span></div>';
		var tips = 0;
		(c.payments || []).forEach(function (pm) { if (pm.status !== 'done') { return; } tips += pm.tip || 0; html += '<div class="r"><span>' + ({ card: 'Card', cash: 'Cash', stripe: 'Paid by phone' }[pm.method] || pm.method) + '</span><span>' + money(pm.amount) + '</span></div>'; });
		if (tips) { html += '<div class="r"><span>Tip, thank you</span><span>' + money(tips) + '</span></div>'; }
		if (kind === 'bill' && c.due > 0) { html += '<div class="r b"><span>To pay</span><span>' + money(c.due) + '</span></div>'; }
		// VAT included, by rate (discount spread across lines; a compulsory service charge is standard rated).
		var factor = c.subtotal > 0 ? (c.subtotal - c.discount) / c.subtotal : 1, rates = {};
		live.forEach(function (i) { var g = i.qty * i.unit * factor, rt = String(i.vat == null ? (S.state.tax ? S.state.tax.default : 20) : +i.vat); rates[rt] = (rates[rt] || 0) + g; });
		if (c.service && !P.serviceOptional) { var std = S.state.tax ? S.state.tax.standard : '20'; rates[std] = (rates[std] || 0) + c.service; }
		html += '<hr>';
		if (P.vatLines !== false) Object.keys(rates).sort(function (a, b) { return a - b; }).forEach(function (rt) { var g = Math.round(rates[rt]), v = Math.round(g * rt / (100 + +rt)); html += '<div class="r s"><span>' + (S.state.tax ? S.state.tax.name : 'VAT') + ' ' + rt + '% on ' + money(g) + '</span><span>' + money(v) + '</span></div>'; });
		html += '<hr><div class="c">' + esc(P.footer || 'Thank you!') + '</div>';
		if (kind === 'bill') { html = '<div class="c b">BILL</div>' + html; }
		printHtml(html);
	}
	function printKitchen(c, lines) {
		var P = S.state && S.state.printing;
		if (!P || !lines.length) { return; }
		var kd = device('kitchen'), bd = device('bar');
		if (!P.kitchen && !kd && !bd) { return; }
		// Drinks go to the bar printer when there is one; everything else to the kitchen printer (or normal printing).
		if (bd) {
			var drinks = lines.filter(function (i) { return +i.course === 9; }), food = lines.filter(function (i) { return +i.course !== 9; });
			if (drinks.length) { kitchenTicket(c, drinks, 'bar'); }
			if (food.length && (kd || P.kitchen)) { kitchenTicket(c, food, 'kitchen'); }
			return;
		}
		kitchenTicket(c, lines, 'kitchen');
	}
	function kitchenTicket(c, lines, role) {
		var html = '<div class="k"><div class="r b"><span>' + esc(c.label) + '</span><span>' + new Date().toTimeString().slice(0, 5) + '</span></div><div class="s">' + (c.covers ? c.covers + ' covers · ' : '') + (S.state.staff ? esc(S.state.staff.name) : '') + '</div><hr>', last = null;
		lines.forEach(function (i) {
			if (i.course !== last) { html += '<div class="b s">' + esc((COURSES[i.course] || '').toUpperCase()) + '</div>'; last = i.course; }
			html += '<div><b>' + i.qty + '×</b> ' + esc(i.name) + (i.seat ? ' <small>(seat ' + i.seat + ')</small>' : '') + '</div>';
			if (i.options && i.options.length) { html += '<div class="ind"><small>' + esc(i.options.join(', ')) + '</small></div>'; }
			if (i.notes) { html += '<div class="ind"><small>“' + esc(i.notes) + '”</small></div>'; }
		});
		html += '</div>';
		printHtml(html, role);
	}
	function afterPaid(c) {
		var P = S.state && S.state.printing; if (!P || P.receipt === 'off') { return; }
		if (P.receipt === 'auto') { printReceipt(c, 'receipt'); return; }
		setTimeout(function () {
			if (dlg.open) { return; }
			ask({ title: 'Receipt?', text: 'Paid in full. Print a receipt for the guest?', choices: [{ label: 'Print receipt', cls: 'primary' }] }).then(function (v) { if (v && v.choice === 0) { printReceipt(c, 'receipt'); } });
		}, 150);
	}

	/** Offline, the kitchen screen won't get the order: show it so it can be read out or written down. */
	function kitchenNote(c, lines) {
		var html = '<div class="kchit"><b>' + esc(c.label) + (c.covers ? ' · ' + c.covers + ' covers' : '') + '</b>' + lines.map(function (i) {
			return '<div>' + i.qty + '× ' + esc(i.name) + (i.options ? ' <small>' + esc(i.options.join(', ')) + '</small>' : '') + (i.notes ? ' <small>“' + esc(i.notes) + '”</small>' : '') + (i.seat ? ' <small>seat ' + i.seat + '</small>' : '') + '</div>';
		}).join('') + '</div>';
		if (S.state && S.state.printing && S.state.printing.kitchen) { printKitchen(c, lines); return; }
		setTimeout(function () { ask({ title: 'Tell the kitchen', text: 'The internet is down, so this hasn’t reached the kitchen screen. Read it out or write it down for them.', html: html, ok: 'Done' }); }, 50);
	}
	/** Runs an action; if it needs a manager, asks for a manager's PIN and tries again. */
	function guarded(method, path, body) {
		return api(method, path, body).catch(function (e) {
			if (e.data && e.data.errors && e.data.errors.manager) {
				return ask({ title: 'Manager PIN needed', text: e.message, fields: [{ name: 'pin', label: 'Manager PIN', type: 'password', inputmode: 'numeric' }], ok: 'Approve' })
					.then(function (v) { if (!v) { throw new Error('cancelled'); } body = Object.assign({}, body || {}, { pin: v.pin }); return api(method, path, body); });
			}
			throw e;
		});
	}
	function fail(e) { if (e && ['locked', 'cancelled', 'expired'].indexOf(e.message) === -1) { toast(e.message, true); } }

	// ---- Dialogs ---------------------------------------------------------
	/** Simple form dialog. Resolves with the values, or null when cancelled. */
	/** Moving a bill between a table and a tab needs a yes: it's easy to tap the wrong one mid-service. */
	function sure(title, text, ok) { return ask({ title: title, text: text, ok: ok }).then(function (v) { return !!v; }); }
	function tableName(id) { var t = (S.state.tables || []).find(function (x) { return x.id === id; }); return t ? t.name : 'the table'; }
	function billName(c) { return c.table_id ? tableName(c.table_id) : (c.name ? c.name + '’s tab' : 'this tab'); }
	function ask(o) {
		return new Promise(function (resolve) {
			var html = '<h2>' + esc(o.title) + '</h2>' + (o.text ? '<p>' + esc(o.text) + '</p>' : '') + (o.html || '');
			(o.fields || []).forEach(function (f) {
				if (f.type === 'select') {
					html += '<label class="f">' + esc(f.label) + '<select name="' + f.name + '">' + f.options.map(function (op) { return '<option value="' + esc(op[0]) + '"' + (String(op[0]) === String(f.value) ? ' selected' : '') + '>' + esc(op[1]) + '</option>'; }).join('') + '</select></label>';
				} else {
					html += '<label class="f">' + esc(f.label) + '<input name="' + f.name + '" type="' + (f.type || 'text') + '"' + (f.inputmode ? ' inputmode="' + f.inputmode + '"' : '') + (f.step ? ' step="' + f.step + '"' : '') + ' value="' + esc(f.value == null ? '' : f.value) + '"' + (f.placeholder ? ' placeholder="' + esc(f.placeholder) + '"' : '') + ' autocomplete="off"></label>';
				}
			});
			if (o.choices) { html += '<div class="opts">' + o.choices.map(function (c, i) { return '<button type="button" class="tbtn ' + (c.cls || '') + '" data-choice="' + i + '">' + esc(c.label) + '</button>'; }).join('') + '</div>'; }
			html += '<div class="row"><button class="tbtn ghost" value="cancel" formnovalidate>Cancel</button>' + (o.ok ? '<button class="tbtn primary" value="ok">' + esc(o.ok) + '</button>' : '') + '</div>';
			dlgForm.innerHTML = html;
			var done = false;
			function finish(v) { if (done) { return; } done = true; dlg.close(); resolve(v); }
			$$('[data-choice]', dlgForm).forEach(function (b) { b.addEventListener('click', function () { finish({ choice: +b.getAttribute('data-choice') }); }); });
			dlg.onclose = function () {
				// A late "closed" signal from the previous pop-up can arrive after this one has opened: ignore it.
				if (done || dlg.open) { return; }
				if (dlg.returnValue !== 'ok') { finish(null); return; }
				var v = {}; new FormData(dlgForm).forEach(function (val, k) { v[k] = val; }); finish(v);
			};
			dlg.returnValue = '';
			dlg.showModal();
			var first = $('input', dlgForm); if (first) { first.focus(); }
			if (o.onOpen) { o.onOpen(dlgForm, finish); }
		});
	}

	// ---- Lock screen -----------------------------------------------------
	function show(view) {
		$$('[data-view]').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== view; });
		$$('[data-go]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-go') === view); });
		$('.tbar nav').style.visibility = view === 'lock' ? 'hidden' : '';
		$('[data-lock]').style.visibility = view === 'lock' ? 'hidden' : '';
		if ($('[data-nosale]')) { $('[data-nosale]').style.visibility = view === 'lock' ? 'hidden' : ''; }
	}
	function showLock() { S.pin = ''; dots(); S.state = null; S.check = null; S.sale = null; $('[data-staffname]').textContent = ''; show('lock'); }
	function dots() {
		var box = $('[data-dots]'), n = Math.max(4, S.pin.length), html = '';
		for (var i = 0; i < n; i++) { html += '<i' + (i < S.pin.length ? ' class="on"' : '') + '></i>'; }
		box.innerHTML = html;
	}
	$$('[data-pin]').forEach(function (b) {
		b.addEventListener('click', function () {
			var k = b.getAttribute('data-pin');
			if (k === 'clear') { S.pin = ''; } else if (k === 'ok') { unlock(); return; } else if (S.pin.length < 6) { S.pin += k; }
			dots();
			if (S.pin.length === 6) { unlock(); }
		});
	});
	document.addEventListener('keydown', function (e) {
		if ($('[data-view=lock]').hidden || dlg.open) { return; }
		if (/^\d$/.test(e.key) && S.pin.length < 6) { S.pin += e.key; dots(); if (S.pin.length === 6) { unlock(); } }
		if (e.key === 'Backspace') { S.pin = S.pin.slice(0, -1); dots(); }
		if (e.key === 'Enter') { unlock(); }
	});
	function unlock() {
		if (S.pin.length < 4) { return; }
		var pin = S.pin; S.pin = ''; dots();
		api('POST', '/unlock', { pin: pin }).then(function (st) { if (!Off.on && st && st.staff) { rememberPin(pin, st.staff); } loaded(st); }).catch(function (e) { $('[data-pinmsg]').innerHTML = '<span class="err">' + esc(e.message) + '</span>'; });
	}
	$('[data-lock]').addEventListener('click', function () { api('POST', '/lock').then(showLock); });
	// "No sale": open the drawer without a sale. Needs a manager; always in the audit.
	var ns = $('[data-nosale]');
	if (ns) {
		ns.addEventListener('click', function () {
			ask({ title: 'No sale', text: 'Open the cash drawer without a sale? This is noted in the till audit.', fields: [{ name: 'reason', label: 'Why? (optional)', placeholder: 'e.g. change for the float' }], ok: 'Open drawer' }).then(function (v) {
				if (!v) { return; }
				return guarded('POST', '/nosale', { reason: v.reason }).then(function () { return openDrawer('nosale'); }).then(function (ok) { if (ok) { toast('Drawer open.'); } });
			}).catch(fail);
		});
	}

	// Lock after the restaurant's idle time on this device too.
	function poke() {
		clearTimeout(S.idleTimer);
		if (S.state && S.state.lockMinutes) { S.idleTimer = setTimeout(function () { api('POST', '/lock').then(showLock); }, S.state.lockMinutes * 60000); }
	}
	['pointerdown', 'keydown'].forEach(function (ev) { document.addEventListener(ev, poke, true); });

	// ---- Tables ----------------------------------------------------------
	// ---- Which till this device is ---------------------------------------
	var TKEY = 'bs.dev.till.' + base;
	function tillId() { try { return +localStorage.getItem(TKEY) || null; } catch (e) { return null; } }
	function setTill(id) { try { localStorage.setItem(TKEY, String(id)); } catch (e) {} }
	function paintTill(st) {
		var el = $('[data-tillname]'), list = st.tills || [], cur = list.filter(function (t) { return t.id === tillId(); })[0];
		el.hidden = list.length < 2; el.textContent = cur ? cur.name : 'Choose till';
	}
	function pickTill(force) {
		var list = (S.state && S.state.tills) || [];
		if (list.length < 2) { if (list[0]) { setTill(list[0].id); } return; }
		if (!force && list.some(function (t) { return t.id === tillId(); })) { return; }
		ask({ title: 'Which till is this?', text: 'Each till cashes up on its own. This device will remember its choice.', choices: list.map(function (t) { return { label: t.name, cls: t.id === tillId() ? 'primary' : '' }; }) })
			.then(function (v) { if (v && v.choice != null) { setTill(list[v.choice].id); toast('This device is now ' + list[v.choice].name + '.'); } paintTill(S.state || {}); });
	}
	$('[data-tillname]').addEventListener('click', function () { if (S.state) { pickTill(true); } });

	function loaded(st) {
		if (st.locked) { showLock(); return; }
		S.state = st; S.anyPhotos = undefined;
		var nsb = $('[data-nosale]'); if (nsb) { nsb.hidden = !drawerReady(); }
		paintTill(st);
		if (!dlg.open) { pickTill(false); }
		$('[data-staffname]').textContent = st.staff.name + (st.staff.manager ? ' (manager)' : '');
		$('[data-pinmsg]').textContent = 'Enter your PIN';
		renderTables();
		// A counter till starts on a new sale; a table-service till starts on the tables.
		if (S.sale === null) { S.sale = !st.screen || st.screen.start !== 'tables'; }
		if (S.check) { show('bill'); } else if (S.sale) { showSale(); } else { show(S.view === 'tabs' ? 'tabs' : 'tables'); }
		poke();
	}
	/** The sale screen with nothing rung up yet. The bill is only opened when the first item goes on. */
	function showSale() {
		S.sale = true; S.check = null;
		show('bill'); renderBill();
		if (!$('[data-mitems]').children.length) { renderMenu(); }
	}
	function newSale() { leaveEmpty().then(function () { S.section = null; S.menuPicked = false; $('[data-mitems]').innerHTML = ''; showSale(); refresh(); }); }
	/** Leaving a bill with nothing on it: close it so it doesn't hang about as an empty tab. */
	function leaveEmpty() {
		var c = S.check;
		if (c && !c.items.length && !(c.payments || []).length && !c.table_id && !c.name) {
			S.check = null;
			return api('POST', '/checks/' + c.id + '/void', {}).catch(function () {});
		}
		return Promise.resolve();
	}
	function ensureCheck() {
		if (S.check) { return Promise.resolve(S.check); }
		return api('POST', '/checks', { table_id: null, covers: 0, name: null }).then(function (j) { S.check = j.check; S.freshId = j.check.id; return j.check; });
	}
	function refresh() { return api('GET', '/state').then(loaded).catch(fail); }
	function renderTables() {
		var box = $('[data-tables]'); box.innerHTML = '';
		S.state.tables.forEach(function (t) {
			var b = document.createElement('button'); b.type = 'button';
			b.className = 'tt' + (t.check ? ' open' : '');
			b.innerHTML = '<b>' + esc(t.name) + '</b>' + (t.check ? '<small>' + money(t.check.total) + ' · ' + t.check.covers + ' covers · ' + t.check.mins + 'm</small>' + (t.check.held ? '<span class="held">' + t.check.held + ' not sent</span>' : '') : '<small>Free · ' + t.seats + ' seats</small>');
			b.addEventListener('click', function () { t.check ? openCheck(t.check.id) : newCheck(t); });
			box.appendChild(b);
		});
		if (!S.state.tables.length) { box.innerHTML = '<p>No tables yet. Add them in BookSuite under Tables &amp; dining areas, or use Quick sale.</p>'; }
		// Tabs: open bills without a table (bar tabs and individual tabs), with a tile to start a new one.
		var tabs = $('[data-tabs]'); tabs.innerHTML = '';
		var nt = document.createElement('button'); nt.type = 'button'; nt.className = 'tt newtab';
		nt.innerHTML = '<b>+ New tab</b><small>Start a tab for a guest</small>';
		nt.addEventListener('click', function () {
			ask({ title: 'New tab', fields: [{ name: 'name', label: 'Name', placeholder: 'e.g. James' }], ok: 'Open tab' }).then(function (v) {
				if (!v || !v.name) { return; }
				return api('POST', '/checks', { table_id: null, covers: 0, name: v.name }).then(function (j) { S.sale = false; gotCheck(j); });
			}).catch(fail);
		});
		tabs.appendChild(nt);
		S.state.tabs.forEach(function (c) {
			var b = document.createElement('button'); b.type = 'button'; b.className = 'tt open';
			b.innerHTML = '<b>' + esc(c.label) + '</b><small>' + money(c.total) + '</small>';
			b.addEventListener('click', function () { S.sale = false; openCheck(c.id); }); tabs.appendChild(b);
		});
		var tn = $('[data-tabn]'); if (tn) { tn.textContent = S.state.tabs.length ? '(' + S.state.tabs.length + ')' : ''; }
	}
	function newCheck(t) {
		ask({ title: t ? 'Open ' + t.name : 'Quick sale', fields: [{ name: 'covers', label: 'Covers', type: 'number', inputmode: 'numeric', value: t ? '' : '' }].concat(t ? [] : [{ name: 'name', label: 'Name (optional)', placeholder: 'e.g. Bar tab: Sam' }]), ok: 'Open bill' })
			.then(function (v) { if (!v) { return; } return api('POST', '/checks', { table_id: t ? t.id : null, covers: +v.covers || 0, name: v.name || null }).then(gotCheck); })
			.catch(fail);
	}
	function openCheck(id) { api('GET', '/checks/' + id).then(gotCheck).catch(fail); }
	$$('[data-go]').forEach(function (b) {
		b.addEventListener('click', function () {
			var go = b.getAttribute('data-go');
			if (go === 'quick') { newSale(); return; }
			leaveEmpty().then(function () { S.check = null; S.sale = false; S.view = go; refresh(); show(go); });
		});
	});
	$('[data-back]').addEventListener('click', function () { leaveEmpty().then(function () { S.check = null; S.sale = false; refresh(); show(S.view === 'tabs' ? 'tabs' : 'tables'); }); });

	// ---- Bill --------------------------------------------------------------
	var COURSES = { 1: 'Starters', 2: 'Mains', 3: 'Desserts', 9: 'Drinks' };
	function gotCheck(j) {
		if (j.closed) { S.check = null; refresh(); if (S.sale) { showSale(); } else { show(S.view === 'tabs' ? 'tabs' : 'tables'); } return; }
		S.check = j.check;
		if (S.check.status === 'paid') {
			var done = S.check, back = S.splitBack; S.check = null; delete S.split[done.id];
			if (back && back !== done.id) {
				// A split-off bill is paid: back to the rest of the main bill.
				S.splitBack = null; toast('Paid. Back to the rest of the bill.'); afterPaid(done);
				api('GET', '/checks/' + back).then(function (k) { gotCheck(k); }).catch(function () { refresh(); show(S.view === 'tabs' ? 'tabs' : 'tables'); });
				return;
			}
			S.splitBack = null; toast('Paid in full. Bill closed.'); refresh(); if (S.sale) { showSale(); } else { show(S.view === 'tabs' ? 'tabs' : 'tables'); } afterPaid(done); return;
		}
		if (S.check.status !== 'open') { toast('That bill is closed.'); S.check = null; refresh(); return; }
		show('bill'); renderBill();
		if (!$('[data-mitems]').children.length) { renderMenu(); }
	}
	function renderBill() {
		var c = S.check;
		$('[data-back]').textContent = S.view === 'tabs' ? '← Tabs' : '← Tables';
		$('.tbill').classList.toggle('empty', !c);
		$('.tbill').classList.toggle('noitems', !!c && !c.items.length);
		if (!c) {
			$('[data-blabel]').textContent = 'New sale'; $('[data-bmeta]').textContent = '';
			$('[data-ballergy]').hidden = true;
			$('[data-bitems]').innerHTML = '<p class="bempty">Tap items to start a sale. Then take payment, or put it on a table or a bar tab.</p>';
			$('[data-btotals]').innerHTML = ''; $('[data-heldn]').textContent = '';
			return;
		}
		$('[data-blabel]').textContent = c.label + (c.number === 'new' ? ' · saved offline' : ' · #' + c.number);
		$('[data-bmeta]').textContent = (c.covers ? c.covers + ' covers' : '') + (c.name && c.name !== c.label ? ' · ' + c.name : '') + (c.guest && c.guest.visits ? ' · visit ' + (c.guest.visits + 1) : '');
		var al = $('[data-ballergy]');
		al.hidden = !(c.guest && c.guest.allergies);
		if (c.guest && c.guest.allergies) { al.textContent = '⚠ Allergies: ' + c.guest.allergies; }
		var box = $('[data-bitems]'); box.innerHTML = '';
		var last = null, held = 0, shown = [];
		// Identical lines (same thing, same choices, same state) show once with the total: "4× Poretti".
		c.items.forEach(function (i) {
			var k = i.course + '|' + i.name + '|' + (i.options || []).join(',') + '|' + (i.notes || '') + '|' + (i.seat || '') + '|' + i.status + '|' + (i.void_reason || '') + '|' + i.unit;
			var prev = shown.filter(function (x) { return x.k === k; })[0];
			if (prev) { prev.i = Object.assign({}, prev.i, { qty: prev.i.qty + i.qty }); return; }
			shown.push({ k: k, i: i });
		});
		shown.map(function (x) { return x.i; }).forEach(function (i) {
			if (i.course !== last) { last = i.course; var h = document.createElement('div'); h.className = 'bcourse'; h.textContent = COURSES[i.course] || 'Other'; box.appendChild(h); }
			if (i.status === 'held') { held += i.qty; }
			var row = document.createElement('div'); row.className = 'bline' + (i.status === 'void' ? ' void' : '');
			row.innerHTML = '<span class="q">' + i.qty + '×</span><div>' + esc(i.name) + '<span class="st st-' + i.status + '">' + (i.status === 'held' ? 'not sent' : i.status === 'sent' ? 'sent' : 'void') + '</span>' +
				(i.options && i.options.length ? '<small>' + esc(i.options.join(', ')) + '</small>' : '') + (i.notes ? '<small>“' + esc(i.notes) + '”</small>' : '') +
				(i.seat ? '<small>Seat ' + i.seat + '</small>' : '') + (i.void_reason ? '<small>Void: ' + esc(i.void_reason) + '</small>' : '') + '</div><b>' + money(i.qty * i.unit) + '</b>';
			if (i.status !== 'void') { row.addEventListener('click', function () { itemActions(i); }); }
			box.appendChild(row);
		});
		if (!c.items.length) { box.innerHTML = '<p style="color:#6f7468;padding:10px 0">Tap dishes on the right to add them.</p>'; }
		var t = '<div><span>Subtotal</span><span>' + money(c.subtotal) + '</span></div>';
		if (c.discount) { t += '<div><span>Discount' + (c.discount_note ? ' (' + esc(c.discount_note) + ')' : '') + '</span><span>−' + money(c.discount) + '</span></div>'; }
		if (c.service) { t += '<div><span>Service ' + c.service_percent + '%</span><span>' + money(c.service) + '</span></div>'; }
		if (c.loyalty) { t += '<div class="ly"><span>♥ ' + esc(c.loyalty.holder) + '</span><span>' + [c.loyalty.stamps != null ? c.loyalty.stamps + '/' + c.loyalty.needed + ' stamps' : '', c.loyalty.points != null ? c.loyalty.points + ' pts' : ''].filter(Boolean).join(' · ') + '</span></div>'; }
		if (c.paid) { t += '<div><span>Paid</span><span>−' + money(c.paid) + '</span></div>'; }
		t += '<div class="big"><span>' + (c.paid ? 'Left to pay' : 'Total') + '</span><span>' + money(c.paid ? c.due : c.total) + '</span></div>';
		$('[data-btotals]').innerHTML = t;
		$('[data-heldn]').textContent = held ? '(' + held + ')' : '';
		// Send only appears when there's something for the kitchen waiting to go.
		$$('[data-act="send"], [data-act="sendcourse"]').forEach(function (x) { x.hidden = !held; });
		// On a tab, "Add to tab" saves and closes; on a table, "Done" keeps it open; a new sale chooses where it goes.
		var onTab = !c.table_id && c.id !== S.freshId;
		$$('[data-act="totab"]').forEach(function (x) { x.textContent = onTab ? 'Add to tab' : 'Add to tab'; });
		$$('[data-act="park"]').forEach(function (x) { x.hidden = !c.table_id; });
		$$('[data-act="loyalty"]').forEach(function (x) { x.hidden = !(S.state && S.state.loyalty); x.classList.toggle('on', !!c.loyalty); x.textContent = c.loyalty ? '♥ ' + c.loyalty.holder.split(' ')[0] + (c.loyalty.rewards && c.loyalty.rewards.length && !c.loyalty.used ? ' · reward!' : '') : 'Loyalty'; });
		// Rooms & stays switched on: the bill can go straight onto a guest's room.
		$$('[data-act="toroom"]').forEach(function (x) { x.hidden = !(S.state && S.state.rooms) || Off.on || !(c.items || []).some(function (i) { return i.status !== 'void'; }); });
		$('[data-act=send]').disabled = !held;
	}
	/** Lines for the same thing (same name and choices) count together: "3× Rum" even if added at different times. */
	function sameLines(i) {
		var key = i.name + '|' + (i.options || []).join(',');
		return (S.check ? S.check.items : []).filter(function (x) { return x.status !== 'void' && x.name + '|' + (x.options || []).join(',') === key; });
	}
	/** Tap a line on the bill: set how many with big − and + tiles, then Apply. Or remove them all. */
	function itemActions(i) {
		var lines = sameLines(i); if (!lines.length) { return; }
		var total = lines.reduce(function (a, x) { return a + x.qty; }, 0), want = total;
		var held = lines.filter(function (x) { return x.status === 'held'; }).length === lines.length;
		var html = '<div class="qtyrow"><button type="button" class="qbtn" data-q="-" aria-label="One fewer">−</button><b class="qnum" data-qn>' + total + '</b><button type="button" class="qbtn" data-q="+" aria-label="One more">+</button></div>' +
			((i.options && i.options.length) ? '<p class="qopts">' + esc(i.options.join(', ')) + '</p>' : '');
		ask({ title: i.name, html: html, ok: 'Apply', choices: [{ label: held ? 'Remove from the bill' : 'Void all ' + total + ' (take off the bill)', cls: 'danger' }],
			onOpen: function (form) {
				var n = $('[data-qn]', form), okb = $('[value=ok]', form);
				var paint = function () { n.textContent = want; okb.textContent = want === total ? 'Apply' : (want > total ? 'Add ' + (want - total) : 'Take off ' + (total - want)); };
				$$('[data-q]', form).forEach(function (b) { b.addEventListener('click', function () { want = Math.max(0, Math.min(99, want + (b.getAttribute('data-q') === '+' ? 1 : -1))); paint(); }); });
				paint();
			} })
			.then(function (v) {
				if (!v) { return; }
				if (v.choice === 0 || want === 0) { return removeAll(i, lines, held); }
				var diff = want - total; if (!diff) { return; }
				if (diff > 0) {
					var last = lines[lines.length - 1];
					if (last.status === 'held') { return api('POST', '/items/' + last.id + '/qty', { qty: last.qty + diff }).then(gotCheck); }
					var adds = Promise.resolve(), out = null;
					for (var k = 0; k < diff; k++) { adds = adds.then(function () { return api('POST', '/items/' + last.id + '/more', {}).then(function (j) { out = j; }); }); }
					return adds.then(function () { gotCheck(out); toast(diff + ' more ' + i.name + '.'); });
				}
				return takeOff(i, -diff);
			}).catch(fail);
	}
	/** Takes n of this off the bill, newest first. Asks why (and a manager) once, only if it needs to. */
	function takeOff(i, n) {
		var body = {}, out = null;
		var one = function () {
			var ls = sameLines(i); if (!ls.length) { return Promise.resolve(); }
			var last = ls[ls.length - 1];
			return api('POST', '/items/' + last.id + '/less', body).then(function (j) { out = j; S.check = j.check; }).catch(function (e) {
				var errs = (e.data && e.data.errors) || {};
				if (errs.reason && !body.reason) { return whyVoid(i.name).then(function (r) { if (!r) { throw new Error('cancelled'); } body.reason = r; return one(); }); }
				if (errs.manager && !body.pin) {
					return ask({ title: 'Manager PIN needed', text: e.message, fields: [{ name: 'pin', label: 'Manager PIN', type: 'password', inputmode: 'numeric' }], ok: 'Approve' })
						.then(function (v) { if (!v) { throw new Error('cancelled'); } body.pin = v.pin; return one(); });
				}
				throw e;
			});
		};
		var chain = Promise.resolve();
		for (var k = 0; k < n; k++) { chain = chain.then(one); }
		return chain.then(function () { if (out) { gotCheck(out); toast(n + ' ' + i.name + ' taken off.'); } });
	}
	function removeAll(i, lines, held) {
		if (held) { return lines.reduce(function (p, x) { return p.then(function () { return api('POST', '/items/' + x.id + '/void', {}); }); }, Promise.resolve()).then(gotCheck); }
		return whyVoid(i.name).then(function (reason) {
			if (!reason) { return; }
			return lines.reduce(function (p, x) { return p.then(function () { return guarded('POST', '/items/' + x.id + '/void', { reason: reason }); }); }, Promise.resolve()).then(gotCheck);
		});
	}
	function whyVoid(name) {
		var why = ['Sent back', 'Wrong order', 'Not wanted', 'Spilled or dropped', 'Waste', 'Other'];
		return ask({ title: 'Why is ' + name + ' coming off?', choices: why.map(function (w) { return { label: w }; }) }).then(function (v) { return v && v.choice != null ? why[v.choice] : null; });
	}
	/** Payments that have gone through on a bill. */
	function paidCount(c) { return (c.payments || []).filter(function (pm) { return pm.status === 'done'; }).length; }
	/** Split the bill: equally between a number of people, or by what each person had. */
	function splitBill(c) {
		return ask({ title: 'Split the bill · ' + money(c.due), text: 'How do you want to split it?', choices: [{ label: 'Split equally', cls: 'primary' }, { label: 'By what each person had' }] }).then(function (v) {
			if (!v) { return; }
			if (v.choice === 0) {
				return ask({ title: 'Split equally', text: money(c.due) + ' between…', fields: [{ name: 'ways', label: 'Number of people', type: 'number', inputmode: 'numeric', value: String(Math.max(2, c.covers || 2)) }], ok: 'Split' }).then(function (x) {
					if (!x) { return; }
					var n = Math.round(+x.ways || 0);
					if (n < 2 || n > 30) { toast('Split between 2 and 30 people.', true); return; }
					S.split[c.id] = { ways: n, start: paidCount(c) };
					return act('pay');
				});
			}
			if (Off.on) { toast('Splitting by item needs the internet. Split equally for now.', true); return; }
			var lines = c.items.filter(function (i) { return i.status !== 'void' && i.qty > 0; });
			if (lines.length < 2 && !(lines[0] && lines[0].qty > 1)) { toast('There’s only one item on this bill.', true); return; }
			var fields = lines.map(function (i) {
				var o = []; for (var q = 0; q <= i.qty; q++) { o.push([q, q === 0 ? '—' : q + (i.qty > 1 ? ' of ' + i.qty : '') + ' · ' + money(q * i.unit)]); }
				return { name: 'i' + i.id, label: i.name + (i.options && i.options.length ? ' (' + i.options.join(', ') + ')' : ''), type: 'select', options: o, value: 0 };
			});
			return ask({ title: 'What is this person paying for?', text: 'Choose their items. They go on a separate bill to pay now; the rest stays on this one.', fields: fields, ok: 'Pay for these' }).then(function (x) {
				if (!x) { return; }
				var items = {}, n = 0;
				lines.forEach(function (i) { var q = +x['i' + i.id] || 0; if (q > 0) { items[i.id] = q; n += q; } });
				if (!n) { toast('Choose at least one item.', true); return; }
				return net('POST', '/checks/' + c.id + '/split', { items: items }).then(function (j) {
					S.splitBack = c.id;
					gotCheck(j);
					toast('Separate bill for ' + money(j.check.due) + '.');
					setTimeout(function () { act('pay'); }, 300);
				});
			});
		});
	}
	function act(name) {
		var c = S.check;
		if (!c) { if (name !== 'details') { toast('Add something to the sale first.'); } return; }
		var p = '/checks/' + c.id;
		var run = {
			send: function () { var lines = heldLines(c, null); return api('POST', p + '/send', {}).then(function (j) { gotCheck(j); toast((j.sent || 0) + ' sent to the kitchen'); if (j.sent) { printKitchen(c, lines); } }); },
			sendcourse: function () {
				return ask({ title: 'Send which course?', choices: [1, 2, 3, 9].map(function (n) { return { label: COURSES[n] }; }) })
					.then(function (v) { if (!v) { return; } var n = [1, 2, 3, 9][v.choice], lines = heldLines(c, n); return api('POST', p + '/send', { course: n }).then(function (j) { gotCheck(j); toast(j.sent ? COURSES[n] + ' sent' : 'No ' + COURSES[n].toLowerCase() + ' waiting'); if (j.sent) { printKitchen(c, lines); } }); });
			},
			discount: function () {
				return ask({ title: 'Discount', fields: [{ name: 'kind', label: 'Type', type: 'select', options: [['percent', 'Percentage'], ['amount', 'Amount (' + CUR.s + ')']] }, { name: 'value', label: 'How much', type: 'number', step: '0.01', inputmode: 'decimal', placeholder: 'e.g. 10' }, { name: 'note', label: 'Reason', placeholder: 'e.g. Staff, birthday, complaint' }], ok: 'Apply' })
					.then(function (v) { if (!v) { return; } var b = { note: v.note || null }; if (v.kind === 'percent') { b.percent = Math.round(+v.value || 0); } else { b.amount = +v.value || 0; } return guarded('POST', p + '/discount', b).then(gotCheck); });
			},
			service: function () {
				return ask({ title: 'Service charge', choices: [0, 10, 12, 12.5, 15].map(function (n) { return { label: n ? n + '%' : 'None' }; }) })
					.then(function (v) { if (!v) { return; } return api('POST', p + '/service', { percent: Math.round([0, 10, 12, 12.5, 15][v.choice]) }).then(gotCheck); });
			},
			move: function () {
				var free = S.state.tables.filter(function (t) { return !t.check || t.check.id === c.id; });
				return ask({ title: 'Move to which table?', fields: [{ name: 't', label: 'Table', type: 'select', options: [['', 'No table (keep as a bill)']].concat(free.map(function (t) { return [t.id, t.name]; })), value: c.table_id || '' }], ok: 'Move' })
					.then(function (v) {
						if (!v) { return; }
						var to = v.t ? +v.t : null;
						// Off a table onto no table (a tab), or from a tab onto a table: check first.
						var check = (c.table_id && !to) ? sure('Take this bill off ' + tableName(c.table_id) + '?', 'It stays open as a tab of ' + money(c.total) + ', with no table.', 'Take it off the table')
							: (!c.table_id && to && c.id !== S.freshId) ? sure('Move ' + billName(c) + ' to ' + tableName(to) + '?', money(c.total) + ' goes onto ' + tableName(to) + '.', 'Move to table') : Promise.resolve(true);
						return check.then(function (yes) { if (!yes) { return; } return api('POST', p + '/move', { table_id: to }).then(gotCheck); });
					});
			},
			details: function () {
				return ask({ title: 'Bill details', fields: [{ name: 'covers', label: 'Covers', type: 'number', inputmode: 'numeric', value: c.covers }, { name: 'name', label: 'Name', value: c.name || '' }], ok: 'Save' })
					.then(function (v) { if (!v) { return; } return api('POST', p + '/details', { covers: +v.covers || 0, name: v.name || null }).then(gotCheck); });
			},
			custom: function () {
				return ask({ title: 'Other item', text: 'For things not on the menu, e.g. corkage. Needs a manager.', fields: [{ name: 'name', label: 'What' }, { name: 'price', label: 'Price (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal' }, { name: 'vat', label: (S.state.tax ? S.state.tax.name : 'VAT'), type: 'select', options: (S.state.tax ? S.state.tax.rates : [['20', '20%'], ['5', '5%'], ['0', '0%']]), value: (S.state.tax ? S.state.tax.default : '20') }], ok: 'Add' })
					.then(function (v) { if (!v || !v.name) { return; } return guarded('POST', p + '/custom', { name: v.name, price: +v.price || 0, vat: +v.vat }).then(gotCheck); });
			},
			voidcheck: function () {
				return ask({ title: 'Cancel this bill?', text: 'Use this for bills opened by mistake. Anything already sent needs a reason and a manager.', fields: [{ name: 'reason', label: 'Reason', placeholder: 'e.g. Opened by mistake' }], ok: 'Cancel bill' })
					.then(function (v) { if (!v) { return; } return guarded('POST', p + '/void', { reason: v.reason || null }).then(gotCheck); });
			},
			printbill: function () { printReceipt(c, 'bill'); return Promise.resolve(); },
			park: function () { return parkBill(c, p); },
			totable: function () {
				var tables = S.state.tables.filter(function (t) { return !t.check || t.check.id !== c.id; });
				if (!tables.length) { toast('No tables set up yet.'); return Promise.resolve(); }
				return ask({ title: 'Put this on a table', text: 'Tables with a bill open already get these added to it.', choices: tables.map(function (t) { return { label: t.name + (t.check ? ' · ' + money(t.check.total) : ''), cls: t.check ? 'open' : '' }; }) })
					.then(function (v) {
						if (!v || v.choice == null) { return; }
						var t = tables[v.choice];
						// A tab (or another table's bill) going onto a table: say what will happen, then do it.
						var fromTab = !c.table_id && c.id !== S.freshId;
						var check = (fromTab || c.table_id) ? sure('Move ' + billName(c) + ' to ' + t.name + '?', t.check ? money(c.total) + ' is added to ' + t.name + '’s bill (' + money(t.check.total) + ').' : money(c.total) + ' goes onto ' + t.name + '.', 'Move to ' + t.name) : Promise.resolve(true);
						return check.then(function (yes) {
							if (!yes) { return; }
							var go = t.check ? api('POST', p + '/merge', { into: t.check.id }) : api('POST', p + '/move', { table_id: t.id });
							return go.then(function (j) { return allocated(j, t.name); });
						});
					});
			},
			toroom: function () {
				if (c.due <= 0) { toast('Nothing left to pay on this bill.'); return Promise.resolve(); }
				return pickRoom(c.due).then(function (r) {
					if (!r) { return; }
					var lines = heldLines(c, null);
					// Food goes to the kitchen first, then the bill moves onto the room.
					var first = lines.length ? api('POST', p + '/send', {}).then(function () { printKitchen(c, lines); }) : Promise.resolve();
					return first.then(function () { return api('POST', p + '/room', { stay: r.id }); }).then(function () {
						toast('Charged to ' + r.room + ' (' + r.name + ')' + (lines.length ? '. Food sent to the kitchen.' : '.'));
						S.check = null; S.section = null; S.menuPicked = false; $('[data-mitems]').innerHTML = '';
						showSale(); refresh();
					});
				});
			},
			totab: function () {
				// Already on a tab: what's been added is saved on it, so just close and go home.
				if (!c.table_id && c.id !== S.freshId) { return parkBill(c, p); }
				var tabs = (S.state.tabs || []).filter(function (x) { return x.id !== c.id; });
				return ask({ title: 'Add to a tab', text: tabs.length ? 'Add it to a tab that’s open, or start a new one.' : 'Start a tab with the guest’s name.',
					fields: [{ name: 'name', label: 'New tab name', placeholder: 'e.g. Sam, or Table by the fire' }],
					choices: tabs.map(function (x) { return { label: x.label + ' · ' + money(x.total) }; }), ok: 'Start new tab' })
					.then(function (v) {
						if (!v) { return; }
						var t = v.choice != null ? tabs[v.choice] : null;
						if (!t && !v.name) { toast('Give the tab a name.', true); return; }
						// A table's bill going onto a tab: check first.
						var check = c.table_id ? sure('Move ' + tableName(c.table_id) + '’s bill to ' + (t ? t.label : 'a new tab for ' + v.name) + '?', money(c.total) + (t ? ' is added to ' + t.label + ' (' + money(t.total) + ')' : ' becomes ' + v.name + '’s tab') + ', and ' + tableName(c.table_id) + ' is cleared.', 'Move to tab') : Promise.resolve(true);
						return check.then(function (yes) {
							if (!yes) { return; }
							if (t) { return api('POST', p + '/merge', { into: t.id }).then(function (j) { return allocated(j, t.label); }); }
							// From a table: off the table first, so it really becomes a tab.
							var off = c.table_id ? api('POST', p + '/move', { table_id: null }) : Promise.resolve();
							return off.then(function () { return api('POST', p + '/details', { covers: c.covers || 0, name: v.name }); }).then(function (j) { return allocated(j, v.name + '’s tab'); });
						});
					});
			},
			pay: function () {
				var full = c.due;
				if (full <= 0) { toast('Nothing left to pay on this bill.'); return Promise.resolve(); }
				var pence = function (v) { return Math.round((parseFloat(String(v || '0').replace(/[^0-9.]/g, '')) || 0) * 100); };
				var sp = S.split[c.id];
				if (sp) {
					// Splitting equally: each share is what's left, divided by the shares still to pay.
					var done = paidCount(c) - sp.start, left = Math.max(1, sp.ways - done), share = left <= 1 ? full : Math.round(full / left);
					return ask({ title: 'Split ' + sp.ways + ' ways · ' + money(full) + ' left', text: 'Share ' + Math.min(sp.ways, done + 1) + ' of ' + sp.ways + '.', choices: [{ label: 'Pay share ' + Math.min(sp.ways, done + 1) + ' · ' + money(share), cls: 'primary' }, { label: 'Pay all that’s left · ' + money(full) }, { label: 'Stop splitting', cls: 'ghost' }] })
						.then(function (v) {
							if (!v) { return; }
							if (v.choice === 2) { delete S.split[c.id]; toast('Not splitting any more.'); return; }
							var before = paidCount(c);
							return takePay(v.choice === 0 ? share : full, true).then(function () {
								var ck = S.check;
								if (!ck || ck.id !== c.id) { delete S.split[c.id]; return; }
								if (ck.due > 0 && paidCount(ck) > before) { toast(money(ck.due) + ' left to pay.'); setTimeout(function () { act('pay'); }, 350); }
							});
						});
				}
				return takePay(full, false);
				function takePay(due, isShare) {
				var opts = isShare ? [{ label: 'Card machine', cls: 'primary' }, { label: 'Cash' }] : [{ label: 'Card machine', cls: 'primary' }, { label: 'Cash' }, { label: 'Guest pays on their phone' }].concat(S.state.rooms && !Off.on ? [{ label: 'Charge to a room' }] : []);
				var splitAt = isShare ? -1 : opts.length;
				if (!isShare) { opts.push({ label: 'Split the bill', cls: 'ghost' }); }
				return ask({ title: (isShare ? 'Pay a share · ' : 'Take payment · ') + money(due), text: 'How is the guest paying?', choices: opts })
					.then(function (v) {
						if (!v) { return; }
						if (v.choice === splitAt) { return splitBill(c); }
						if (v.choice === 0 && S.state.card && !Off.on) { return cardMachine(c, due, pence); }
						if (v.choice === 0) {
							return ask({ title: 'Card machine · ' + money(due), text: 'Enter what went through on the card machine. Any tip the guest added there goes in Tip.', fields: [{ name: 'amount', label: 'Towards the bill (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: (due / 100).toFixed(2) }, { name: 'tip', label: 'Tip (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: '0' }], ok: 'Paid' })
								.then(function (x) { if (!x) { return; } return api('POST', p + '/pay', { method: 'card', amount: pence(x.amount), tip: pence(x.tip) }).then(gotCheck); });
						}
						if (v.choice === 1) {
							return ask({ title: 'Cash · ' + money(due), fields: [{ name: 'tendered', label: 'Cash handed over (' + CUR.s + ')', type: 'number', step: '0.01', inputmode: 'decimal', value: (due / 100).toFixed(2) }, { name: 'tip', label: 'Of which a tip (' + CUR.s + '), if the guest says to keep it', type: 'number', step: '0.01', inputmode: 'decimal', value: '0' }], ok: 'Paid' })
								.then(function (x) {
									if (!x) { return; }
									var given = pence(x.tendered), tip = pence(x.tip), amount = Math.min(due, Math.max(0, given - tip));
									openDrawer('cash');
									return api('POST', p + '/pay', { method: 'cash', amount: amount, tip: tip, tendered: given }).then(function (j) {
										var change = given - tip - amount; gotCheck(j); if (change > 0) { toast('Change to give: ' + money(change)); }
									});
								});
						}
						if (v.choice === 3) { return chargeRoom(c, p, due); }
						return api('POST', p + '/paylink', {}).then(function (j) {
							var qr = '';
							if (window.qrcode) { var q = qrcode(0, 'M'); q.addData(j.url); q.make(); qr = q.createSvgTag({ cellSize: 6, margin: 2, scalable: true }); }
							var timer = null;
							return ask({ title: 'Scan to pay ' + money(j.due), text: 'The guest scans this, adds a tip if they like, and pays by card, Apple Pay or Google Pay. This closes by itself when they’ve paid.',
								html: '<div class="payqr">' + qr + '</div><p class="payurl">' + esc(j.url) + '</p>',
								onOpen: function (form, finish) {
									timer = setInterval(function () {
										api('GET', p).then(function (k) { if (k.check && k.check.status === 'paid') { clearInterval(timer); finish(null); gotCheck(k); } }).catch(function () {});
									}, 3000);
								} }).then(function () { clearInterval(timer); return api('GET', p).then(gotCheck); });
						});
					});
				}
			},
			loyalty: function () {
				if (Off.on) { toast('Loyalty cards need the internet. Try again when the till is back online.', true); return Promise.resolve(); }
				var L = c.loyalty;
				if (L) {
					var bal = [L.stamps != null ? L.stamps + ' of ' + L.needed + ' stamps' : '', L.points != null ? L.points + ' points' : ''].filter(Boolean).join(' · ');
					var choices = (L.rewards || []).map(function (w) { return { label: w.label + ' (−' + money(w.pence) + ')', cls: 'primary' }; });
					choices.push({ label: 'Take the card off this bill', cls: 'ghost' });
					return ask({ title: L.holder + ' · ' + L.code, text: bal + (L.used ? '. On this bill: ' + L.used + '.' : (L.rewards && L.rewards.length ? '. A reward is ready.' : '. No reward ready yet. Stamps and points go on when the bill is paid.')), choices: choices })
						.then(function (v) {
							if (!v) { return; }
							if (v.choice === choices.length - 1) { return net('POST', p + '/loyalty/remove', {}).then(gotCheck); }
							return net('POST', p + '/loyalty/redeem', { key: L.rewards[v.choice].key }).then(function (j) { gotCheck(j); toast('Reward on the bill. It comes off the card when the bill is paid.'); });
						});
				}
				return ask({ title: S.state.loyalty || 'Loyalty card', text: 'Scan the card or type its number. Or find the guest by name, email or phone.', fields: [{ name: 'q', label: 'Card number or guest', placeholder: 'e.g. ABCD-EFGH' }], ok: 'Find',
					onOpen: function (form, finish) { var i = $('input[name=q]', form); i.setAttribute('autocomplete', 'off'); i.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); finish({ q: i.value }); } }); } })
					.then(function (v) {
						if (!v || !String(v.q || '').trim()) { return; }
						return net('POST', p + '/loyalty', { q: v.q }).then(function (j) {
							if (j.check) { gotCheck(j); toast('Card added: ' + j.check.loyalty.holder); return; }
							var m = j.matches || [];
							if (!m.length) { toast('No card found for “' + v.q + '”.', true); return; }
							return ask({ title: 'Which card?', choices: m.map(function (x) { return { label: x.holder + ' · ' + x.code + (x.contact ? ' · ' + x.contact : '') }; }) })
								.then(function (w) { if (!w) { return; } return net('POST', p + '/loyalty', { id: m[w.choice].id }).then(function (k) { gotCheck(k); toast('Card added: ' + k.check.loyalty.holder); }); });
						});
					});
			},
		}[name];
		if (run) { run().catch(fail); }
	}
	$$('[data-act]').forEach(function (b) { b.addEventListener('click', function () { act(b.getAttribute('data-act')); }); });

	// ---- Charge to a room (rooms & stays) ----------------------------------
	/** Asks which room (guests staying now or arriving today) a bill goes on. */
	function pickRoom(due) {
		return api('GET', '/rooms').then(function (j) {
			var rooms = j.rooms || [];
			if (!rooms.length) { toast('Nobody is staying tonight.', true); return null; }
			return ask({ title: 'Put ' + money(due) + ' on a room', text: 'It goes on their room bill, to pay when they check out.',
				choices: rooms.map(function (x) { return { label: x.room + ' · ' + x.name + (x.in ? '' : ' (not checked in)') + (x.leaving ? ' · leaving today' : '') }; }) })
				.then(function (v) { return v && v.choice != null ? rooms[v.choice] : null; });
		});
	}
	function chargeRoom(c, p, due) {
		return pickRoom(due).then(function (r) {
			if (!r) { return; }
			return api('POST', p + '/room', { stay: r.id }).then(function (k) { gotCheck(k); toast('Charged to ' + r.room + ' (' + r.name + ').'); });
		});
	}

	// ---- Menu --------------------------------------------------------------
	function renderMenu() {
		var menus = S.state.menus.slice();
		if (S.state.products && S.state.products.length) {
			// Stock products sold as they are, shown as their own tab grouped by category.
			var cats = {};
			S.state.products.forEach(function (p) {
				if (S.state.spa && p.kind === 'beauty') { return; } // these go on the Spa tab
				(cats[p.category] = cats[p.category] || []).push({ id: 'p' + p.id, pid: p.id, code: p.code, name: p.name, price: p.price, available: !p.out, options: [], left: p.left, colour: p.colour });
			});
			if (Object.keys(cats).length) menus.push({ id: 'products', name: 'Products', sections: Object.keys(cats).map(function (c, i) { return { id: 'pc' + i, name: c, items: cats[c] }; }) });
		}
		if (S.state.spa) { menus.push(spaMenu()); }
		var tabs = $('[data-mtabs]'); tabs.innerHTML = '';
		if (!menus.length) { $('[data-mitems]').innerHTML = '<p>No dishes with prices yet. Add them in BookSuite under Menu.</p>'; return; }
		if (S.menu >= menus.length) { S.menu = 0; }
		menus.forEach(function (m, idx) {
			var b = document.createElement('button'); b.type = 'button'; b.textContent = m.name; b.className = idx === S.menu ? 'on' : '';
			b.addEventListener('click', function () { S.menu = idx; S.section = null; renderMenu(); }); tabs.appendChild(b);
		});
		var m = menus[S.menu];
		var secs = $('[data-msecs]'); secs.innerHTML = '';
		var big = S.state.screen && S.state.screen.layout === 'buttons', q0 = (S.q || '').trim();
		var side = S.state.screen && S.state.screen.layout === 'side';
		$('.mpane').classList.toggle('side', side);
		$('.mpane').classList.toggle('tiles', big);
		secs.hidden = big;
		if (big) {
			// A grid of tiles: menus (Food, Drinks…), then their categories, then the items.
			tabs.innerHTML = '';
			// Menus stay along the top (All, Food, Drinks…) so you can switch at any time.
			var atTop = S.menuPicked !== true && menus.length > 1;
			var top = function (label, on, fn) { var c = document.createElement('button'); c.type = 'button'; c.className = on ? 'on' : ''; c.textContent = label; c.addEventListener('click', fn); tabs.appendChild(c); };
			if (menus.length > 1) { top(favKeys().length ? '★ All' : 'All', atTop, function () { S.menuPicked = false; S.section = null; renderMenu(); }); }
			menus.forEach(function (mm, idx) {
				top(mm.name, !atTop && idx === S.menu, function () { S.menu = idx; S.menuPicked = true; S.section = mm.sections.length === 1 ? mm.sections[0].id : null; renderMenu(); });
			});
			if (S.state.staff && S.state.staff.manager) {
				var ed = document.createElement('button'); ed.type = 'button'; ed.className = 'crumb edit' + (S.editTiles ? ' on' : '');
				ed.textContent = S.editTiles ? 'Done' : 'Edit tiles';
				ed.addEventListener('click', function () { S.editTiles = !S.editTiles; if (S.editTiles) { toast('Tap any tile (a dish, a category or a menu) to change its colour or add it to the favourites.'); } renderMenu(); });
				tabs.appendChild(ed);
			}
			if (atTop) { S.section = null; }
			if (!q0) {
				var grid = $('[data-mitems]');
				var tile = function (name, sub, pic, fn, colour, edit) {
					var b = document.createElement('button'); b.type = 'button'; b.className = 'mcat' + (pic ? ' pic' : '') + (S.editTiles && edit ? ' editing' : '');
					if (pic) { b.style.backgroundImage = 'url("' + pic.replace(/"/g, '%22') + '")'; }
					if (colour) { paint(b, colour); }
					if (S.editTiles && edit) { fn = edit; }
					b.innerHTML = '<span><b>' + esc(name) + '</b><small>' + esc(sub) + '</small></span>';
					b.addEventListener('click', fn); grid.appendChild(b);
				};
				var photoOf = function (items) { return S.state.screen.images ? (items.filter(function (it) { return it.photo; })[0] || {}).photo : null; };
				if (atTop) {
					grid.innerHTML = ''; grid.classList.add('cats');
					favourites(menus, grid);
					menus.forEach(function (mm, idx) {
						var all = []; mm.sections.forEach(function (sx) { all = all.concat(sx.items); });
						tile(mm.name, mm.sections.length + ' categor' + (mm.sections.length === 1 ? 'y' : 'ies'), photoOf(all), function () { S.menu = idx; S.menuPicked = true; S.section = mm.sections.length === 1 ? mm.sections[0].id : null; renderMenu(); },
							mm.colour, typeof mm.id !== 'number' ? null : function () { editTile('menu', mm.id, mm.name, mm.colour, 'm' + mm.id); });
					});
					return;
				}
				if (m.sections.length > 1 && (S.section === null || !m.sections.some(function (s) { return s.id === S.section; }))) {
					S.section = null;
					grid.innerHTML = ''; grid.classList.add('cats');
					if (menus.length === 1) { favourites(menus, grid); }
					m.sections.forEach(function (sx) { tile(sx.name, sx.items.length + ' item' + (sx.items.length === 1 ? '' : 's'), photoOf(sx.items), function () { S.section = sx.id; renderMenu(); },
						sx.colour, typeof sx.id === 'number' ? function () { editTile('section', sx.id, sx.name, sx.colour, 's' + sx.id); } : null); });
					return;
				}
			}
		}
		$('[data-mitems]').classList.remove('cats');
		if (S.section === null || !m.sections.some(function (s) { return s.id === S.section; })) { S.section = m.sections[0].id; }
		if (big) {
			secs.hidden = m.sections.length < 2;
			if (!secs.hidden) {
				var bk = document.createElement('button'); bk.type = 'button'; bk.className = 'secback'; bk.textContent = '‹ Categories';
				bk.addEventListener('click', function () { S.section = null; renderMenu(); }); secs.appendChild(bk);
			}
		}
		m.sections.forEach(function (s) {
			var b = document.createElement('button'); b.type = 'button'; b.className = (s.id === S.section ? 'on' : '') + (side ? ' msq' : '');
			if (side) {
				// Square category buttons down the left, with a dish photo if there is one.
				var pic = S.state.screen && S.state.screen.images ? (s.items.filter(function (it) { return it.photo; })[0] || {}).photo : null;
				if (pic) { b.className += ' pic'; b.style.backgroundImage = 'url("' + pic.replace(/"/g, '%22') + '")'; }
				b.innerHTML = '<span>' + esc(s.name) + '</span>';
			} else { b.textContent = s.name; }
			b.addEventListener('click', function () { S.section = s.id; S.q = ''; var sb = $('[data-tsearch]'); if (sb) { sb.value = ''; } renderMenu(); }); secs.appendChild(b);
		});
		var sec = m.sections.filter(function (s) { return s.id === S.section; })[0];
		var box = $('[data-mitems]'); box.innerHTML = '';
		var q = (S.q || '').trim().toLowerCase(), list = sec.items;
		if (q) {
			// Search across every menu and product, not just this tab.
			list = [];
			menus.forEach(function (mm) { mm.sections.forEach(function (ss) { ss.items.forEach(function (it) { if (it.name.toLowerCase().indexOf(q) > -1 || (it.code && String(it.code).toLowerCase() === q)) { list.push(it); } }); }); });
			if (!list.length) { box.innerHTML = '<p>Nothing matches “' + esc(S.q) + '”.</p>'; return; }
		}
		list.forEach(function (it) { box.appendChild(itemTile(it)); });
	}
	/** The Spa tab: today's bookings still to pay, treatments to sell, and beauty products. */
	function spaMenu() {
		var sp = S.state.spa, secs = [], cats = {};
		var today = (sp.today || []).map(function (a) {
			return { id: 'a' + a.id, aid: a.id, spa: true, name: a.time + ' ' + a.name, sub: a.service, price: a.price, available: !a.onBill, onBill: a.onBill, medical: a.medical, options: [], colour: a.colour };
		});
		if (today.length) { secs.push({ id: 'spa-today', name: 'Today’s bookings', items: today }); }
		(sp.services || []).forEach(function (t) { (cats[t.category] = cats[t.category] || []).push({ id: 't' + t.id, sid: t.id, spa: true, name: t.name, sub: t.length, price: t.price, available: true, options: [], colour: t.colour }); });
		Object.keys(cats).forEach(function (c, i) { secs.push({ id: 'spa-c' + i, name: c, items: cats[c] }); });
		var beauty = (S.state.products || []).filter(function (p) { return p.kind === 'beauty'; }).map(function (p) { return { id: 'p' + p.id, pid: p.id, code: p.code, name: p.name, price: p.price, available: !p.out, options: [], left: p.left, colour: p.colour }; });
		if (beauty.length) { secs.push({ id: 'spa-beauty', name: 'Beauty products', items: beauty }); }
		if (!secs.length) { secs.push({ id: 'spa-none', name: 'Spa', items: [] }); }
		return { id: 'spa', name: sp.name || 'Spa', sections: secs };
	}
	/** One item tile: tap to add it (or, editing tiles, to change it). */
	function itemTile(it) {
		if (it.spa) {
			// Spa treatments and bookings: tap to put on the bill. No tile editing.
			var sb = document.createElement('button'); sb.type = 'button'; sb.className = 'mi' + (it.available ? '' : ' out');
			if (it.colour && it.available) { paint(sb, it.colour); }
			sb.innerHTML = '<b>' + esc(it.name) + '</b><span>' + (it.onBill ? 'On a bill' : money(it.price)) + '</span>' + (it.sub ? '<small style="font-size:11px">' + esc(it.sub) + '</small>' : '') + (it.medical ? '<small style="font-size:11px;color:#b3141f;font-weight:700">! Health: ' + esc(it.medical) + '</small>' : '');
			if (it.medical) { sb.style.boxShadow = 'inset 4px 0 0 #c81e2a'; }
			sb.disabled = !it.available || S.editTiles;
			sb.addEventListener('click', function () { addItem(it); });
			return sb;
		}
			var b = document.createElement('button'); b.type = 'button';
			var key = it.pid ? 'p' + it.pid : 'i' + it.id, fav = favKeys().indexOf(key) > -1;
			b.className = 'mi' + (it.available ? '' : ' out') + (it.options.length ? ' opt' : '') + (S.editTiles ? ' editing' : '') + (fav ? ' fav' : '');
			if (it.colour && it.available) { paint(b, it.colour); }
			b.innerHTML = '<b>' + esc(it.name) + '</b><span>' + (it.available ? money(it.price) : (it.pid ? 'Out of stock' : 'Sold out')) + '</span>' + (it.left ? '<small style="font-size:11px;color:#3c6146">' + esc(it.left) + ' left</small>' : '');
			if (S.state.screen && S.state.screen.itemImages && (it.photo || anyPhotos())) {
				// The dish's photo on top, name and price underneath. Dishes without a photo get a plain panel with their initials, so the tiles line up.
				b.classList.add('withpic');
				var ini = String(it.name || '').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
				b.innerHTML = (it.photo ? '<img src="' + esc(it.photo) + '" alt="" loading="lazy">' : '<i class="nopic">' + esc(ini) + '</i>') + '<div class="mt">' + b.innerHTML + '</div>';
			}
			b.disabled = !it.available && !S.editTiles;
			b.addEventListener('click', function () {
				if (S.editTiles) { editTile(it.pid ? 'product' : 'item', it.pid || it.id, it.name, it.colour, key); return; }
				addItem(it);
			});
			return b;
	}
	/** Does any dish on this till have a photo? Worked out once. */
	function anyPhotos() {
		if (S.anyPhotos === undefined) { S.anyPhotos = ((S.state && S.state.menus) || []).some(function (m) { return (m.sections || []).some(function (sx) { return (sx.items || []).some(function (it) { return it.photo; }); }); }); }
		return S.anyPhotos;
	}
	function favKeys() { return (S.state && S.state.screen && S.state.screen.favourites) || []; }
	/** Favourites for this till, shown first on the home screen: dishes and drinks, and shortcuts to categories or menus. */
	function favourites(menus, grid) {
		var keys = favKeys(); if (!keys.length) { return; }
		var all = {};
		menus.forEach(function (mm, mi) {
			if (typeof mm.id === 'number') { all['m' + mm.id] = { kind: 'menu', obj: mm, mi: mi }; }
			mm.sections.forEach(function (sx) {
				if (typeof sx.id === 'number') { all['s' + sx.id] = { kind: 'section', obj: sx, mi: mi }; }
				sx.items.forEach(function (it) { all[it.pid ? 'p' + it.pid : 'i' + it.id] = { kind: 'item', obj: it }; });
			});
		});
		var found = keys.map(function (k) { return all[k] ? Object.assign({ key: k }, all[k]) : null; }).filter(Boolean); if (!found.length) { return; }
		var h = document.createElement('div'); h.className = 'favh'; h.textContent = '★ Favourites'; grid.appendChild(h);
		found.forEach(function (f) {
			if (f.kind === 'item') { grid.appendChild(itemTile(f.obj)); return; }
			// A shortcut tile straight to a category or a menu.
			var o = f.obj, b = document.createElement('button'); b.type = 'button';
			b.className = 'mcat favcat' + (S.editTiles ? ' editing' : '');
			if (o.colour) { paint(b, o.colour); }
			var n = f.kind === 'section' ? o.items.length + ' item' + (o.items.length === 1 ? '' : 's') : o.sections.length + ' categor' + (o.sections.length === 1 ? 'y' : 'ies');
			b.innerHTML = '<span><b>' + esc(o.name) + '</b><small>★ ' + n + '</small></span>';
			b.addEventListener('click', function () {
				if (S.editTiles) { editTile(f.kind, o.id, o.name, o.colour, f.key); return; }
				S.menu = f.mi; S.menuPicked = true;
				S.section = f.kind === 'section' ? o.id : (o.sections.length === 1 ? o.sections[0].id : null);
				renderMenu();
			});
			grid.appendChild(b);
		});
		var h2 = document.createElement('div'); h2.className = 'favh'; h2.textContent = 'Menus'; grid.appendChild(h2);
	}
	var SWATCHES = ['#5f6d52', '#4f7a5a', '#2f6f6a', '#5e85a0', '#3d5a80', '#6b5b95', '#9a4f5c', '#b5523b', '#c0822f', '#8a5a3c', '#d9c4a1', '#e1ede3', '#f6d6d0', '#2b2f27'];
	function paint(b, colour) {
		b.style.backgroundColor = colour;
		var r = parseInt(colour.substr(1, 2), 16), g = parseInt(colour.substr(3, 2), 16), bl = parseInt(colour.substr(5, 2), 16);
		var dark = (r * 299 + g * 587 + bl * 114) / 1000 < 150;
		b.style.color = dark ? '#fff' : '#2b2f27'; b.classList.toggle('darktile', dark);
	}
	/** Managers: change a tile's colour, and make dishes favourites on this till. */
	function editTile(kind, id, name, colour, key) {
		var fav = key ? favKeys().indexOf(key) > -1 : false;
		var html = '<div class="swatches">' + SWATCHES.map(function (c) { return '<button type="button" class="sw' + (c === colour ? ' on' : '') + '" data-sw="' + c + '" style="background:' + c + '" aria-label="' + c + '"></button>'; }).join('') +
			'<button type="button" class="sw none' + (!colour ? ' on' : '') + '" data-sw="">Default</button></div>';
		return ask({ title: name, text: 'Choose a colour for this tile' + (key ? ', or add it to the favourites on this till’s home screen.' : '.'), html: html,
			choices: key ? [{ label: fav ? '★ Remove from favourites' : '★ Add to favourites', cls: fav ? '' : 'primary' }] : [],
			onOpen: function (form, finish) { $$('[data-sw]', form).forEach(function (x) { x.addEventListener('click', function () { finish({ colour: x.getAttribute('data-sw') }); }); }); } })
			.then(function (v) {
				if (!v) { return; }
				var body = { kind: kind, id: id };
				if (v.choice === 0) { body.favourite = !fav; } else { body.colour = v.colour || null; }
				return api('POST', '/tiles', body).then(function () { return api('GET', '/state'); }).then(function (st) { S.state = st; renderMenu(); toast(v.choice === 0 ? (fav ? 'Removed from favourites.' : 'Added to favourites.') : 'Colour saved.'); });
			}).catch(fail);
	}
	// Camera scanning (tablets): reads the barcode and does what pressing Enter in the search box does.
	(function () {
		var cam = $('[data-camscan]'), s = $('[data-tsearch]'); if (!cam || !s) { return; }
		if (!window.BookSuiteScan) { cam.hidden = true; return; }
		cam.addEventListener('click', function () {
			window.BookSuiteScan.open().then(function (code) {
				if (!code) { return; }
				s.value = code; S.q = code; renderMenu();
				s.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
			});
		});
	})();
	// Search box: type to filter; a barcode scanner types the code and presses Enter, which adds the product straight away.
	(function () {
		var s = $('[data-tsearch]'); if (!s) { return; }
		s.addEventListener('input', function () { S.q = s.value; renderMenu(); });
		s.addEventListener('keydown', function (e) {
			if (e.key !== 'Enter') { return; }
			e.preventDefault();
			var code = s.value.trim(); if (!code || !S.state) { return; }
			var hit = (S.state.products || []).filter(function (p) { return p.code && String(p.code).toLowerCase() === code.toLowerCase(); })[0];
			// A product with that barcode: add it straight away (or ask its options).
			var prod = null;
			var vpick = null;
			if (!hit) { (S.state.menus || []).forEach(function (mm) { mm.sections.forEach(function (ss) { ss.items.forEach(function (x) {
				if (!prod && x.code && String(x.code).toLowerCase() === code.toLowerCase()) { prod = x; }
				// A size's own barcode: that product, with that size already chosen.
				if (!prod && x.vcodes && x.vcodes[code.toLowerCase()] !== undefined) { prod = x; vpick = [[x.options.findIndex(function (g) { return g.variants; }), x.vcodes[code.toLowerCase()]]]; }
			}); }); }); }
			if (prod) {
				if (!S.check && !S.sale) { toast('Open a bill first.'); return; }
				if (!prod.available) { toast(prod.name + ' is sold out.', true); }
				else { addItem(prod, vpick); }
				s.value = ''; S.q = ''; renderMenu();
				return;
			}
			if (hit) {
				if (!S.check && !S.sale) { toast('Open a bill first.'); return; }
				if (hit.out) { toast(hit.name + ' is out of stock.', true); }
				else { addItem({ pid: hit.id, name: hit.name }); }
				s.value = ''; S.q = ''; renderMenu();
			}
		});
	})();
	function addItem(it, preset) {
		if (!S.check) {
			if (!S.sale) { return; }
			ensureCheck().then(function () { addItem(it, preset); }).catch(fail);
			return;
		}
		if (it.spa) {
			api('POST', '/checks/' + S.check.id + '/spa', it.aid ? { appointment_id: it.aid } : { service_id: it.sid })
				.then(function (j) { gotCheck(j); toast((it.sub && it.aid ? it.sub : it.name) + ' added'); refresh(); }).catch(fail);
			return;
		}
		if (it.pid) {
			api('POST', '/checks/' + S.check.id + '/products', { product_id: it.pid, qty: 1 }).then(function (j) { gotCheck(j); toast(it.name + ' added'); refresh(); }).catch(fail);
			return;
		}
		var course = $('[data-course]').value, seat = $('[data-seat]').value;
		function send(opts, notes) {
			return api('POST', '/checks/' + S.check.id + '/items', { item_id: it.id, qty: 1, opts: opts, notes: notes || null, course: course ? +course : null, seat: seat ? +seat : null })
				.then(function (j) { gotCheck(j); toast(it.name + ' added'); });
		}
		if (!it.options.length) { send([], null).catch(fail); return; }
		// Scanned a size's barcode: add that size, no questions (unless there are other choices to make).
		if (preset && preset[0][0] > -1 && it.options.filter(function (g) { return !g.variants && g.min; }).length === 0) { send(preset, null).catch(fail); return; }
		// Options and extras as big tiles to tap. "Choose 1" groups pick one; others toggle, up to their limit.
		var pick = it.options.map(function () { return []; });
		var oneTap = it.options.length === 1 && it.options[0].min === 1 && it.options[0].max === 1;
		var html = '<h2>' + esc(it.name) + ' · ' + money(it.price) + '</h2>';
		it.options.forEach(function (g, gi) {
			html += '<div class="ogroup"><p class="olabel"><b>' + esc(g.name) + '</b> <small>' + (g.min && g.min === g.max ? 'choose ' + g.min : g.max ? 'up to ' + g.max : 'optional') + '</small></p><div class="otiles">';
			g.choices.forEach(function (c, ci) { html += '<button type="button" class="otile" data-g="' + gi + '" data-c="' + ci + '"><b>' + esc(c.name) + '</b>' + (c.price_pence ? '<span>+' + money(c.price_pence) + '</span>' : '') + '</button>'; });
			html += '</div></div>';
		});
		if (it.course !== 9) { html += '<button type="button" class="onote" data-onote>+ Note for the kitchen</button><input class="onotein" name="notes" autocomplete="off" placeholder="e.g. no onions" hidden>'; }
		html += '<p class="err" data-operr></p><div class="row"><button class="tbtn ghost" value="cancel" formnovalidate>Cancel</button>' + (oneTap ? '' : '<button class="tbtn primary" type="button" data-oadd>Add</button>') + '</div>';
		dlgForm.innerHTML = html;
		dlg.onclose = null;
		function done() {
			var opts = [], bad = null;
			it.options.forEach(function (g, gi) {
				if (pick[gi].length < g.min || (g.max && pick[gi].length > g.max)) { bad = bad || 'Choose ' + g.name.toLowerCase() + '.'; }
				pick[gi].forEach(function (ci) { opts.push([gi, ci]); });
			});
			if (bad) { $('[data-operr]', dlgForm).textContent = bad; return; }
			var n = $('input[name=notes]', dlgForm);
			dlg.close();
			send(opts, n ? n.value : null).catch(fail);
		}
		$$('.otile', dlgForm).forEach(function (t) {
			t.addEventListener('click', function () {
				var gi = +t.getAttribute('data-g'), ci = +t.getAttribute('data-c'), g = it.options[gi], at = pick[gi].indexOf(ci);
				if (g.max === 1) { pick[gi] = at > -1 && !g.min ? [] : [ci]; }
				else if (at > -1) { pick[gi].splice(at, 1); }
				else if (!g.max || pick[gi].length < g.max) { pick[gi].push(ci); }
				else { $('[data-operr]', dlgForm).textContent = 'Up to ' + g.max + ' ' + g.name.toLowerCase() + '.'; return; }
				$('[data-operr]', dlgForm).textContent = '';
				$$('.otile[data-g="' + gi + '"]', dlgForm).forEach(function (x) { x.classList.toggle('on', pick[gi].indexOf(+x.getAttribute('data-c')) > -1); });
				if (oneTap) { done(); }
			});
		});
		var nb = $('[data-onote]', dlgForm);
		if (nb) { nb.addEventListener('click', function () { nb.hidden = true; var n = $('input[name=notes]', dlgForm); n.hidden = false; n.focus(); }); }
		var add = $('[data-oadd]', dlgForm); if (add) { add.addEventListener('click', done); }
		dlg.showModal();
	}

	// Start
	refresh();
	setInterval(function () { if (S.state && !S.check && (!$('[data-view=tables]').hidden || !$('[data-view=tabs]').hidden) && !dlg.open) { refresh(); } }, 15000);
	// While offline (or with changes still to send), keep checking for the internet.
	setInterval(function () { if ((Off.on || Off.q.length) && !dlg.open) { goOnline(); } }, 10000);
	window.addEventListener('online', function () { Off.lastTry = 0; goOnline(); });
	paintOff();
	if ('serviceWorker' in navigator && location.protocol === 'https:') { navigator.serviceWorker.register('/sw.js').catch(function () {}); }
})();
