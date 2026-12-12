/* BookSuite till. Everything goes through the server: the browser never decides a price. */
(function () {
	var root = document.getElementById('till');
	if (!root) { return; }
	var base = root.getAttribute('data-base');
	var csrf = document.querySelector('meta[name=csrf-token]').content;
	var S = { state: null, check: null, menu: 0, section: null, pin: '', idleTimer: null };
	var $ = function (s, el) { return (el || root).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
	var dlg = $('[data-dlg]'), dlgForm = $('[data-dlgform]');
	function money(p) { return '£' + ((p || 0) / 100).toFixed(2); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function toast(msg, bad) {
		var t = $('[data-toast]'); t.textContent = msg; t.className = 'ttoast' + (bad ? ' bad' : ''); t.hidden = false;
		clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 2600);
	}

	// ---- Server calls ----------------------------------------------------
	function api(method, path, body) {
		return fetch(base + path, {
			method: method,
			headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
			body: body ? JSON.stringify(body) : undefined,
			credentials: 'same-origin',
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.status === 423) { showLock(); throw new Error('locked'); }
				if (r.status === 419) { location.reload(); throw new Error('expired'); }
				if (!r.ok) { var e = new Error(firstError(j)); e.data = j; e.status = r.status; throw e; }
				return j;
			});
		});
	}
	function firstError(j) {
		if (j && j.errors) { var k = Object.keys(j.errors)[0]; return j.errors[k][0]; }
		return (j && j.message) || 'Something went wrong. Please try again.';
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
				if (done) { return; }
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
	}
	function showLock() { S.pin = ''; dots(); S.state = null; S.check = null; $('[data-staffname]').textContent = ''; show('lock'); }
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
		api('POST', '/unlock', { pin: pin }).then(function (st) { loaded(st); }).catch(function (e) { $('[data-pinmsg]').innerHTML = '<span class="err">' + esc(e.message) + '</span>'; });
	}
	$('[data-lock]').addEventListener('click', function () { api('POST', '/lock').then(showLock); });

	// Lock after the restaurant's idle time on this device too.
	function poke() {
		clearTimeout(S.idleTimer);
		if (S.state && S.state.lockMinutes) { S.idleTimer = setTimeout(function () { api('POST', '/lock').then(showLock); }, S.state.lockMinutes * 60000); }
	}
	['pointerdown', 'keydown'].forEach(function (ev) { document.addEventListener(ev, poke, true); });

	// ---- Tables ----------------------------------------------------------
	function loaded(st) {
		if (st.locked) { showLock(); return; }
		S.state = st;
		$('[data-staffname]').textContent = st.staff.name + (st.staff.manager ? ' (manager)' : '');
		$('[data-pinmsg]').textContent = 'Enter your PIN';
		renderTables();
		if (S.check) { show('bill'); } else { show('tables'); }
		poke();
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
		if (!S.state.tables.length) { box.innerHTML = '<p>No tables yet. Add them in BookSuite under Tables &amp; rooms, or use Quick sale.</p>'; }
		var tabs = $('[data-tabs]'); tabs.innerHTML = '';
		S.state.tabs.forEach(function (c) {
			var b = document.createElement('button'); b.type = 'button'; b.textContent = c.label + ' · ' + money(c.total);
			b.addEventListener('click', function () { openCheck(c.id); }); tabs.appendChild(b);
		});
		if (!S.state.tabs.length) { tabs.innerHTML = '<small>None open.</small>'; }
	}
	function newCheck(t) {
		ask({ title: t ? 'Open ' + t.name : 'Quick sale', fields: [{ name: 'covers', label: 'Covers', type: 'number', inputmode: 'numeric', value: t ? '' : '' }].concat(t ? [] : [{ name: 'name', label: 'Name (optional)', placeholder: 'e.g. Bar tab: Sam' }]), ok: 'Open bill' })
			.then(function (v) { if (!v) { return; } return api('POST', '/checks', { table_id: t ? t.id : null, covers: +v.covers || 0, name: v.name || null }).then(gotCheck); })
			.catch(fail);
	}
	function openCheck(id) { api('GET', '/checks/' + id).then(gotCheck).catch(fail); }
	$$('[data-go]').forEach(function (b) {
		b.addEventListener('click', function () {
			if (b.getAttribute('data-go') === 'quick') { newCheck(null); return; }
			S.check = null; refresh(); show('tables');
		});
	});
	$('[data-back]').addEventListener('click', function () { S.check = null; refresh(); show('tables'); });

	// ---- Bill --------------------------------------------------------------
	var COURSES = { 1: 'Starters', 2: 'Mains', 3: 'Desserts', 9: 'Drinks' };
	function gotCheck(j) {
		if (j.closed) { S.check = null; refresh(); show('tables'); return; }
		S.check = j.check;
		if (S.check.status === 'paid') { toast('Paid in full. Bill closed.'); S.check = null; refresh(); show('tables'); return; }
		if (S.check.status !== 'open') { toast('That bill is closed.'); S.check = null; refresh(); return; }
		show('bill'); renderBill();
		if (!$('[data-mitems]').children.length) { renderMenu(); }
	}
	function renderBill() {
		var c = S.check;
		$('[data-blabel]').textContent = c.label + ' · #' + c.number;
		$('[data-bmeta]').textContent = (c.covers ? c.covers + ' covers' : '') + (c.name && c.name !== c.label ? ' · ' + c.name : '') + (c.guest && c.guest.visits ? ' · visit ' + (c.guest.visits + 1) : '');
		var al = $('[data-ballergy]');
		al.hidden = !(c.guest && c.guest.allergies);
		if (c.guest && c.guest.allergies) { al.textContent = '⚠ Allergies: ' + c.guest.allergies; }
		var box = $('[data-bitems]'); box.innerHTML = '';
		var last = null, held = 0;
		c.items.forEach(function (i) {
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
		if (c.paid) { t += '<div><span>Paid</span><span>−' + money(c.paid) + '</span></div>'; }
		t += '<div class="big"><span>' + (c.paid ? 'Left to pay' : 'Total') + '</span><span>' + money(c.paid ? c.due : c.total) + '</span></div>';
		$('[data-btotals]').innerHTML = t;
		$('[data-heldn]').textContent = held ? '(' + held + ')' : '';
		$('[data-act=send]').disabled = !held;
	}
	function itemActions(i) {
		var choices = [];
		if (i.status === 'held') {
			choices.push({ label: 'One more', run: function () { return api('POST', '/items/' + i.id + '/qty', { qty: i.qty + 1 }); } });
			choices.push({ label: 'One fewer', run: function () { return api('POST', '/items/' + i.id + '/qty', { qty: i.qty - 1 }); } });
			choices.push({ label: 'Remove', cls: 'danger', run: function () { return api('POST', '/items/' + i.id + '/void', {}); } });
		} else {
			choices.push({ label: 'Void (take off the bill)', cls: 'danger', run: function () {
				return ask({ title: 'Void ' + i.name, fields: [{ name: 'reason', label: 'Why?', type: 'select', options: [['Sent back', 'Sent back'], ['Wrong order', 'Wrong order'], ['Not wanted', 'Not wanted'], ['Spilled or dropped', 'Spilled or dropped'], ['Waste', 'Waste'], ['Other', 'Other']] }], ok: 'Void it' })
					.then(function (v) { if (!v) { throw new Error('cancelled'); } return guarded('POST', '/items/' + i.id + '/void', { reason: v.reason }); });
			} });
		}
		ask({ title: i.qty + '× ' + i.name, choices: choices.map(function (c) { return { label: c.label, cls: c.cls }; }) })
			.then(function (v) { if (!v) { return; } return choices[v.choice].run().then(gotCheck); }).catch(fail);
	}
	function act(name) {
		var c = S.check; if (!c) { return; }
		var p = '/checks/' + c.id;
		var run = {
			send: function () { return api('POST', p + '/send', {}).then(function (j) { gotCheck(j); toast((j.sent || 0) + ' sent to the kitchen'); }); },
			sendcourse: function () {
				return ask({ title: 'Send which course?', choices: [1, 2, 3, 9].map(function (n) { return { label: COURSES[n] }; }) })
					.then(function (v) { if (!v) { return; } var n = [1, 2, 3, 9][v.choice]; return api('POST', p + '/send', { course: n }).then(function (j) { gotCheck(j); toast(j.sent ? COURSES[n] + ' sent' : 'No ' + COURSES[n].toLowerCase() + ' waiting'); }); });
			},
			discount: function () {
				return ask({ title: 'Discount', fields: [{ name: 'kind', label: 'Type', type: 'select', options: [['percent', 'Percentage'], ['amount', 'Amount (£)']] }, { name: 'value', label: 'How much', type: 'number', step: '0.01', inputmode: 'decimal', placeholder: 'e.g. 10' }, { name: 'note', label: 'Reason', placeholder: 'e.g. Staff, birthday, complaint' }], ok: 'Apply' })
					.then(function (v) { if (!v) { return; } var b = { note: v.note || null }; if (v.kind === 'percent') { b.percent = Math.round(+v.value || 0); } else { b.amount = +v.value || 0; } return guarded('POST', p + '/discount', b).then(gotCheck); });
			},
			service: function () {
				return ask({ title: 'Service charge', choices: [0, 10, 12, 12.5, 15].map(function (n) { return { label: n ? n + '%' : 'None' }; }) })
					.then(function (v) { if (!v) { return; } return api('POST', p + '/service', { percent: Math.round([0, 10, 12, 12.5, 15][v.choice]) }).then(gotCheck); });
			},
			move: function () {
				var free = S.state.tables.filter(function (t) { return !t.check || t.check.id === c.id; });
				return ask({ title: 'Move to which table?', fields: [{ name: 't', label: 'Table', type: 'select', options: [['', 'No table (keep as a bill)']].concat(free.map(function (t) { return [t.id, t.name]; })), value: c.table_id || '' }], ok: 'Move' })
					.then(function (v) { if (!v) { return; } return api('POST', p + '/move', { table_id: v.t || null }).then(gotCheck); });
			},
			details: function () {
				return ask({ title: 'Bill details', fields: [{ name: 'covers', label: 'Covers', type: 'number', inputmode: 'numeric', value: c.covers }, { name: 'name', label: 'Name', value: c.name || '' }], ok: 'Save' })
					.then(function (v) { if (!v) { return; } return api('POST', p + '/details', { covers: +v.covers || 0, name: v.name || null }).then(gotCheck); });
			},
			custom: function () {
				return ask({ title: 'Other item', text: 'For things not on the menu, e.g. corkage. Needs a manager.', fields: [{ name: 'name', label: 'What' }, { name: 'price', label: 'Price (£)', type: 'number', step: '0.01', inputmode: 'decimal' }, { name: 'vat', label: 'VAT', type: 'select', options: [['20', '20% (standard)'], ['5', '5%'], ['0', '0% (zero rated)']] }], ok: 'Add' })
					.then(function (v) { if (!v || !v.name) { return; } return guarded('POST', p + '/custom', { name: v.name, price: +v.price || 0, vat: +v.vat }).then(gotCheck); });
			},
			voidcheck: function () {
				return ask({ title: 'Cancel this bill?', text: 'Use this for bills opened by mistake. Anything already sent needs a reason and a manager.', fields: [{ name: 'reason', label: 'Reason', placeholder: 'e.g. Opened by mistake' }], ok: 'Cancel bill' })
					.then(function (v) { if (!v) { return; } return guarded('POST', p + '/void', { reason: v.reason || null }).then(gotCheck); });
			},
			pay: function () {
				var due = c.due;
				if (due <= 0) { toast('Nothing left to pay on this bill.'); return Promise.resolve(); }
				var pence = function (v) { return Math.round((parseFloat(String(v || '0').replace(/[^0-9.]/g, '')) || 0) * 100); };
				return ask({ title: 'Take payment · ' + money(due), text: 'How is the guest paying?', choices: [{ label: 'Card machine', cls: 'primary' }, { label: 'Cash' }, { label: 'Guest pays on their phone' }] })
					.then(function (v) {
						if (!v) { return; }
						if (v.choice === 0) {
							return ask({ title: 'Card machine · ' + money(due), text: 'Enter what went through on the card machine. Any tip the guest added there goes in Tip.', fields: [{ name: 'amount', label: 'Towards the bill (£)', type: 'number', step: '0.01', inputmode: 'decimal', value: (due / 100).toFixed(2) }, { name: 'tip', label: 'Tip (£)', type: 'number', step: '0.01', inputmode: 'decimal', value: '0' }], ok: 'Paid' })
								.then(function (x) { if (!x) { return; } return api('POST', p + '/pay', { method: 'card', amount: pence(x.amount), tip: pence(x.tip) }).then(gotCheck); });
						}
						if (v.choice === 1) {
							return ask({ title: 'Cash · ' + money(due), fields: [{ name: 'tendered', label: 'Cash handed over (£)', type: 'number', step: '0.01', inputmode: 'decimal', value: (due / 100).toFixed(2) }, { name: 'tip', label: 'Of which a tip (£), if the guest says to keep it', type: 'number', step: '0.01', inputmode: 'decimal', value: '0' }], ok: 'Paid' })
								.then(function (x) {
									if (!x) { return; }
									var given = pence(x.tendered), tip = pence(x.tip), amount = Math.min(due, Math.max(0, given - tip));
									return api('POST', p + '/pay', { method: 'cash', amount: amount, tip: tip, tendered: given }).then(function (j) {
										var change = given - tip - amount; gotCheck(j); if (change > 0) { toast('Change to give: ' + money(change)); }
									});
								});
						}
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
			},
		}[name];
		if (run) { run().catch(fail); }
	}
	$$('[data-act]').forEach(function (b) { b.addEventListener('click', function () { act(b.getAttribute('data-act')); }); });

	// ---- Menu --------------------------------------------------------------
	function renderMenu() {
		var menus = S.state.menus.slice();
		if (S.state.products && S.state.products.length) {
			// Stock products sold as they are, shown as their own tab grouped by category.
			var cats = {};
			S.state.products.forEach(function (p) { (cats[p.category] = cats[p.category] || []).push({ id: 'p' + p.id, pid: p.id, code: p.code, name: p.name, price: p.price, available: !p.out, options: [], left: p.left }); });
			menus.push({ id: 'products', name: 'Products', sections: Object.keys(cats).map(function (c, i) { return { id: 'pc' + i, name: c, items: cats[c] }; }) });
		}
		var tabs = $('[data-mtabs]'); tabs.innerHTML = '';
		if (!menus.length) { $('[data-mitems]').innerHTML = '<p>No dishes with prices yet. Add them in BookSuite under Menu.</p>'; return; }
		if (S.menu >= menus.length) { S.menu = 0; }
		menus.forEach(function (m, idx) {
			var b = document.createElement('button'); b.type = 'button'; b.textContent = m.name; b.className = idx === S.menu ? 'on' : '';
			b.addEventListener('click', function () { S.menu = idx; S.section = null; renderMenu(); }); tabs.appendChild(b);
		});
		var m = menus[S.menu];
		var secs = $('[data-msecs]'); secs.innerHTML = '';
		if (S.section === null || !m.sections.some(function (s) { return s.id === S.section; })) { S.section = m.sections[0].id; }
		m.sections.forEach(function (s) {
			var b = document.createElement('button'); b.type = 'button'; b.textContent = s.name; b.className = s.id === S.section ? 'on' : '';
			b.addEventListener('click', function () { S.section = s.id; renderMenu(); }); secs.appendChild(b);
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
		list.forEach(function (it) {
			var b = document.createElement('button'); b.type = 'button';
			b.className = 'mi' + (it.available ? '' : ' out') + (it.options.length ? ' opt' : '');
			b.innerHTML = '<b>' + esc(it.name) + '</b><span>' + (it.available ? money(it.price) : (it.pid ? 'Out of stock' : 'Sold out')) + '</span>' + (it.left ? '<small style="font-size:11px;color:#3c6146">' + esc(it.left) + ' left</small>' : '');
			b.disabled = !it.available;
			b.addEventListener('click', function () { addItem(it); });
			box.appendChild(b);
		});
	}
	// Search box: type to filter; a barcode scanner types the code and presses Enter, which adds the product straight away.
	(function () {
		var s = $('[data-tsearch]'); if (!s) { return; }
		s.addEventListener('input', function () { S.q = s.value; renderMenu(); });
		s.addEventListener('keydown', function (e) {
			if (e.key !== 'Enter') { return; }
			e.preventDefault();
			var code = s.value.trim(); if (!code || !S.state) { return; }
			var hit = (S.state.products || []).filter(function (p) { return p.code && String(p.code).toLowerCase() === code.toLowerCase(); })[0];
			if (hit) {
				if (!S.check) { toast('Open a bill first.'); return; }
				if (hit.out) { toast(hit.name + ' is out of stock.', true); }
				else { addItem({ pid: hit.id, name: hit.name }); }
				s.value = ''; S.q = ''; renderMenu();
			}
		});
	})();
	function addItem(it) {
		if (!S.check) { return; }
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
		// Options: one fieldset per group, radios for "choose 1", tick boxes otherwise.
		var html = '<h2>' + esc(it.name) + ' · ' + money(it.price) + '</h2>';
		it.options.forEach(function (g, gi) {
			html += '<fieldset><legend><b>' + esc(g.name) + '</b> <small>' + (g.min && g.min === g.max ? 'choose ' + g.min : g.max ? 'up to ' + g.max : 'optional') + '</small></legend>';
			g.choices.forEach(function (c, ci) { html += '<label><input type="' + (g.max === 1 ? 'radio' : 'checkbox') + '" name="g' + gi + '" value="' + ci + '"> ' + esc(c.name) + (c.price_pence ? ' +' + money(c.price_pence) : '') + '</label>'; });
			html += '</fieldset>';
		});
		html += '<label class="f">Note for the kitchen<input name="notes" autocomplete="off"></label><p class="err" data-operr></p><div class="row"><button class="tbtn ghost" value="cancel" formnovalidate>Cancel</button><button class="tbtn primary" type="button" data-oadd>Add</button></div>';
		dlgForm.innerHTML = html;
		dlg.onclose = null;
		$('[data-oadd]', dlgForm).addEventListener('click', function () {
			var opts = [], bad = null;
			it.options.forEach(function (g, gi) {
				var picked = $$('input[name="g' + gi + '"]:checked', dlgForm);
				if (picked.length < g.min || (g.max && picked.length > g.max)) { bad = bad || 'Choose ' + g.name.toLowerCase() + '.'; }
				picked.forEach(function (p) { opts.push([gi, +p.value]); });
			});
			if (bad) { $('[data-operr]', dlgForm).textContent = bad; return; }
			var notes = $('input[name=notes]', dlgForm).value;
			dlg.close();
			send(opts, notes).catch(fail);
		});
		dlg.showModal();
	}

	// Start
	refresh();
	setInterval(function () { if (S.state && !S.check && !$('[data-view=tables]').hidden && !dlg.open) { refresh(); } }, 15000);
})();
