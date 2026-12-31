/* BookSuite ordering: basket, options, checkout. Prices shown here are a guide; the server works out the real total. */
(function () {
	var root = document.querySelector('[data-order]');
	if (!root) { return; }
	var key = root.getAttribute('data-key'), cart = [];
	try { cart = JSON.parse(sessionStorage.getItem(key) || '[]') || []; } catch (e) { cart = []; }
	function save() { try { sessionStorage.setItem(key, JSON.stringify(cart)); } catch (e) {} keep(); }
	/**
	 * Checkout kept for the tab, so a refresh or going back and forth loses nothing: how it's coming, the addresses,
	 * where each item goes, shipping picked, and what was typed (name, contact, address, billing).
	 */
	var KEEP = /^(type|multi_pick|post_|bill_|name$|phone$|email$|notes$|address$|postcode$)/;
	function keep() {
		try {
			var form = {};
			root.querySelectorAll('[data-checkout] input[name], [data-checkout] select[name]').forEach(function (el) {
				if (!KEEP.test(el.name)) { return; }
				if (el.type === 'radio') { if (el.checked) { form[el.name] = el.value; } }
				else if (el.type === 'checkbox') { form[el.name] = el.checked; }
				else { form[el.name] = el.value; }
			});
			sessionStorage.setItem(key + '-checkout', JSON.stringify({ form: form, drops: typeof drops !== 'undefined' ? drops : [], multi: !!(typeof multi !== 'undefined' && multi), ship: typeof shipChoice !== 'undefined' ? shipChoice : {} }));
		} catch (e) {}
	}
	function restore() {
		var st = null; try { st = JSON.parse(sessionStorage.getItem(key + '-checkout') || 'null'); } catch (e) { st = null; }
		if (!st) { return; }
		Object.keys(st.form || {}).forEach(function (n) {
			var v = st.form[n];
			root.querySelectorAll('[data-checkout] [name="' + n + '"]').forEach(function (el) {
				if (el.type === 'radio') { el.checked = el.value === v; }
				else if (el.type === 'checkbox') { el.checked = !!v; }
				else if (v !== '' && v != null) { el.value = v; }
			});
		});
		drops = Array.isArray(st.drops) ? st.drops : [];
		multi = !!st.multi;
		shipChoice = st.ship || {};
	}
	var CUR = (function () { try { return JSON.parse(document.querySelector('meta[name="bs-money"]').content); } catch (e) { return { s: '£', b: true, d: '.', t: ',', sp: false }; } })();
	function fmtMoney(p, keep2) { var neg = p < 0; p = Math.abs(p || 0); var whole = Math.floor(p / 100), cents = p % 100; var n = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, CUR.t) + (keep2 || cents ? CUR.d + (cents < 10 ? '0' : '') + cents : ''); return (neg ? '−' : '') + (CUR.b ? CUR.s + (CUR.sp || /^[A-Za-z]{2,}$/.test(CUR.s) ? ' ' : '') + n : n + ' ' + CUR.s); }
	function money(p) { return fmtMoney(p, false); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	var $ = function (s, el) { return (el || root).querySelector(s); }, $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };

	// From the venue's website (a BookSuite template): ?cart=[[dish id, how many], …] joins the basket here, with names and
	// prices from this page; ?pick=ID opens that dish's choices. The address is tidied once read.
	(function () {
		var q = new URLSearchParams(location.search), raw = q.get('cart'), pick = +q.get('pick') || 0;
		if (!raw && !pick) { return; }
		if (raw) {
			var list = [];
			try { list = JSON.parse(atob(raw.replace(/-/g, '+').replace(/_/g, '/'))); } catch (e) { list = []; }
			if (Array.isArray(list)) {
				list.slice(0, 60).forEach(function (x) {
					var it = Array.isArray(x) ? itemFor(+x[0]) : null, n = Math.max(1, Math.min(50, +x[1] || 1));
					if (!it || (it.options || []).length) { return; }
					var same = cart.find(function (l) { return l.id === it.id && !(l.opts || []).length && !l.notes; });
					if (same) { same.qty += n; } else { cart.push({ id: it.id, name: it.name, unit: it.price, qty: n, opts: [], labels: [], notes: '', hamper: false, gift: !!it.gift, inside: it.inside || [] }); }
				});
				try { sessionStorage.setItem(key, JSON.stringify(cart)); } catch (e) {}
			}
		}
		q.delete('cart'); q.delete('pick');
		try { history.replaceState(null, '', location.pathname + (q.toString() ? '?' + q.toString() : '')); } catch (e) {}
		if (pick) {
			setTimeout(function () {
				var b = $$('[data-add]').filter(function (x) { return JSON.parse(x.getAttribute('data-add')).id === pick; })[0];
				if (b) { var row = b.closest('.pm-item'); if (row) { row.scrollIntoView({ block: 'center' }); } b.click(); }
			}, 250);
		}
	})();

	// Menu tabs
	$$('[data-tab]').forEach(function (t) {
		t.addEventListener('click', function () {
			$$('[data-tab]').forEach(function (x) { x.classList.toggle('on', x === t); });
			$$('[data-menu-id]').forEach(function (m) { m.hidden = m.getAttribute('data-menu-id') !== t.getAttribute('data-tab'); });
			if (window.BSCats) { BSCats.reset(); }
		});
	});

	function lineTotal(l) { return l.unit * l.qty; }
	/**
	 * A shop that sells hampers basket-first: until a basket is chosen (or one is in the basket already),
	 * only the baskets can be added; everything else waits, greyed, with a note saying why.
	 */
	/* ---- Make your own: the shop's own words (a hamper shop: basket or tray, items, ribbon and gift card). */
	var MY = (function () { var d = { base: 'hamper', bases: 'basket or tray', names: ['tray', 'basket', 'box', 'hamper'], items: 'items', addons: 'ribbon and gift card', gifts: true }; try { var c = document.querySelector('[data-order]'), m = JSON.parse((c && c.getAttribute('data-myo')) || '{}'); for (var k in m) { if (m[k] !== null && m[k] !== '') { d[k] = m[k]; } } } catch (e) {} return d; })();
	/** What this one is: "tray" for "Small kraft tray", else the shop's word ("hamper", "case"). */
	function baseWord(name) { var n = String(name || '').toLowerCase(); for (var i = 0; i < MY.names.length; i++) { if (MY.names[i] && n.indexOf(MY.names[i]) >= 0) { return MY.names[i]; } } return MY.base; }
	function cap1(t) { return String(t).charAt(0).toUpperCase() + String(t).slice(1); }
	function aWord(w) { return (/^[aeiou]/i.test(w) ? 'an ' : 'a ') + w; }
	/* ---- Step by step (a hamper shop setting): 1 basket or tray, 2 fill it, 3 ribbon and gift card, 4 your basket. */
	var shipAsk = null, shipOk = {}; // a changed dispatch date: the other hampers to check
	function shipAskNow() { if (shipAsk && shipAsk.n !== cart.length) { shipAsk = null; shipOk = {}; } return shipAsk; }
	function stepsOn() { var c = document.querySelector('[data-order]'); return !!c && c.getAttribute('data-basket-first') === 'steps'; }
	var gStep = 1;
	/** Step 2: the things for the hamper, drawn by the page under their own collections (Cheese, White wine…). */
	function gsGroup(on) {
		var card = document.querySelector('[data-order]');
		if (card) { card.classList.toggle('gs-grouped', !!on && !!$('[data-gs-fill]')); }
	}
	function gsBar(n) {
		var card = document.querySelector('[data-order]'); if (!card) { return; }
		var bar = $('[data-gsteps]');
		if (!bar) {
			var first = $$('.pm-sec')[0]; if (!first) { return; }
			bar = document.createElement('ol'); bar.className = 'gsteps'; bar.setAttribute('data-gsteps', '');
			first.parentNode.insertBefore(bar, first);
		}
		gStep = n;
		gsGroup(n === 2);
		// The heading says only this step: "Step 1: choose your basket", then "Step 2: fill it…" (taken from the
		// shop's own wording when it's written as Step 1: … Step 2: …).
		var lead = document.querySelector('[data-gs-lead]');
		if (lead) {
			if (!lead.hasAttribute('data-full')) { lead.setAttribute('data-full', lead.textContent.trim()); }
			var full = lead.getAttribute('data-full'), own = {}, parts = full.split(/(?=Step\s*\d+\s*[:.])/i);
			parts.forEach(function (x) { var m = x.match(/^Step\s*(\d+)\s*[:.]\s*([\s\S]*)$/i); if (m) { own[+m[1]] = m[2].trim(); } });
			var dflt = { 1: 'choose your ' + MY.bases + '.', 2: 'fill it with your ' + MY.items + '.', 3: 'add ' + MY.addons + ', if you like.', 4: 'check your basket and check out.' };
			var txt = own[n] || (n === 3 && own[2] && /then\s+(add[\s\S]*)$/i.test(own[2]) ? own[2].match(/then\s+(add[\s\S]*)$/i)[1] : dflt[n]);
			if (n === 2 && own[2]) { txt = own[2].replace(/,?\s*then\s+add[\s\S]*$/i, '.').replace(/\.\.$/, '.'); }
			txt = 'Step ' + n + ': ' + txt.charAt(0).toLowerCase() + txt.slice(1);
			// The shop's own heading for this step, when it has one, is used just as it's written.
			var mine = {}; try { mine = JSON.parse(card.getAttribute('data-step-texts') || '{}') || {}; } catch (e) { mine = {}; }
			lead.textContent = mine[n] || txt;
			// The page's title says what this is: "Make your own hamper." (the shop's word), before the step.
			var t = lead.previousSibling;
			if (t && t.nodeType === 3) { if (!lead.hasAttribute('data-title')) { lead.setAttribute('data-title', t.nodeValue); } t.nodeValue = 'Make your own ' + MY.base + '. '; }
		}
		bar.innerHTML = ['Choose ' + aWord(MY.bases), 'Fill it', cap1(MY.addons), 'Your basket'].map(function (t, i) { return '<li class="' + (i + 1 === n ? 'now' : (i + 1 < n ? 'done' : '')) + '"><b>' + (i + 1) + '</b> ' + t + '</li>'; }).join('');
		['gs-1', 'gs-2', 'gs-3'].forEach(function (c, i) { card.classList.toggle(c, i + 1 === n); });
		// Each step is its own page: back to the top, where the heading says what to do now.
		if (n !== gsBar.last && gsBar.last) { window.scrollTo({ top: 0, behavior: 'smooth' }); }
		gsBar.last = n;
	}
	function bfLock() {
		var card = document.querySelector('[data-order]');
		if (!card || !card.hasAttribute('data-basket-first') || (typeof H !== 'undefined' && H)) { return; }
		var adds = $$('[data-add]'), hamperIds = adds.map(function (b) { return JSON.parse(b.getAttribute('data-add')); }).filter(function (it) { return fillGroup(it) >= 0; }).map(function (it) { return it.id; });
		if (!hamperIds.length) { return; }
		// Ready-made hampers and other gifts can always be bought as they are, basket or not.
		var okIds = hamperIds.concat(adds.map(function (b) { return JSON.parse(b.getAttribute('data-add')); }).filter(function (it) { return it.gift && fillGroup(it) < 0; }).map(function (it) { return it.id; }));
		var steps = card.getAttribute('data-basket-first') === 'steps';
		var locked = steps || !cart.some(function (l) { return hamperIds.indexOf(l.id) >= 0; }), hide = steps || card.getAttribute('data-basket-first') === 'hide';
		if (steps) { gsBar(1); }
		// "Show only the baskets": the rest stays out of sight (sections with no basket, and the category tabs) until one is chosen.
		card.classList.toggle('bf-hide', locked && hide);
		// Each basket once: a basket that's also in a later collection (e.g. Christmas gifts) isn't shown twice.
		var seen = {};
		adds.forEach(function (b) { var id = JSON.parse(b.getAttribute('data-add')).id, row = b.closest('.pm-item'); if (okIds.indexOf(id) < 0 || !row) { return; } row.classList.toggle('bf-dup', !!seen[id]); seen[id] = 1; });
		$$('.pm-sec').forEach(function (sec) { sec.classList.toggle('bf-empty', !$$('[data-add]', sec).some(function (b) { var row = b.closest('.pm-item'); return okIds.indexOf(JSON.parse(b.getAttribute('data-add')).id) >= 0 && !(row && row.classList.contains('bf-dup')); })); });
		adds.forEach(function (b) {
			var it = JSON.parse(b.getAttribute('data-add')), isH = okIds.indexOf(it.id) >= 0, row = b.closest('.pm-item');
			if (row) { row.classList.toggle('h-no', locked && !isH); row.classList.toggle('h-ok', locked && isH); }
			b.disabled = locked && !isH;
			b.title = locked && !isH ? 'Choose your basket first' : '';
		});
		var note = $('[data-bf-note]');
		if (steps && note) { note.remove(); note = null; }
		if (locked && !note && !steps) {
			var first = $$('.pm-sec')[0];
			if (first) {
				note = document.createElement('div'); note.className = 'notice bf-note'; note.setAttribute('data-bf-note', '');
				note.innerHTML = steps ? '<b>Choose your ' + esc(MY.bases) + '.</b> Next you fill it, then add ' + esc(MY.addons) + '.' : hide ? '<b>Step 1: choose your basket.</b> Then everything you can fill it with appears.' : '<b>Step 1: choose your basket.</b> Then fill it with your favourites from the shelves below. <button type="button" class="btn btn-ghost btn-sm">Show the baskets</button>';
				if (note.querySelector('button')) note.querySelector('button').addEventListener('click', function () { var hb = adds.filter(function (b) { return hamperIds.indexOf(JSON.parse(b.getAttribute('data-add')).id) >= 0; })[0]; if (hb) { hb.closest('.pm-item').scrollIntoView({ behavior: 'smooth', block: 'center' }); hb.focus({ preventScroll: true }); } });
				first.parentNode.insertBefore(note, first);
			}
		} else if (!locked && note) { note.remove(); }
	}
	function itemFor(id) { var b = $$('[data-add]').filter(function (x) { return JSON.parse(x.getAttribute('data-add')).id === id; })[0]; return b ? JSON.parse(b.getAttribute('data-add')) : null; }
	/** Made up here (a basket or case filled by the customer): listed with what's in it, one per line. */
	function isBundleLine(l) { if (l.hamper) { return true; } var it = itemFor(l.id); return !!(it && l.opts && l.opts.length && fillGroup(it) >= 0); }
	function isHamperLine(l) { if (typeof l.gift === 'boolean') { return l.gift; } var it = itemFor(l.id); if (it && typeof it.gift === 'boolean') { return it.gift; } return !!l.hamper || $$('[data-add]').some(function (b) { var it = JSON.parse(b.getAttribute('data-add')); return it.id === l.id && fillGroup(it) >= 0; }); }
	/** Only the ways that suit everything in the basket (e.g. chilled food isn't sent by post). */
	var WAYN = { collection: 'collected', delivery: 'delivered', post: 'sent by post' };
	function waysUI() {
		var radios = $$('[data-mode]'), note = $('[data-ways-note]');
		if (!radios.length) { return; }
		var bar = {}, names = {};
		cart.forEach(function (l) { var it = itemFor(l.id); if (it && Array.isArray(it.ways)) { radios.forEach(function (r) { if (it.ways.indexOf(r.value) < 0) { (bar[r.value] = bar[r.value] || []).push(l.name); } }); } });
		var ok = radios.filter(function (r) { return !bar[r.value]; });
		radios.forEach(function (r) { r.disabled = !!bar[r.value] && ok.length > 0; r.closest('label').classList.toggle('off', !!bar[r.value]); r.closest('label').title = bar[r.value] ? 'Not for: ' + bar[r.value].join(', ') : ''; });
		var cur = radios.filter(function (r) { return r.checked; })[0];
		if (cur && bar[cur.value] && ok.length) { ok[0].checked = true; ok[0].dispatchEvent(new Event('change', { bubbles: true })); }
		if (note) {
			var msgs = Object.keys(bar).map(function (w) { var u = bar[w].filter(function (x, i, a) { return a.indexOf(x) === i; }); return u.join(', ') + (u.length === 1 ? ' can’t be ' : ' can’t be ') + WAYN[w] + '.'; });
			note.hidden = !msgs.length;
			note.textContent = msgs.length ? (ok.length ? msgs.join(' ') : msgs.join(' ') + ' Please order them separately.') : '';
		}
	}
	function render() {
		bfLock();
		var n = cart.reduce(function (a, l) { return a + l.qty; }, 0), sum = cart.reduce(function (a, l) { return a + lineTotal(l); }, 0);
		$('[data-bar]').hidden = n === 0;
		$('[data-count]').textContent = n + (n === 1 ? ' item' : ' items');
		$$('[data-sum]').forEach(function (s) { s.textContent = money(sum); });
		$$('[data-tipamt]').forEach(function (s) { s.textContent = money(Math.round(sum * parseFloat(s.getAttribute('data-tipamt')) / 100)); });
		delivery(sum);
		var box = $('[data-lines]');
		box.innerHTML = cart.length ? '' : '<div class="bk-none"><p>Nothing in your basket yet.</p>' + (stepsOn()
			? '<button type="button" class="btn btn-primary" data-restart>Start again: choose ' + esc(aWord(MY.bases)) + '</button>'
			: '<button type="button" class="btn btn-primary" data-close>Go to the shop</button>') + '</div>';
		// An empty basket: say so, and leave out the delivery, address and payment parts until something's in it.
		var bkd = box.closest('[data-basket]'), head = bkd && bkd.querySelector('[data-bk-head]');
		if (bkd) { bkd.classList.toggle('bk-empty', !cart.length); }
		if (head) { head.innerHTML = cart.length ? 'Nearly there. <span>Check your order and tell us when.</span>' : 'Your basket is empty. <span>Add something from the shop to get started.</span>'; }
		waysUI();
		syncMulti();
		// Several of the same hamper stay on one line, going to one address. Split them only when asked (link below).
		var splitOne = function (k) {
			var cl = cart[k], extra = [];
			for (var q = 1; q < cl.qty; q++) { var cp = JSON.parse(JSON.stringify(cl)); cp.qty = 1; cp.notes = ''; cp.to = -1; cp.ship_on = null; extra.push(cp); }
			cl.qty = 1; Array.prototype.splice.apply(cart, [k + 1, 0].concat(extra));
		};
		// A gift (a hamper) is always one per line, each with its own message and address: "2" becomes two lines.
		for (var gk = cart.length - 1; gk >= 0; gk--) { if (cart[gk].qty > 1 && (isHamperLine(cart[gk]) || isBundleLine(cart[gk]))) { splitOne(gk); } }
		splitAsk = null;
		cart.forEach(function (l, i) {
			var row = document.createElement('div'); row.className = 'bline' + (l.check ? ' bl-check' : '');
			// A hamper lists what's inside it, one thing per line; other things keep their choices on one line.
			var isHamper = isHamperLine(l);
			// A hamper made up here: each thing in it on its own row, with its price and a delete button.
			var insideRows = '';
			var hdef = (isHamper || isBundleLine(l)) && l.opts && l.opts.length ? itemFor(l.id) : null;
			if (hdef && hdef.options) {
				var rows = l.opts.map(function (o, k) { var c = (hdef.options[o[0]] || {}).choices; c = c && c[o[1]]; return c ? '<li class="bl-in"><span>' + esc(c.name) + '</span><span class="bl-in-p">' + (c.price_pence ? money(c.price_pence) : 'Free') + '</span><button type="button" class="bl-in-x" data-rm-in="' + i + ':' + k + '" aria-label="Take ' + esc(c.name) + ' out of the hamper" title="Take it out">×</button></li>' : ''; }).join('');
				if (rows) {
					var fillN = l.opts.filter(function (o) { return (hdef.options[o[0]] || {}).name === 'Fill your hamper'; }).length, grp = hdef.options.filter(function (g) { return g.name === 'Fill your hamper'; })[0];
					var room = grp && grp.max > fillN ? '<p class="bl-room">' + (grp.max - fillN) + (grp.max - fillN === 1 ? ' space' : ' spaces') + ' left: this ' + esc(baseWord(l.name)) + ' holds ' + grp.max + '. <button type="button" class="btn btn-ghost btn-sm" data-refill="' + i + '">+ Add another item</button></p>' : '';
					// The basket or tray itself can be swapped for another (a bigger one), keeping what's in it.
					var swaps = swapOptions(l), swapUI = swaps.length ? (swapAsk === l
						? '<div class="bl-swap"><p>Move everything into:</p>' + swaps.map(function (h) { var g = h.options[fillGroup(h)]; return '<button type="button" class="btn btn-ghost btn-sm" data-swap="' + i + ':' + h.id + '"' + (fillN > g.max ? ' disabled title="Holds ' + g.max + ': take something out first"' : '') + '>' + esc(h.name) + ' <small>holds ' + g.max + ' · ' + money(h.price) + '</small></button>'; }).join('') + '<button type="button" class="linkish" data-swap-no>Keep this one</button></div>'
						: '<button type="button" class="linkish bl-swap-go" data-swap-ask="' + i + '">Change</button>') : '';
					var insideRows = '<div class="bl-price-base">' + esc('The ' + baseWord(l.name)) + ' ' + swapUI + ' <span>' + money(hdef.price) + '</span></div><ul class="bl-contents bl-contents-p" aria-label="What’s inside">' + rows + '</ul>' + room;
				}
			}
			var list = l.labels.length ? l.labels : (l.inside || []);
			// The same thing twice in a hamper reads "Cheddar ×2".
			list = list.reduce(function (acc, x) { var f = acc.filter(function (y) { return y[0] === x; })[0]; if (f) { f[1]++; } else { acc.push([x, 1]); } return acc; }, []).map(function (y) { return y[1] > 1 ? y[0] + ' ×' + y[1] : y[0]; });
			var inside = insideRows ? insideRows : isHamper && list.length ? '<ul class="bl-contents" aria-label="What’s inside">' + list.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : (l.labels.length ? '<br><small>' + esc(l.labels.join(', ')) + '</small>' : '');
			var extras = '';
			// Sent by post: when to send it (so a gift arrives on time). Different dates make separate parcels.
			if (isHamper && mode() === 'post' && shipDays && shipDays.length) {
				extras += '<label class="bl-to"><span>Dispatch on' + (shipCut ? ' <small class="muted">(order by ' + esc(shipCut) + ' to send the same working day)</small>' : '') + '</span><select data-ship-on="' + i + '"' + (shipAskNow() && shipAsk.list.indexOf(i) >= 0 && !shipOk[i] ? ' class="ship-flag"' : '') + '><option value="">' + esc(shipDays[0][1] === shipToday() ? 'Today, ' + shipDays[0][1] : shipDays[0][1]) + ' (first available)</option>' + shipDays.slice(1).map(function (d) { return '<option value="' + d[0] + '"' + (l.ship_on === d[0] ? ' selected' : '') + '>' + esc(d[1]) + '</option>'; }).join('') + '</select></label>'
					+ (shipAsk && shipAsk.list.indexOf(i) >= 0 && !shipOk[i] ? '<p class="ship-flag-note">You changed another ' + esc(baseWord(l.name)) + '’s dispatch date. Check this one is right. <button type="button" class="linkbtn" data-ship-keep="' + i + '">It’s right</button></p>' : '')
					+ (shipAsk && shipAsk.from === i && shipAsk.list.some(function (oi) { return !shipOk[oi]; }) ? '<p class="ship-flag-note">Other ' + esc(baseWord(l.name)) + 's in your basket go on a different day. <button type="button" class="linkbtn" data-ship-all="' + i + '">Send them all on ' + esc(l.ship_on ? (shipDays.filter(function (d) { return d[0] === l.ship_on; })[0] || [0, l.ship_on])[1] : shipDays[0][1]) + '</button></p>' : '');
			}
			if (isHamper) {
				extras += '<label class="bl-gift"><span>Gift message <small class="muted bl-count" data-gift-n="' + i + '">' + (l.notes || '').length + ' / 250</small></span><textarea data-gift="' + i + '" maxlength="250" rows="4" placeholder="e.g. Happy Christmas, love from us all">' + esc(l.notes || '') + '</textarea></label>';
				if (multiOn()) {
					extras += '<div class="bl-to"><span>Send to</span><div class="bl-to-row"><select data-to="' + i + '" aria-label="Send to">' + '<option value="">Choose an address…</option>' + drops.map(function (d, k) { return '<option value="' + k + '"' + (l.to === k ? ' selected' : '') + '>' + esc(dropLabel(k)) + '</option>'; }).join('') + '</select><button type="button" class="btn btn-ghost btn-sm" data-to-new="' + i + '">+ New address</button></div>' + (hasTo(l) ? dropBlock(l.to) : '') + '</div>'
						+ (hasTo(l) ? '<div class="ship-opts bl-ship" data-ship-for="' + l.to + '" data-ship-line="' + i + '"></div>' : '');
				}
				extras += '<button type="button" class="linkish bl-dup" data-dup="' + i + '">Duplicate this ' + esc(l.hamper || (l.inside || []).length ? baseWord(l.name) : 'gift') + '</button>';
			} else if (multiOn()) {
				// A shop item isn't a gift: it goes with the order, to the first address.
				extras += '<small class="bl-note">Sent with the order' + (drops.length ? ' to ' + esc(drops[0].name || 'the first address') : ', to the first address') + '</small>';
				if (drops.length && !cart.some(function (x) { return hasTo(x) && x.to === 0; }) && cart.indexOf(l) === cart.findIndex(function (x) { return !isHamperLine(x); })) { extras += '<div class="ship-opts bl-ship" data-ship-for="0" data-ship-line="' + i + '"></div>'; }
			}
			row.innerHTML = '<div><b>' + esc(l.name) + '</b>' + inside + (!isHamper && l.notes ? '<small class="bl-note">“' + esc(l.notes) + '”</small>' : '') + extras + '</div>' +
				'<div class="qty"><button type="button" aria-label="One fewer" data-dec="' + i + '">−</button><span>' + l.qty + '</span><button type="button" aria-label="One more" data-inc="' + i + '">+</button></div><div class="bprice">' + money(lineTotal(l)) + '</div>'
				+ '<button type="button" class="bl-rm" data-rm-line="' + i + '" aria-label="Remove ' + esc(l.name) + ' from your basket" title="Remove from basket"><svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V4.5h6V7M6.5 7l1 13h9l1-13M10 11v6M14 11v6"/></svg></button>'
				+ (l.check ? '<div class="bl-confirm" role="status"><span><b>New ' + esc(baseWord(l.name)) + ' added.</b> Check its ' + (function () { var w = (mode() === 'post' && shipDays && shipDays.length ? ['dispatch date'] : []).concat(['gift message']).concat(multiOn() ? ['address'] : []); return w.length > 1 ? w.slice(0, -1).join(', ') + ' and ' + w[w.length - 1] : w[0]; })() + ', then confirm.</span><button type="button" class="btn btn-sm btn-primary" data-confirm-line="' + i + '">Confirm</button></div>' : '')
				+ (askRm === l ? (isBundleLine(l) && hdef
					? '<div class="bl-ask" role="alert"><span>Remove the <b>' + esc(l.name) + '</b>?</span><button type="button" class="btn btn-sm btn-primary" data-rm-keepfill="' + i + '">Keep what’s in it, choose another ' + esc(baseWord(l.name)) + '</button><button type="button" class="btn btn-sm btn-danger" data-rm-yes="' + i + '">Remove everything</button><button type="button" class="btn btn-ghost btn-sm" data-rm-no>Keep it</button></div>'
					: '<div class="bl-ask" role="alert"><span>Remove <b>' + esc(l.name) + '</b> from your basket?</span><button type="button" class="btn btn-sm btn-danger" data-rm-yes="' + i + '">Yes, remove</button><button type="button" class="btn btn-ghost btn-sm" data-rm-no>Keep it</button></div>') : '');
			box.appendChild(row);
		});
		save();
	}
	// Several addresses: the people the order is going to. drops[0] is the first address.
	// An address in its parts; name and address are the joined-up lines the order keeps.
	function blankDrop() { return { first: '', last: '', line1: '', line2: '', town: '', county: '', postcode: '', name: '', address: '' }; }
	function joinDrop(d) {
		d.name = ((d.first || '') + ' ' + (d.last || '')).trim();
		var a = (d.line1 || '').trim(), b = (d.line2 || '').trim();
		d.address = a && b ? (/^\d+[a-z]?$/i.test(a) ? a + ' ' + b : a + ', ' + b) : (a || b);
		return d;
	}
	function emptyDrop(d) { return !d.first && !d.last && !d.line1 && !d.line2 && !d.postcode; }
	var FIELDS = [['first', 'First name', 60, ''], ['last', 'Surname', 60, ''], ['line1', 'House number or name', 100, 'e.g. 22 or Rose Cottage'], ['line2', 'Street', 100, 'e.g. Mill Lane'], ['town', 'Town or city', 80, ''], ['county', 'County (optional)', 60, ''], ['postcode', 'Postcode', 12, '']];
	function fieldsHtml(attr) {
		var f = function (x) { return '<label class="field"><span>' + x[1] + '</span><input ' + attr(x[0]) + ' maxlength="' + x[2] + '"' + (x[3] ? ' placeholder="' + x[3] + '"' : '') + (x[0] === 'postcode' ? ' style="text-transform:uppercase"' : '') + ' autocomplete="off"></label>'; };
		return '<div class="grid-2">' + f(FIELDS[0]) + f(FIELDS[1]) + '</div>' + f(FIELDS[2]) + f(FIELDS[3]) + '<div class="grid-2">' + f(FIELDS[4]) + f(FIELDS[5]) + '</div><div class="grid-2">' + f(FIELDS[6]) + '<span></span></div>';
	}
	function fromBook(b) { return joinDrop({ first: b.first || '', last: b.last || '', line1: b.line1 || '', line2: b.line2 || '', town: b.town || '', county: b.county || '', postcode: b.postcode || '' }); }
	var drops = [], multi = false, askRm = null, splitAsk = null, swapAsk = null;
	/** What was in a removed hamper, waiting for its new basket or tray: names, extras' names, gift message. */
	var keptFill = null;
	/** The other baskets and trays on this page a made-up hamper could move into. */
	function swapOptions(l) {
		var seen = {};
		return $$('[data-add]').map(function (b) { return JSON.parse(b.getAttribute('data-add')); }).filter(function (h) {
			if (seen[h.id] || h.id === l.id || fillGroup(h) < 0) { return false; } seen[h.id] = 1; return true;
		}).sort(function (a, b) { return a.options[fillGroup(a)].max - b.options[fillGroup(b)].max || a.price - b.price; });
	}
	var shipCut = (document.querySelector('[data-order]') || { getAttribute: function () { return null; } }).getAttribute('data-ship-cutoff');
	function shipToday() { var d = new Date(); return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][d.getDay()] + ' ' + d.getDate() + ' ' + ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][d.getMonth()]; }
	var shipDays = []; try { shipDays = JSON.parse(root.getAttribute('data-ship-days') || '[]'); } catch (e) { shipDays = []; }
	function multiOn() { return multi && mode() === 'post'; }
	// A signed-in customer's address book: pick one instead of typing it.
	var book = []; try { book = JSON.parse(root.getAttribute('data-book') || '[]'); } catch (e) { book = []; }
	function bookOptions(sel) { return '<option value="">Choose a saved address…</option>' + book.map(function (b, k) { return '<option value="' + k + '">' + esc(b.label) + '</option>'; }).join(''); }
	$$('[data-book-pick]').forEach(function (lab) {
		if (!book.length) { return; }
		lab.hidden = false;
		var sel = lab.querySelector('select'); sel.innerHTML = bookOptions();
		sel.addEventListener('change', function () {
			var b = book[+sel.value]; if (!b) { return; }
			var set = function (n, v) { var el = root.querySelector('[name=' + n + ']'); if (el) { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); } };
			if (lab.getAttribute('data-book-pick') === 'post') { var x = fromBook(b); ['first', 'last', 'line1', 'line2', 'town', 'county', 'postcode'].forEach(function (k) { set('post_' + k, x[k]); }); }
			else { set('address', b.address + ', ' + b.town); set('postcode', b.postcode); }
		});
	});
	function dropLabel(k) { var d = drops[k] || {}; return [d.name || 'Address ' + (k + 1), d.address, d.town, d.county, (d.postcode || '').toUpperCase()].filter(Boolean).join(', '); }
	/** The chosen address written out in full, the way it goes on the label. */
	function dropBlock(k) { var d = drops[k]; if (!d) { return ''; } return '<address class="bl-addr">' + [d.name, d.address, d.town, d.county, (d.postcode || '').toUpperCase()].filter(Boolean).map(esc).join('<br>') + '</address>'; }
	function hasTo(l) { return typeof l.to === 'number' && l.to >= 0 && l.to < drops.length; }
	/** One address or several: shown once there are two or more things going by post; the ticked choice and the basket always agree. */
	function syncMulti() {
		var wrap = $('[data-multi-wrap]');
		if (!wrap) { return; }
		var n = cart.reduce(function (a, l) { return a + l.qty; }, 0), gifts = cart.some(function (l) { return isHamperLine(l); });
		wrap.hidden = mode() !== 'post' || n < 2 || !gifts;
		if (wrap.hidden) { multi = false; }
		$$('[data-multi]').forEach(function (r) { r.checked = (r.value === '1') === multi; });
	}
	function multiUI() {
		var wrap = $('[data-multi-wrap]'), box = $('[data-drops]'), single = $('[data-single-addr]');
		if (!wrap || !box) { return; }
		syncMulti();
		var on = multiOn();
		box.hidden = !on; if (single) { single.hidden = on; }
		var used = {}; cart.forEach(function (l) { if (hasTo(l)) { used[l.to] = (used[l.to] || 0) + l.qty; } });
		if (!on) { return; }
		// Just a list of where things are going; addresses are added with "+ New address" beside each item.
		box.innerHTML = (drops.length ? '<ul class="drop-list">' + drops.map(function (d, k) {
			return '<li><span><b>' + esc(d.name) + '</b>, ' + esc([d.address, d.town, d.county, (d.postcode || '').toUpperCase()].filter(Boolean).join(', ')) + ' <small class="muted">' + (used[k] ? used[k] + (used[k] === 1 ? ' item' : ' items') : 'nothing going here yet') + '</small></span>'
				+ '<span class="drop-acts"><button type="button" class="linkish" data-drop-edit="' + k + '">Edit</button><button type="button" class="linkish" data-drop-del="' + k + '">Remove</button></span>'
				+ '</li>';
		}).join('') + '</ul>' : '')
			+ '<p class="muted" style="font-size:13px;margin:6px 0 0">Use “+ New address” beside each item above to choose where it goes. Delivery is chosen under each item, and charged once for each address.</p>';
		shipUI();
	}
	// Shipping options for each address, priced for its parcel by the server (with the quote).
	var shipInfo = null, shipChoice = {};
	function shipBox(k, line) {
		var g = shipInfo && shipInfo[k];
		if (!g) { return '<p class="muted ship-note">Shipping options appear once the postcode is in.</p>'; }
		if (!g.options.length) { return '<p class="err ship-note">' + (g.postcode ? 'Sorry, we can’t send to ' + esc(g.postcode) + ' (' + esc(g.zone || '') + ').' : 'Shipping options appear once the postcode is in.') + '</p>'; }
		var cur = shipChoice[k] || g.chosen;
		return '<div class="ship-list" role="radiogroup" aria-label="Shipping">' + g.options.map(function (o) {
			return '<label class="ship-opt"><input type="radio" name="ship_pick_' + k + (line != null ? '_' + line : '') + '" data-ship="' + k + '" value="' + o.id + '"' + (+cur === +o.id ? ' checked' : '') + '><span><b>' + esc(o.name) + '</b>' + (o.eta ? ' <small>' + esc(o.eta) + '</small>' : '') + '</span><b>' + (o.price ? esc(o.label) : 'Free') + '</b></label>';
		}).join('') + '</div>';
	}
	function shipUI() {
		var single = $('[data-ship-single]');
		if (single) { single.innerHTML = shipInfo && !multiOn() && mode() === 'post' ? '<p class="lbl" style="margin:4px 0 6px">Shipping</p>' + shipBox(0) : ''; }
		// Under each item: the delivery choices for where it's going. Items going to the same address share one choice.
		var seenFor = {};
		$$('[data-ship-for]').forEach(function (el) {
			var k = +el.getAttribute('data-ship-for'), ln = el.getAttribute('data-ship-line');
			var others = cart.filter(function (l) { return hasTo(l) && l.to === k; }).length;
			el.innerHTML = shipInfo ? '<p class="lbl" style="margin:8px 0 6px">Delivery' + (others > 1 ? ' <small class="muted">· shared with ' + (others - 1) + (others === 2 ? ' other item' : ' other items') + ' going to this address</small>' : '') + '</p>' + shipBox(k, ln) : '';
			seenFor[k] = 1;
		});
	}
	root.addEventListener('change', function (e) { if (e.target.matches('[data-ship]')) { shipChoice[+e.target.getAttribute('data-ship')] = +e.target.value; shipUI(); quoteSoon(); } });
	root.addEventListener('input', function (e) { if (e.target.matches('[name=post_postcode], [name=post_county]')) { quoteSoon(); } });
	root.addEventListener('change', function (e) {
		if (e.target.matches('[data-multi]')) {
			multi = e.target.value === '1';
			if (multi && !drops.length) {
				// What they'd typed for one address becomes the first address, if it's complete.
				var f = function (n) { var el = root.querySelector('[name=' + n + ']'); return el ? el.value.trim() : ''; };
				var one = joinDrop({ first: f('post_first'), last: f('post_last'), line1: f('post_line1'), line2: f('post_line2'), town: f('post_town'), county: f('post_county'), postcode: f('post_postcode') });
				if (one.first && one.line1 && one.town && one.postcode) { drops.push(one); }
			}
			if (multi) { cart.forEach(function (l) { if (!hasTo(l)) { l.to = drops.length ? 0 : -1; } }); }
			render(); quoteSoon();
		}
		if (e.target.matches('[data-drop-book]')) {
			var bk2 = book[+e.target.value], dk = +e.target.getAttribute('data-drop-book');
			if (bk2) { drops[dk] = fromBook(bk2); var bx = $('[data-drops]'); if (bx) { bx.removeAttribute('data-n'); } render(); }
		}
		if (e.target.matches('[data-ship-on]')) {
			var si = +e.target.getAttribute('data-ship-on');
			cart[si].ship_on = e.target.value || null; save();
			// One hamper's date changed: the others are picked out so they can be checked, with "send them all that day".
			var others = []; cart.forEach(function (ol, oi) { if (oi !== si && isHamperLine(ol) && (ol.ship_on || '') !== (cart[si].ship_on || '')) { others.push(oi); } });
			shipAsk = others.length ? { from: si, list: others, n: cart.length } : null;
			if (shipAsk) { shipAsk.list.forEach(function (oi) { delete shipOk[oi]; }); }
			delete shipOk[si];
			render();
		}
		if (e.target.matches('[data-to]')) { cart[+e.target.getAttribute('data-to')].to = e.target.value === '' ? -1 : +e.target.value; save(); render(); quoteSoon(); }
	});
	root.addEventListener('input', function (e) {
		if (e.target.matches('[data-gift]')) {
			var gi = +e.target.getAttribute('data-gift'); cart[gi].notes = e.target.value.slice(0, 250); save();
			var cn = root.querySelector('[data-gift-n="' + gi + '"]'); if (cn) { cn.textContent = cart[gi].notes.length + ' / 250'; cn.classList.toggle('full', cart[gi].notes.length >= 240); }
		}
		if (e.target.matches('[data-drop]')) {
			drops[+e.target.getAttribute('data-drop')][e.target.getAttribute('data-f')] = e.target.value;
			joinDrop(drops[+e.target.getAttribute('data-drop')]);
			$$('[data-to]').forEach(function (s) { Array.prototype.forEach.call(s.options, function (o) { o.textContent = dropLabel(+o.value); }); });
		}
	});
	// "+ New address" beside Send to: a popup for who it's for and where, then this item goes there.
	var addrDlg = null;
	function newAddress(line, editK) {
		if (!addrDlg) {
			addrDlg = document.createElement('dialog'); addrDlg.className = 'sheet addr-sheet'; addrDlg.setAttribute('aria-labelledby', 'addr-h');
			addrDlg.innerHTML = '<form method="dialog" data-addr-form><h2 id="addr-h" style="margin:0 0 4px">New address</h2><p class="muted" style="margin:0 0 12px;font-size:14px" data-addr-for></p>'
				+ (book.length ? '<label class="field"><span>From your addresses</span><select data-addr-book>' + bookOptions() + '</select></label>' : '')
				+ fieldsHtml(function (f) { return 'data-af="' + f + '"'; })
				+ '<p class="err" data-addr-err hidden></p><div class="row" style="gap:8px;justify-content:flex-end"><button type="button" class="btn btn-ghost" data-addr-cancel>Cancel</button><button class="btn btn-primary" data-addr-save>Add address</button></div></form>';
			root.appendChild(addrDlg);
			addrDlg.querySelector('[data-addr-cancel]').addEventListener('click', function () { addrDlg.close(); });
			var pick = addrDlg.querySelector('[data-addr-book]');
			if (pick) { pick.addEventListener('change', function () { var b = book[+pick.value]; if (!b) { return; } var x = fromBook(b); FIELDS.forEach(function (f) { addrDlg.querySelector('[data-af=' + f[0] + ']').value = x[f[0]] || ''; }); }); }
			addrDlg.querySelector('[data-addr-form]').addEventListener('submit', function (ev) {
				ev.preventDefault();
				var a = blankDrop(); FIELDS.forEach(function (f) { a[f[0]] = addrDlg.querySelector('[data-af=' + f[0] + ']').value.trim(); }); joinDrop(a);
				var er = addrDlg.querySelector('[data-addr-err]');
				if (!a.first || !a.last || !a.line1 || !a.line2 || !a.town || !a.postcode) { er.textContent = 'Please fill in the first name, surname, house number or name, street, town and postcode.'; er.hidden = false; return; }
				if (+addrDlg.getAttribute('data-edit') < 0 && drops.length >= 20) { er.textContent = 'That’s the most addresses one order can go to.'; er.hidden = false; return; }
				var ln = +addrDlg.getAttribute('data-line'), ek = +addrDlg.getAttribute('data-edit');
				if (ek >= 0 && drops[ek]) { drops[ek] = a; }
				else { drops.push(a); if (cart[ln]) { cart[ln].to = drops.length - 1; } }
				var bx = $('[data-drops]'); if (bx) { bx.removeAttribute('data-n'); }
				addrDlg.close(); save(); render(); quoteSoon();
			});
		}
		addrDlg.setAttribute('data-line', String(line));
		addrDlg.setAttribute('data-edit', String(editK >= 0 ? editK : -1));
		addrDlg.querySelectorAll('input').forEach(function (inp) { inp.value = editK >= 0 && drops[editK] ? (drops[editK][inp.getAttribute('data-af')] || '') : ''; });
		addrDlg.querySelector('#addr-h').textContent = editK >= 0 ? 'Edit address' : 'New address';
		addrDlg.querySelector('[data-addr-save]').textContent = editK >= 0 ? 'Save' : 'Add address';
		var pk = addrDlg.querySelector('[data-addr-book]'); if (pk) { pk.value = ''; }
		addrDlg.querySelector('[data-addr-err]').hidden = true;
		addrDlg.querySelector('[data-addr-for]').textContent = editK < 0 && cart[line] ? 'For: ' + cart[line].name + (cart[line].notes ? ' · “' + cart[line].notes + '”' : '') : '';
		addrDlg.showModal();
		var first = addrDlg.querySelector('[data-af=first]'); if (first) { first.focus(); }
	}
	root.addEventListener('click', function (e) {
		if (e.target.closest('[data-ship-all]')) {
			var fl = cart[+e.target.closest('[data-ship-all]').getAttribute('data-ship-all')];
			if (fl && shipAsk) { shipAsk.list.forEach(function (oi) { if (cart[oi]) { cart[oi].ship_on = fl.ship_on || null; } }); }
			shipAsk = null; shipOk = {}; save(); render(); return;
		}
		if (e.target.closest('[data-ship-keep]')) { shipOk[+e.target.closest('[data-ship-keep]').getAttribute('data-ship-keep')] = 1; render(); return; }
		var tn = e.target.closest('[data-to-new]');
		if (tn) { newAddress(+tn.getAttribute('data-to-new'), -1); return; }
		var dup = e.target.closest('[data-dup]'), dadd = e.target.closest('[data-drop-add]'), ddel = e.target.closest('[data-drop-del]');
		if (dup) { var src = cart[+dup.getAttribute('data-dup')], copy = JSON.parse(JSON.stringify(src)); copy.qty = 1; copy.check = true; copy.notes = ''; cart.splice(+dup.getAttribute('data-dup') + 1, 0, copy); render(); quoteSoon(); return; }
		if (dadd) { drops.push(blankDrop()); render(); return; }
		if (ddel) { var k = +ddel.getAttribute('data-drop-del'); drops.splice(k, 1); cart.forEach(function (l) { if (l.to === k) { l.to = -1; } else if (l.to > k) { l.to--; } }); save(); render(); quoteSoon(); return; }
		var ded = e.target.closest('[data-drop-edit]');
		if (ded) { newAddress(-1, +ded.getAttribute('data-drop-edit')); return; }
	});
	root.addEventListener('click', function (e) {
		var inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]');
		if (inc) {
			var ii = +inc.getAttribute('data-inc'), il = cart[ii];
			// One more hamper: a copy on its own line, for its own gift message (and address, if they differ).
			if (isHamperLine(il) || isBundleLine(il)) { var cp = JSON.parse(JSON.stringify(il)); cp.qty = 1; cp.notes = ''; cp.check = isHamperLine(il); cp.to = multiOn() ? -1 : il.to; cp.ship_on = il.ship_on || null; cart.splice(ii + 1, 0, cp); render(); quoteSoon(); return; }
			il.qty = Math.min(30, il.qty + 1); render();
		}
		// Down to nothing, or the bin: ask first, on the line itself.
		if (dec) { var i = +dec.getAttribute('data-dec'); if (cart[i].qty > 1) { cart[i].qty--; } else { askRm = cart[i]; } render(); }
		var rm = e.target.closest('[data-rm-line]'), yes = e.target.closest('[data-rm-yes]'), no = e.target.closest('[data-rm-no]');
		if (rm) { askRm = cart[+rm.getAttribute('data-rm-line')]; render(); }
		if (yes) { var k = cart.indexOf(askRm); if (k >= 0) { cart.splice(k, 1); } askRm = null; render(); }
		// Remove the basket or tray but keep what's in it: back to choosing one, and they go straight into it.
		var kf = e.target.closest('[data-rm-keepfill]');
		if (kf) {
			var kl = cart[+kf.getAttribute('data-rm-keepfill')], kd = kl && itemFor(kl.id), kg = kd ? fillGroup(kd) : -1;
			if (kl && kg >= 0) {
				keptFill = { names: kl.opts.filter(function (o) { return o[0] === kg; }).map(function (o) { return kd.options[o[0]].choices[o[1]].name; }), extras: kl.opts.filter(function (o) { return o[0] !== kg; }).map(function (o) { return kd.options[o[0]].choices[o[1]].name; }), note: kl.notes || '' };
				cart.splice(cart.indexOf(kl), 1); askRm = null; render();
				var bkd = document.querySelector('[data-basket]'); if (bkd && bkd.open) { bkd.close(); }
				if (H) { H = null; } hRender(); if (stepsOn()) { gsBar(1); }
				var cardEl = document.querySelector('[data-order]'), kn = document.querySelector('[data-kept-note]');
				if (!kn && cardEl) { kn = document.createElement('p'); kn.className = 'notice kept-note'; kn.setAttribute('data-kept-note', ''); var at = document.querySelector('[data-gsteps]') || cardEl.querySelector('.pm-sec'); if (at) { at.parentNode.insertBefore(kn, at.nextSibling); } }
				if (kn) { kn.hidden = false; kn.innerHTML = '<b>Your ' + keptFill.names.length + ' ' + esc(keptFill.names.length === 1 ? 'item is' : MY.items + ' are') + ' saved.</b> Choose another ' + esc(MY.bases) + ' and ' + (keptFill.names.length === 1 ? 'it goes' : 'they go') + ' straight in.'; }
				window.scrollTo({ top: 0, behavior: 'smooth' });
			}
		}
		if (no) { askRm = null; render(); }
		var sa = e.target.closest('[data-swap-ask]'); if (sa) { swapAsk = cart[+sa.getAttribute('data-swap-ask')]; render(); return; }
		if (e.target.closest('[data-swap-no]')) { swapAsk = null; render(); return; }
		var sw = e.target.closest('[data-swap]');
		if (sw) {
			var sp2 = sw.getAttribute('data-swap').split(':').map(Number), ol = cart[sp2[0]], od = ol && itemFor(ol.id), nd = itemFor(sp2[1]);
			if (ol && od && nd) {
				var nfg = fillGroup(nd), nopts = [], nlabels = [], unit = nd.price, lost = [];
				ol.opts.forEach(function (o) {
					var c = od.options[o[0]].choices[o[1]], key = c.name.replace(/\s*\(.*\)\s*$/, '').toLowerCase(), gi = -1, ci = -1;
					nd.options.forEach(function (g, gx) { if (ci >= 0) { return; } var k = g.choices.findIndex(function (x) { return x.name.replace(/\s*\(.*\)\s*$/, '').toLowerCase() === key; }); if (k >= 0 && (gx === nfg) === (o[0] === fillGroup(od))) { gi = gx; ci = k; } });
					if (ci < 0) { lost.push(c.name); return; }
					nopts.push([gi, ci]); nlabels.push(nd.options[gi].choices[ci].name); unit += nd.options[gi].choices[ci].price_pence || 0;
				});
				ol.id = nd.id; ol.name = nd.name; ol.opts = nopts; ol.labels = nlabels; ol.unit = unit; swapAsk = null; save(); render(); quoteSoon();
				if (lost.length) { var nb = document.querySelector('[data-hadded]'); if (nb) { nb.hidden = false; nb.innerHTML = '<span>Moved into the ' + esc(nd.name) + '. Not available with it: ' + esc(lost.join(', ')) + '.</span>'; } }
			}
			return;
		}
		var rf = e.target.closest('[data-refill]');
		if (rf) {
			var el = cart[+rf.getAttribute('data-refill')], it = el && itemFor(el.id), fg = it ? fillGroup(it) : -1;
			if (el && fg >= 0) {
				H = { item: it, gi: fg, grp: it.options[fg], picked: el.opts.filter(function (o) { return o[0] === fg; }).map(function (o) { return o[1]; }), extras: el.opts.filter(function (o) { return o[0] !== fg; }), note: el.notes || '', open: false, edit: el };
				var bkd = document.querySelector('[data-basket]'); if (bkd && bkd.open) { bkd.close(); }
				if (window.BSCats) { BSCats.reset(); }
				if (stepsOn()) { gsBar(2); }
				hRender(); window.scrollTo({ top: 0, behavior: 'smooth' });
			}
			return;
		}
		var rin = e.target.closest('[data-rm-in]');
		if (rin) {
			var pp = rin.getAttribute('data-rm-in').split(':').map(Number), hl = cart[pp[0]], hd = hl && itemFor(hl.id);
			if (hl && hd) {
				var o = hl.opts[pp[1]], ch = hd.options[o[0]].choices[o[1]];
				var fills = hl.opts.filter(function (x) { return hd.options[x[0]].name === 'Fill your hamper'; }).length;
				// The last thing in it: ask about the whole hamper instead.
				if (hd.options[o[0]].name === 'Fill your hamper' && fills <= Math.max(1, +hd.options[o[0]].min || 0)) { askRm = hl; render(); return; }
				hl.opts.splice(pp[1], 1); hl.labels.splice(pp[1], 1); hl.unit -= ch.price_pence || 0; save(); render(); quoteSoon();
			}
		}
		var cf = e.target.closest('[data-confirm-line]'); if (cf) { var cl = cart[+cf.getAttribute('data-confirm-line')]; if (cl) { delete cl.check; save(); render(); } }
		var sp = e.target.closest('[data-split]'); if (sp) { splitAsk = +sp.getAttribute('data-split'); render(); }
	});

	// Add, with options when the dish has them
	var optDlg = $('[data-opt-dialog]'), current = null;
	function add(item, opts, labels, notes, extra, isHamper) {
		var same = cart.find(function (l) { return l.id === item.id && JSON.stringify(l.opts) === JSON.stringify(opts) && l.notes === notes; });
		var gift = typeof item.gift === 'boolean' ? item.gift : !!isHamper;
		if (gift) { same = null; } // each gift is its own: its own message, maybe its own address and dispatch date
		if (same) { same.qty++; } else { cart.push({ id: item.id, name: item.name, unit: item.price + extra, qty: 1, opts: opts, labels: labels, notes: notes, hamper: !!isHamper, gift: gift, inside: item.inside || [] }); }
		render();
	}
	// ---- Filling a hamper on the page: pick a hamper, then press "Add to hamper" on things in the shop. A bar counts down the spaces left.
	var H = null, hbar = null;
	function fillGroup(item) { var gi = -1; (item.options || []).forEach(function (g, i) { if (gi < 0 && g.max >= 3 && g.choices.length > 6) { gi = i; } }); return gi; }
	function hChoice(name) { if (!H) { return -1; } var n = name.replace(/\s*\(.*\)\s*$/, '').toLowerCase(); return H.grp.choices.findIndex(function (c) { return c.name.replace(/\s*\(.*\)\s*$/, '').toLowerCase() === n; }); }
	/** A collection limit this choice would go over (e.g. at most 2 from White wine), or null. */
	function hCount(ci) { return H ? H.picked.filter(function (p) { return p === ci; }).length : 0; }
	/** What's in it, the same thing grouped: "Cheddar ×2". */
	function hGrouped() { var seen = [], out = []; H.picked.forEach(function (ci) { if (seen.indexOf(ci) < 0) { seen.push(ci); out.push([ci, hCount(ci)]); } }); return out; }
	function hCap(ci) {
		if (!H) { return null; }
		return (H.grp.limits || []).filter(function (lim) { return lim.choices.indexOf(ci) >= 0 && H.picked.filter(function (p) { return lim.choices.indexOf(p) >= 0; }).length >= lim.max; })[0] || null;
	}
	/** "−" beside Add, with how many are in, while the hamper has one or more of it. */
	function hMinus(b, ci, cnt) {
		var box = b.parentNode, m = box.querySelector('[data-hminus]');
		if (!cnt) { if (m) { m.parentNode.remove(); } return; }
		if (!m) { var w = document.createElement('span'); w.className = 'hm'; w.innerHTML = '<button type="button" class="btn btn-ghost btn-sm" data-hminus aria-label="One fewer">−</button><b data-hn></b>'; box.insertBefore(w, b); m = w.querySelector('[data-hminus]'); }
		m.setAttribute('data-hminus', ci); m.parentNode.querySelector('[data-hn]').textContent = cnt + ' in';
	}
	function hTotal() { var t = H.item.price; H.picked.forEach(function (ci) { t += H.grp.choices[ci].price_pence; }); H.extras.forEach(function (x) { t += H.item.options[x[0]].choices[x[1]].price_pence; }); return t; }
	/** Line the bar up with the shop list's column, at the bottom of the screen. */
	function hPlace() {
		if (!hbar) { return; }
		var vis = $$('[data-menu-id]').filter(function (m) { return !m.hidden; })[0] || $('[data-menu-id]'), box = vis ? (vis.closest('.bookcard') || vis.parentNode) : null;
		if (!box || window.innerWidth < 640) { hbar.style.left = '10px'; hbar.style.width = 'calc(100vw - 20px)'; return; }
		var rc = box.getBoundingClientRect();
		hbar.style.left = Math.round(rc.left) + 'px'; hbar.style.width = Math.round(rc.width) + 'px';
	}
	window.addEventListener('resize', hPlace);
	function gsRender() {
		var left = H.grp.max - H.picked.length, min = Math.max(1, +H.grp.min || 0);
		var bfn = $('[data-bf-note]'); if (bfn) { bfn.remove(); }
		var card = document.querySelector('[data-order]'); card.classList.remove('bf-hide');
		$$('[data-add]').forEach(function (b) {
			var it = JSON.parse(b.getAttribute('data-add')), ci = hChoice(it.name), row = b.closest('.pm-item'), isIn = ci >= 0 && H.picked.indexOf(ci) >= 0;
			row.classList.toggle('h-ok', ci >= 0); row.classList.toggle('h-in', isIn); row.classList.toggle('h-no', ci < 0);
			var cap = ci >= 0 ? hCap(ci) : null;
			var cnt = ci >= 0 ? hCount(ci) : 0;
			b.textContent = ci < 0 ? 'Add' : (cap ? 'Max ' + cap.max : (left <= 0 ? (cnt ? cnt + ' in ✓' : 'Full') : (cnt ? 'Add another' : 'Add'))); b.disabled = ci < 0 || left <= 0 || !!cap;
			hMinus(b, ci, cnt);
			b.title = cap ? 'This ' + baseWord(H.item.name) + ' takes at most ' + cap.max + ' from ' + cap.name : '';
		});
		$$('.pm-sec').forEach(function (sec) { sec.classList.toggle('bf-empty', !$$('.pm-item.h-ok', sec).length); });
		if (!hbar) { hbar = document.createElement('div'); hbar.className = 'hbar'; document.body.appendChild(hbar); }
		hPlace();
		var panel = $('[data-gs3]');
		if (gStep === 3) {
			hbar.hidden = true;
			if (!panel) { panel = document.createElement('div'); panel.className = 'gs3'; panel.setAttribute('data-gs3', ''); var bar = $('[data-gsteps]'); bar.parentNode.insertBefore(panel, bar.nextSibling); }
			var groups = H.item.options.map(function (g, gi) { return [g, gi]; }).filter(function (x) { return x[1] !== H.gi; });
			panel.innerHTML = '<h3>' + esc(H.item.name) + ' · ' + money(hTotal()) + '</h3>'
				+ '<p class="muted gs3-in">In it: ' + hGrouped().map(function (x) { return esc(H.grp.choices[x[0]].name) + (x[1] > 1 ? ' ×' + x[1] : ''); }).join(', ') + '</p>'
				+ groups.map(function (x) {
					var g = x[0], gi = x[1];
					return '<fieldset class="gs3-g"><legend>' + esc(g.name) + ' <small>' + (g.max === 1 ? 'choose one' : 'optional') + '</small></legend><div class="hbar-chips">'
						+ g.choices.map(function (c, ci) { var on = H.extras.some(function (e) { return e[0] === gi && e[1] === ci; }); return '<button type="button" class="' + (on ? 'on' : '') + '" data-gx="' + gi + ':' + ci + '">' + esc(c.name) + (c.price_pence ? ' <small>+' + money(c.price_pence) + '</small>' : '') + '</button>'; }).join('')
						+ '</div></fieldset>';
				}).join('')
				+ (MY.gifts === false ? '' : '<label class="field"><span>Message for the gift card <small>(optional)</small> <small class="muted bl-count" data-hnote-n>' + H.note.length + ' / 250</small></span><textarea data-hnote maxlength="250" rows="4" placeholder="e.g. Happy birthday, Jo! Love from us all">' + esc(H.note) + '</textarea></label>')
				+ '<div class="gs3-go"><button type="button" class="btn btn-ghost" data-g="back2">← Back to filling it</button><button type="button" class="btn btn-primary" data-g="done">Add to basket · ' + money(hTotal()) + '</button></div>';
			return;
		}
		if (panel) { panel.remove(); }
		hbar.hidden = false;
		hbar.innerHTML = '<div class="hbar-top"><span class="hbar-n' + (left <= 0 ? ' full' : '') + '">' + (left > 0 ? left : '✓') + '</span>'
			+ '<span class="hbar-t"><b>' + esc(H.item.name) + ' · ' + money(hTotal()) + '</b><small>' + (left > 0 ? left + (left === 1 ? ' space' : ' spaces') + ' left. Press “Add” on the things you want in it.' : 'Full! Take something out to swap it, or go on to the ribbon and card.') + '</small></span>'
			+ '<button type="button" class="btn btn-ghost btn-sm" data-g="back1">← Change ' + esc(baseWord(H.item.name)) + '</button><button type="button" class="btn btn-primary btn-sm" data-g="next"' + (H.picked.length >= min ? '' : ' disabled') + '>' + (H.warned && left > 0 ? 'Carry on with ' + H.picked.length + ' →' : 'Next: ' + esc(MY.addons) + ' →') + '</button></div>'
			+ (H.warned && left > 0 ? '<div class="hbar-warn" role="alert"><b>Why not add another item?</b> This ' + esc(baseWord(H.item.name)) + ' can hold ' + H.grp.max + ' items in total, and there ' + (left === 1 ? 'is 1 space' : 'are ' + left + ' spaces') + ' left. <button type="button" class="linkish" data-g="fillmore">Add more</button></div>' : '')
			+ '<div class="hbar-bar"><i style="width:' + Math.round(H.picked.length * 100 / H.grp.max) + '%"></i></div>'
			+ ((H.grp.limits || []).length ? '<p class="hbar-lim">' + H.grp.limits.map(function (lim) { var n = H.picked.filter(function (p) { return lim.choices.indexOf(p) >= 0; }).length; return esc(lim.name) + ': ' + n + ' of ' + lim.max; }).join(' · ') + '</p>' : '')
			+ (H.picked.length ? '<div class="hbar-in">' + hGrouped().map(function (x) { var ci = x[0]; return '<button type="button" data-hout="' + ci + '" title="Take one out">' + esc(H.grp.choices[ci].name) + (x[1] > 1 ? ' (' + x[1] + ')' : '') + ' ×</button>'; }).join('') + '</div>' : '');
	}
	// "−" beside a thing in the hamper: one fewer of it.
	document.addEventListener('click', function (e) {
		var m = e.target.closest('[data-hminus]'); if (!m || !H) { return; }
		e.preventDefault(); e.stopPropagation();
		var k = H.picked.lastIndexOf(+m.getAttribute('data-hminus')); if (k >= 0) { H.picked.splice(k, 1); }
		hRender();
	}, true);
	document.addEventListener('click', function (e) {
		if (!H || !stepsOn()) { return; }
		var t = e.target.closest('[data-g],[data-gx]'); if (!t) { return; }
		if (t.hasAttribute('data-gx')) {
			var p = t.getAttribute('data-gx').split(':').map(Number), g = H.item.options[p[0]], j = H.extras.findIndex(function (x) { return x[0] === p[0] && x[1] === p[1]; });
			if (j >= 0) { H.extras.splice(j, 1); } else { if (g.max === 1) { H.extras = H.extras.filter(function (x) { return x[0] !== p[0]; }); } H.extras.push(p); }
			return gsRender();
		}
		var a = t.getAttribute('data-g');
		if (a === 'back1') { H = null; if (hbar) { hbar.remove(); hbar = null; } hRender(); return; }
		if (a === 'next') {
			// Room left: suggest one more first, then let them carry on with fewer.
			var spare = H.grp.max - H.picked.length;
			if (spare > 0 && !H.warned) { H.warned = true; return gsRender(); }
			H.warned = false; gsBar(3); return gsRender();
		}
		if (a === 'fillmore') { H.warned = false; return gsRender(); }
		if (a === 'back2') { gsBar(2); return gsRender(); }
		if (a === 'done') {
			var opts = H.picked.slice().sort(function (x, y) { return x - y; }).map(function (ci) { return [H.gi, ci]; }).concat(H.extras), labels = opts.map(function (o) { return H.item.options[o[0]].choices[o[1]].name; });
			if (H.edit && cart.indexOf(H.edit) >= 0) {
				// Changing a hamper that's already in the basket: the same line, now with what's in it.
				H.edit.opts = opts; H.edit.labels = labels; H.edit.unit = hTotal(); H.edit.notes = H.note.trim(); save();
			} else {
				add(H.item, opts, labels, H.note.trim(), hTotal() - H.item.price, true);
			}
			var nm = H.item.name; H = null; var pn = $('[data-gs3]'); if (pn) { pn.remove(); } hRender(); render();
			var bk = $('[data-basket]'), lines = $('[data-lines]', bk), done = $('[data-hadded]', bk);
			if (!done && lines) {
				done = document.createElement('div'); done.className = 'notice hadded'; done.setAttribute('data-hadded', '');
				lines.parentNode.insertBefore(done, lines);
				done.addEventListener('click', function (ev) { if (!ev.target.closest('[data-hagain]')) { return; } bk.close(); done.hidden = true; gsBar(1); });
			}
			if (done) { done.hidden = false; done.innerHTML = '<span><b>✓ ' + esc(nm) + ' added.</b> Check out below, or make up another one.</span><button type="button" class="btn btn-ghost btn-sm" data-hagain>+ Make up another ' + esc(MY.base) + '</button>'; }
			if (bk && bk.showModal) { step(1); bk.showModal(); bk.scrollTop = 0; }
		}
	});
	function hRender() {
		if (!H) { if (hbar) { hbar.remove(); hbar = null; } document.body.classList.remove('hamper-on'); $$('[data-add]').forEach(function (b) { b.textContent = 'Add'; b.disabled = false; b.closest('.pm-item').classList.remove('h-ok', 'h-in', 'h-no'); }); bfLock(); return; }
		document.body.classList.add('hamper-on');
		if (stepsOn()) { return gsRender(); }
		var bfn = $('[data-bf-note]'); if (bfn) { bfn.remove(); }
		root.classList.remove('bf-hide');
		var left = H.grp.max - H.picked.length;
		$$('[data-add]').forEach(function (b) {
			var it = JSON.parse(b.getAttribute('data-add')), ci = hChoice(it.name), row = b.closest('.pm-item'), isIn = ci >= 0 && H.picked.indexOf(ci) >= 0;
			row.classList.toggle('h-ok', ci >= 0); row.classList.toggle('h-in', isIn); row.classList.toggle('h-no', ci < 0);
			var cap = ci >= 0 ? hCap(ci) : null;
			var cnt = ci >= 0 ? hCount(ci) : 0;
			b.textContent = ci < 0 ? 'Add' : (cap ? 'Max ' + cap.max : (left <= 0 ? (cnt ? cnt + ' in ✓' : 'Full') : (cnt ? 'Add another' : 'Add'))); b.disabled = ci < 0 || left <= 0 || !!cap;
			hMinus(b, ci, cnt);
			b.title = cap ? 'This ' + baseWord(H.item.name) + ' takes at most ' + cap.max + ' from ' + cap.name : '';
		});
		if (!hbar) {
			// The bar sits in the shop column itself, sticking to the bottom of the screen, so it lines up with the list.
			hbar = document.createElement('div'); hbar.className = 'hbar';
			document.body.appendChild(hbar);
		}
		hPlace();
		var extra = H.grp.choices.map(function (c, ci) { return [c, ci]; }).filter(function (x) { return !$$('[data-add]').some(function (b) { return hChoice(JSON.parse(b.getAttribute('data-add')).name) === x[1]; }); });
		var touches = [];
		H.item.options.forEach(function (g, gi) { if (gi !== H.gi) { g.choices.forEach(function (c, ci) { touches.push([gi, ci, c]); }); } });
		hbar.innerHTML = '<div class="hbar-top"><span class="hbar-n' + (left <= 0 ? ' full' : '') + '">' + (left > 0 ? left : '✓') + '</span>'
			+ '<span class="hbar-t"><b>' + esc(H.item.name) + ' · ' + money(hTotal()) + '</b><small>' + (left > 0 ? left + (left === 1 ? ' space' : ' spaces') + ' left. Press “Add to hamper” on anything highlighted.' : 'Full! Take something out to swap it, or add it to your basket.') + '</small></span>'
			+ '<button type="button" class="btn btn-ghost btn-sm" data-h="cancel">Cancel</button><button type="button" class="btn btn-primary btn-sm" data-h="done"' + (H.picked.length ? '' : ' disabled') + '>Add hamper to basket</button></div>'
			+ '<div class="hbar-bar"><i style="width:' + Math.round(H.picked.length * 100 / H.grp.max) + '%"></i></div>'
			+ ((H.grp.limits || []).length ? '<p class="hbar-lim">' + H.grp.limits.map(function (lim) { var n = H.picked.filter(function (p) { return lim.choices.indexOf(p) >= 0; }).length; return esc(lim.name) + ': ' + n + ' of ' + lim.max; }).join(' · ') + '</p>' : '')
			+ (H.picked.length ? '<div class="hbar-in">' + hGrouped().map(function (x) { var ci = x[0]; return '<button type="button" data-hout="' + ci + '" title="Take one out">' + esc(H.grp.choices[ci].name) + (x[1] > 1 ? ' (' + x[1] + ')' : '') + ' ×</button>'; }).join('') + '</div>' : '')
			+ '<details class="hbar-more"><summary>More for your ' + esc(baseWord(H.item.name)) + ', ' + esc(MY.addons) + '</summary>'
			+ (extra.length ? '<p>Also from our shelves:</p><div class="hbar-chips">' + extra.map(function (x) { var on = H.picked.indexOf(x[1]) >= 0; return '<button type="button" class="' + (on ? 'on' : '') + '" data-hin="' + x[1] + '"' + (!on && (left <= 0 || hCap(x[1])) ? ' disabled' : '') + '>' + esc(x[0].name) + (x[0].price_pence ? ' <small>+' + money(x[0].price_pence) + '</small>' : '') + '</button>'; }).join('') + '</div>' : '')
			+ (touches.length ? '<p>Finishing touches:</p><div class="hbar-chips">' + touches.map(function (t) { var on = H.extras.some(function (e) { return e[0] === t[0] && e[1] === t[1]; }); return '<button type="button" class="' + (on ? 'on' : '') + '" data-hx="' + t[0] + ':' + t[1] + '">' + esc(t[2].name) + (t[2].price_pence ? ' <small>+' + money(t[2].price_pence) + '</small>' : '') + '</button>'; }).join('') + '</div>' : '')
			+ '<label class="field"><span>Message for the gift card <small>(optional)</small> <small class="muted bl-count" data-hnote-n>' + H.note.length + ' / 250</small></span><input data-hnote maxlength="250" value="' + esc(H.note) + '" placeholder="e.g. Happy birthday, Jo! Love from us all"></label></details>';
		hbar.querySelector('details').open = H.open;
	}
	document.addEventListener('click', function (e) {
		if (!H) { return; }
		var t = e.target.closest('[data-h],[data-hout],[data-hin],[data-hx]');
		if (!t || !hbar || !hbar.contains(t)) { return; }
		if (t.hasAttribute('data-hout') || t.hasAttribute('data-hin')) {
			var ci = +(t.getAttribute('data-hout') || t.getAttribute('data-hin')), k = H.picked.lastIndexOf(ci);
			if (t.hasAttribute('data-hout')) { if (k >= 0) { H.picked.splice(k, 1); } } else if (k >= 0) { H.picked.splice(k, 1); } else if (H.picked.length < H.grp.max && !hCap(ci)) { H.picked.push(ci); }
		} else if (t.hasAttribute('data-hx')) {
			var p = t.getAttribute('data-hx').split(':').map(Number), j = H.extras.findIndex(function (x) { return x[0] === p[0] && x[1] === p[1]; });
			if (j >= 0) { H.extras.splice(j, 1); } else { H.extras.push(p); }
		} else if (t.getAttribute('data-h') === 'cancel') {
			H = null;
		} else if (t.getAttribute('data-h') === 'done') {
			var opts = H.picked.slice().sort(function (x, y) { return x - y; }).map(function (ci) { return [H.gi, ci]; }).concat(H.extras), labels = opts.map(function (o) { return H.item.options[o[0]].choices[o[1]].name; });
			if (H.edit && cart.indexOf(H.edit) >= 0) {
				// Changing a hamper that's already in the basket: the same line, now with what's in it.
				H.edit.opts = opts; H.edit.labels = labels; H.edit.unit = hTotal(); H.edit.notes = H.note.trim(); save();
			} else {
				add(H.item, opts, labels, H.note.trim(), hTotal() - H.item.price, true);
			}
			var nm = H.item.name; H = null; hRender();
			// Straight to the basket: check out, or go back and make up another hamper.
			render();
			var bk = $('[data-basket]'), lines = $('[data-lines]', bk), done = $('[data-hadded]', bk);
			if (!done && lines) {
				done = document.createElement('div'); done.className = 'notice hadded'; done.setAttribute('data-hadded', '');
				lines.parentNode.insertBefore(done, lines);
				done.addEventListener('click', function (ev) {
					if (!ev.target.closest('[data-hagain]')) { return; }
					bk.close(); done.hidden = true;
					var hb = $$('[data-add]').filter(function (b) { return fillGroup(JSON.parse(b.getAttribute('data-add'))) >= 0; })[0];
					if (hb) { if (window.BSCats) { BSCats.reset(); } hb.closest('.pm-item').scrollIntoView({ behavior: 'smooth', block: 'center' }); }
				});
			}
			if (done) {
				done.hidden = false;
				done.innerHTML = '<span><b>✓ ' + esc(nm) + ' added.</b> Check out below, or make up another one.</span><button type="button" class="btn btn-ghost btn-sm" data-hagain>+ Add another hamper</button>';
			}
			if (bk && bk.showModal) { step(1); bk.showModal(); bk.scrollTop = 0; }
			return;
		}
		hRender();
	});
	document.addEventListener('input', function (e) { if (H && e.target.hasAttribute('data-hnote')) { H.note = e.target.value.slice(0, 250); var n = document.querySelector('[data-hnote-n]'); if (n) { n.textContent = H.note.length + ' / 250'; n.classList.toggle('full', H.note.length >= 240); } } });
	document.addEventListener('toggle', function (e) { if (H && hbar && e.target === hbar.querySelector('details')) { H.open = e.target.open; } }, true);

	$$('[data-add]').forEach(function (b) {
		b.addEventListener('click', function () {
			var item = JSON.parse(b.getAttribute('data-add'));
			if (H) {
				var hc = hChoice(item.name);
				if (hc >= 0) { if (H.picked.length < H.grp.max && !hCap(hc)) { H.picked.push(hc); } hRender(); return; }
			}
			var fg = fillGroup(item);
			if (fg >= 0) {
				// Step 1 done: this hamper. Step 2 happens on the page.
				H = { item: item, gi: fg, grp: item.options[fg], picked: [], extras: [], note: '', open: false };
				if (keptFill) {
					// The things from the basket they removed go straight in (as many as fit; others that this one can't hold are left out).
					keptFill.names.forEach(function (n) { var ci = hChoice(n); if (ci >= 0 && H.picked.length < H.grp.max && !hCap(ci)) { H.picked.push(ci); } });
					keptFill.extras.forEach(function (n) { item.options.forEach(function (g, gi) { if (gi === fg) { return; } var c = g.choices.findIndex(function (x) { return x.name === n; }); if (c >= 0 && !H.extras.some(function (x) { return x[0] === gi && x[1] === c; })) { H.extras.push([gi, c]); } }); });
					H.note = keptFill.note; keptFill = null;
					var kn2 = document.querySelector('[data-kept-note]'); if (kn2) { kn2.hidden = true; }
				}
				if (window.BSCats) { BSCats.reset(); } // every category showing while the hamper is filled
				if (stepsOn()) { gsBar(2); }
				hRender();
				var first = $$('.pm-item.h-ok').filter(function (r) { return r.querySelector('[data-add]') !== b; })[0];
				// Hampers can have their own tab: open the tab with the things that go in them.
				var panel = first && first.closest('[data-menu-id]');
				if (panel && panel.hidden) { var tb = $('[data-tab="' + panel.getAttribute('data-menu-id') + '"]'); if (tb) { tb.click(); } }
				if (first) { var sec = first.closest('section') || first; window.scrollTo({ top: sec.getBoundingClientRect().top + window.pageYOffset - 16, behavior: 'smooth' }); }
				return;
			}
			if (!item.options || !item.options.length) {
				add(item, [], [], '', 0);
				b.textContent = 'Added ✓'; setTimeout(function () { b.textContent = 'Add'; }, 900);
				return;
			}
			current = item;
			$('[data-opt-title]').textContent = item.name + ' · ' + money(item.price);
			var g = $('[data-opt-groups]'); g.innerHTML = '';
			// A big choose-several list (filling a hamper or a box) becomes step 2: tiles to tap, a progress bar and what's in so far.
			var isFill = function (grp) { return grp.max >= 3 && grp.choices.length > 6; };
			var fillName = item.options.some(isFill) ? item.name : null;
			item.options.forEach(function (grp, gi) {
				var single = grp.max === 1;
				var fs = document.createElement('fieldset'); fs.className = 'optgroup' + (isFill(grp) ? ' fill' : '');
				fs.innerHTML = '<legend>' + esc(grp.name) + ' <small>' + (grp.min && grp.min === grp.max ? 'choose ' + grp.min : (grp.max ? 'up to ' + grp.max : 'optional')) + '</small></legend>';
				if (isFill(grp)) {
					fs.innerHTML = '<legend>Step 2 · ' + esc(grp.name) + '</legend><div class="fill-bar"><i></i></div><p class="fill-count"></p><div class="fill-in"></div><div class="fill-tiles"></div>';
				}
				var into = isFill(grp) ? fs.querySelector('.fill-tiles') : fs;
				grp.choices.forEach(function (c, ci) {
					var l = document.createElement('label'); l.className = isFill(grp) ? 'tile' : 'check';
					l.innerHTML = '<input type="' + (single ? 'radio' : 'checkbox') + '" name="g' + gi + '" value="' + ci + '"' + (c.out ? ' disabled' : '') + '> <span>' + esc(c.name) + (grp.variants ? ' <small>' + money(item.price + (c.price_pence || 0)) + (c.out ? ' · sold out' : '') + '</small>' : (c.price_pence ? ' <small>+' + money(c.price_pence) + '</small>' : '')) + '</span>';
					into.appendChild(l);
				});
				g.appendChild(fs);
			});
			$('[data-opt-form]').reset(); $('[data-opt-err]').hidden = true;
			// A running count and total: "3 of 8 chosen", and no more ticks once a group is full (e.g. filling a hamper).
			var countUp = function () {
				var extra = 0;
				item.options.forEach(function (grp, gi) {
					var boxes = $$('input[name="g' + gi + '"]', optDlg), on = boxes.filter(function (x) { return x.checked; });
					on.forEach(function (x) { extra += grp.choices[+x.value].price_pence; });
					if (grp.max > 1) {
						boxes.forEach(function (x) { x.disabled = !x.checked && on.length >= grp.max; x.parentNode.classList.toggle('off', x.disabled); x.parentNode.classList.toggle('on', x.checked); });
						var fs = $$('.optgroup', optDlg)[gi];
						if (fs.classList.contains('fill')) {
							fs.querySelector('.fill-bar i').style.width = Math.round(on.length * 100 / grp.max) + '%';
							// Counts down as the hamper fills: 5 spaces left, 4, 3… then full.
							var left = grp.max - on.length, fc = fs.querySelector('.fill-count');
							fc.classList.toggle('full', left <= 0);
							fc.innerHTML = left > 0
								? '<b>' + left + '</b> ' + (left === 1 ? 'space' : 'spaces') + ' left in your ' + esc(baseWord(H.item.name)) + (on.length ? '' : '. Tap to add things.')
								: '<b>✓</b> Your ' + esc(baseWord(H.item.name)) + ' is full. Tap an item to take it out and swap it.';
							fs.querySelector('.fill-in').innerHTML = on.map(function (x) { return '<span>' + esc(grp.choices[+x.value].name) + '</span>'; }).join('');
						} else {
							var sm = fs.querySelector('legend small'); if (sm) { sm.textContent = on.length + ' of ' + grp.max + ' chosen'; }
						}
					}
				});
				$('[data-opt-title]').textContent = (fillName ? 'Your ' + fillName.toLowerCase() : item.name) + ' · ' + money(item.price + extra);
			};
			g.onchange = countUp; countUp();
			// For a hamper the note is the gift card message, not a note for the kitchen.
			var ni = $('input[name=notes]', optDlg), nl = ni.closest('label').querySelector('span');
			if (!nl.getAttribute('data-plain')) { nl.setAttribute('data-plain', nl.innerHTML); ni.setAttribute('data-plain', ni.placeholder); }
			nl.innerHTML = fillName ? 'Message for the gift card <small>(optional)</small>' : nl.getAttribute('data-plain');
			ni.placeholder = fillName ? 'e.g. Happy birthday, Jo! Love from us all' : ni.getAttribute('data-plain');
			optDlg.showModal();
		});
	});
	$('[data-opt-ok]').addEventListener('click', function (e) {
		e.preventDefault();
		var opts = [], labels = [], extra = 0, bad = null;
		current.options.forEach(function (grp, gi) {
			var picked = $$('input[name="g' + gi + '"]:checked', optDlg);
			if (picked.length < grp.min || (grp.max && picked.length > grp.max)) { bad = bad || 'Please choose ' + grp.name.toLowerCase() + '.'; }
			picked.forEach(function (p) { var c = grp.choices[+p.value]; opts.push([gi, +p.value]); labels.push(c.name); extra += c.price_pence; });
		});
		if (bad) { var er = $('[data-opt-err]'); er.textContent = bad; er.hidden = false; return; }
		add(current, opts, labels, ($('input[name=notes]', optDlg).value || '').trim(), extra);
		optDlg.close();
	});

	// Collection or delivery
	var zones = JSON.parse(root.getAttribute('data-zones') || '[]');
	function mode() {
		var r = $('[data-mode]:checked'), f = $('[data-mode-fixed]');
		return r ? r.value : (f ? f.value : root.getAttribute('data-type'));
	}
	function cleanPc(p) {
		var m = String(p || '').toUpperCase().replace(/\s+/g, '').match(/^([A-Z]{1,2}\d[A-Z\d]?)(\d[A-Z]{2})$/);
		return m ? [m[1], m[2]] : null;
	}
	function zoneFor(p) {
		var pc = cleanPc(p); if (!pc) { return null; }
		var letters = pc[0].replace(/\d.*/, '');
		for (var i = 0; i < zones.length; i++) {
			for (var j = 0; j < zones[i].areas.length; j++) {
				var a = zones[i].areas[j];
				if (a.indexOf(' ') > -1) { var s = a.split(' '); if (s[0] === pc[0] && s[1] === pc[1][0]) { return zones[i]; } }
				else if (/\d/.test(a)) { if (a === pc[0]) { return zones[i]; } }
				else if (a === letters) { return zones[i]; }
			}
		}
		return false;
	}
	var feeNow = 0;
	function delivery(sum) {
		var dRow = $('[data-fee-row]'), grand = $('[data-grand]');
		if (!grand) { return; }
		var isD = mode() === 'delivery', msg = $('[data-zone-msg]');
		$$('[data-delivery-fields]').forEach(function (el) { el.hidden = !isD; });
		$$('[data-collect-fields]').forEach(function (el) { el.hidden = isD || mode() === 'post'; });
		$$('[data-post-fields]').forEach(function (el) { el.hidden = mode() !== 'post'; });
		$$('[data-book-save]').forEach(function (el) { el.hidden = mode() !== 'post' && mode() !== 'delivery'; });
		multiUI(); payUI(); billingUI();
		feeNow = 0;
		if (isD) {
			var pc = $('[data-postcode]').value, z = zoneFor(pc);
			if (!pc.trim()) { msg.textContent = 'Enter your postcode to check we deliver to you.'; }
			else if (z === null) { msg.textContent = 'Please enter your full postcode.'; }
			else if (z === false) { msg.textContent = 'Sorry, we don’t deliver there yet.'; }
			else {
				feeNow = z.free > 0 && sum >= z.free ? 0 : z.fee;
				msg.textContent = 'We deliver to you: ' + (feeNow ? money(feeNow) + ' delivery' : 'free delivery') + (z.free > 0 && sum < z.free ? ', free over ' + money(z.free) : '') + (z.min > sum ? '. Minimum order ' + money(z.min) + ' (add ' + money(z.min - sum) + ' more).' : '.');
			}
		}
		dRow.hidden = !isD || !feeNow;
		$('[data-fee]').textContent = money(feeNow);
		grand.textContent = money(sum + feeNow);
		quoteSoon();
	}

	/* Money off, loyalty card, postage and gift voucher: the server works it out, the basket shows it. */
	var Q = { code: '', voucher: '', card: '', use_points: false }, qTimer = null, qSeq = 0;
	function quoteSoon() { clearTimeout(qTimer); qTimer = setTimeout(quote, 250); }
	function hasExtras() { return Q.code || Q.voucher || Q.card || mode() === 'post'; }
	function quote() {
		var adj = $('[data-adjust]'), grand = $('[data-grand]');
		if (!adj || !grand) { return; }
		if (!cart.length || !hasExtras()) { adj.innerHTML = ''; tags(null); return; }
		var seq = ++qSeq, em = root.querySelector('[data-checkout] input[name=email]');
		var body = { cart: cart.map(function (l) { return { id: l.id, qty: l.qty, opts: l.opts, to: multiOn() && isHamperLine(l) && hasTo(l) ? l.to : 0 }; }), multi: multiOn(), shop: root.getAttribute('data-shop') || null, type: mode(), fee: feeNow,
			code: Q.code, voucher: Q.voucher, card: Q.card, use_points: Q.use_points, email: em ? em.value : '' };
		if (mode() === 'post') {
			var pv = function (n) { var el = root.querySelector('[name=' + n + ']'); return el ? el.value.trim() : ''; };
			body.postcode = pv('post_postcode'); body.county = pv('post_county'); body.ship = shipChoice;
			if (multiOn()) { body.addresses = drops.map(function (d) { return { postcode: d.postcode, county: d.county }; }); }
		}
		fetch(root.getAttribute('data-quote'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(body) })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (seq !== qSeq || !j || j.total === undefined) { return; }
				adj.innerHTML = (j.lines || []).map(function (l) { return '<div class="basket-total adj"><span>' + esc(l.label) + '</span><b>' + (l.pence < 0 ? '−' + money(-l.pence) : (l.pence ? money(l.pence) : 'Free')) + '</b></div>'; }).join('');
				grand.textContent = money(j.due);
				shipInfo = j.shipping || null; shipUI();
				var e = j.errors || {}, msg = e.code || e.voucher || e.card || '';
				if (e.code) { Q.code = ''; } if (e.voucher) { Q.voucher = ''; } if (e.card) { Q.card = ''; }
				var ce = $('[data-code-err]'); if (ce) { ce.textContent = msg; ce.hidden = !msg; }
				Q.code = j.code || ''; if (j.voucher) { Q.voucher = j.voucher.code; }
				tags(j);
			}).catch(function () {});
	}
	function tags(j) {
		var t = $('[data-code-tags]'), pts = $('[data-points]');
		if (!t) { return; }
		var html = '';
		if (j && j.code) { html += '<span class="ctag">' + esc(j.code) + ' <button type="button" data-untag="code" aria-label="Remove code">×</button></span>'; }
		if (j && j.voucher) { html += '<span class="ctag">Voucher ' + esc(j.voucher.code) + (j.voucher.left ? ' · ' + money(j.voucher.left) + ' left after this' : '') + ' <button type="button" data-untag="voucher" aria-label="Remove voucher">×</button></span>'; }
		if (j && j.card) { html += '<span class="ctag">Card ' + esc(j.card.code) + ' · ' + j.card.points + ' points <button type="button" data-untag="card" aria-label="Remove card">×</button></span>'; }
		t.innerHTML = html;
		if (pts) {
			pts.hidden = !(j && j.card && j.card.can_spend);
			if (!pts.hidden) { $('[data-points-label]').textContent = 'Use ' + j.card.spend_points + ' points for ' + money(j.card.spend_value) + ' off'; }
		}
	}
	root.addEventListener('click', function (e) {
		var a = e.target.closest('[data-code-apply]'), c = e.target.closest('[data-card-apply]'), u = e.target.closest('[data-untag]');
		if (a) { var v = $('[data-code-in]').value.trim(); if (!v) { return; } Q.code = v; $('[data-code-in]').value = ''; quote(); }
		if (c) { var k = $('[data-card-in]').value.trim(); if (!k) { return; } Q.card = k; $('[data-card-in]').value = ''; quote(); }
		if (u) { var w = u.getAttribute('data-untag'); Q[w] = ''; if (w === 'card') { Q.use_points = false; var up = $('[data-use-points]'); if (up) { up.checked = false; } } quote(); }
	});
	root.addEventListener('keydown', function (e) {
		if (e.key === 'Enter' && e.target.matches('[data-code-in], [data-card-in]')) { e.preventDefault(); (e.target.matches('[data-code-in]') ? $('[data-code-apply]') : $('[data-card-apply]')).click(); }
	});
	root.addEventListener('change', function (e) { if (e.target.matches('[data-use-points]')) { Q.use_points = e.target.checked; quote(); } });
	root.addEventListener('change', function (e) { if (e.target.matches('[data-mode]')) { render(); } });
	root.addEventListener('input', function (e) { if (e.target.matches('[data-postcode]')) { render(); } });

	// Basket and checkout
	var basket = $('[data-basket]');
	$('[data-open-basket]').addEventListener('click', function () { var hd = $('[data-hadded]'); if (hd) { hd.hidden = true; } render(); step(1); basket.showModal(); });
	// Back from "Edit your basket" (or a reminder email): straight into the basket, not the shop's front page.
	if (/[?&]basket=1\b/.test(location.search) && cart.length) {
		try { history.replaceState(null, '', location.pathname); } catch (e) {}
		setTimeout(function () { $('[data-open-basket]').click(); }, 60);
	}
	$$('[data-close]').forEach(function (b) { b.addEventListener('click', function () { basket.close(); }); });
	document.addEventListener('click', function (e) {
		if (e.target.closest('.bk-none [data-close]')) { basket.close(); }
		// Empty basket in a step-by-step hamper shop: back to step 1, at the top of the page.
		if (e.target.closest('[data-restart]')) {
			basket.close();
			if (H) { H = null; if (hbar) { hbar.remove(); hbar = null; } var pn = $('[data-gs3]'); if (pn) { pn.remove(); } }
			hRender(); gsBar(1); window.scrollTo({ top: 0, behavior: 'smooth' });
		}
	});
	// Two steps: the order and how it's coming (step 1), then who's ordering and the billing address (step 2).
	function step(n) {
		var s1 = $('[data-step1]'), s2 = $('[data-step2]');
		if (!s2) { return; }
		s1.hidden = n !== 1; s2.hidden = n !== 2;
		payUI(); billingUI();
		var sc = basket; if (sc) { sc.scrollTop = 0; }
	}
	/**
	 * How they'll pay: sent by post means paying now by card (on the secure payment page: card, Apple Pay, Google Pay);
	 * collection can be paid now or when collecting, if the business allows; the button says what happens next.
	 */
	function payUI() {
		var box = $('[data-pay-box]'); if (!box) { return; }
		var m = mode(), cardOk = box.getAttribute('data-card-ok') === '1', setting = box.getAttribute('data-pay-mode');
		var on = root.querySelector('input[name=pay][value=online]'), later = root.querySelector('input[name=pay][value=later]'), hidden = root.querySelector('input[type=hidden][name=pay]');
		var lw = $('[data-pay-later]'), ow = $('[data-pay-online]');
		var mustCard = cardOk && m === 'post';
		var canLater = !mustCard && setting !== 'online';
		var canCard = cardOk && (setting !== 'later' || m === 'post');
		if (lw) { lw.hidden = !canLater; } if (ow) { ow.hidden = !canCard; }
		// Only one way to pay: no choice to show (it looked like a second button), just say how.
		var seg = (lw || ow) && (lw || ow).closest('.seg'); if (seg) { seg.hidden = !(canLater && canCard); }
		if (on && later) { if (!canLater) { on.checked = true; } else if (!canCard) { later.checked = true; } }
		var payNow = hidden ? hidden.value === 'online' : !!(on && on.checked);
		var note = $('[data-pay-note]');
		if (note) {
			note.textContent = payNow ? 'You’ll pay securely on the next page, by card, Apple Pay or Google Pay.'
				: (m === 'delivery' ? 'Pay when it’s delivered.' : (m === 'post' ? 'We’ll be in touch about paying before we send it.' : 'Pay when you collect.'));
		}
		var btn = $('[data-submit]');
		if (btn && root.getAttribute('data-type') !== 'room') { btn.textContent = payNow ? 'Continue to payment' : 'Send order'; }
	}
	root.addEventListener('change', function (e) { if (e.target.name === 'pay') { payUI(); billingUI(); } });
	root.addEventListener('change', function (e) {
		if (e.target.matches('[data-make-account]')) { var af = $('[data-account-fields]'); if (af) { af.hidden = !e.target.checked; if (e.target.checked) { af.querySelector('input').focus(); } } }
	});
	function billingUI() {
		var box = $('[data-billing]'); if (!box) { return; }
		// Paying now (card or PayPal): a billing address is always asked for, collecting too.
		var pin = root.querySelector('input[name=pay]:checked') || root.querySelector('input[name=pay][type=hidden]');
		var paying = !!pin && pin.value !== 'later';
		var m = mode(); box.hidden = m !== 'post' && m !== 'delivery' && !(m === 'collection' && paying);
		var wrap = $('[data-bill-same-wrap]'), same = $('[data-bill-same]'), fields = $('[data-bill-fields]');
		if (multiOn() || m === 'collection') { wrap.hidden = true; same.checked = false; } else { wrap.hidden = false; }
		fields.hidden = same.checked;
	}
	function step1Problem() {
		var m = mode(), v = function (n) { var el = root.querySelector('[name=' + n + ']'); return el ? el.value.trim() : ''; };
		if (!cart.length) { return 'Your basket is empty.'; }
		if (cart.some(function (l) { return l.check; })) { var f = root.querySelector('.bl-check'); if (f) { f.scrollIntoView({ behavior: 'smooth', block: 'center' }); } return 'Please check and confirm the hamper you added (marked in red).'; }
		if (m === 'collection' && !v('ctime')) { return 'Please choose a collection time.'; }
		if (m === 'delivery' && (!v('postcode') || !v('dtime') || !v('address'))) { return 'Please add your postcode, address and a delivery time.'; }
		if (m === 'post' && shipInfo) {
			var bad = Object.keys(shipInfo).filter(function (k) { return !shipInfo[k].options.length; });
			if (bad.length) { return 'We can’t send to one of the addresses: please check the postcode or choose another address.'; }
		}
		if (m === 'post') {
			if (multiOn()) { if (!drops.length || cart.some(function (l) { return isHamperLine(l) && !hasTo(l); })) { return 'Choose where each item is going: pick an address, or use “+ New address”.'; } }
			else if (!v('post_first') || !v('post_last') || !v('post_line1') || !v('post_line2') || !v('post_town') || !v('post_postcode')) { return 'Please fill in who it’s going to and the address: first name, surname, house number or name, street, town and postcode.'; }
		}
		return '';
	}
	root.addEventListener('click', function (e) {
		if (e.target.closest('[data-step-next]')) {
			var pr = step1Problem(), er = $('[data-step1-err]');
			if (pr) { er.textContent = pr; er.hidden = false; return; }
			er.hidden = true; step(2);
		}
		if (e.target.closest('[data-step-back]')) { step(1); }
	});
	root.addEventListener('change', function (e) { if (e.target.matches('[data-bill-same]')) { billingUI(); } });
	$('[data-checkout]').addEventListener('submit', function (e) {
		e.preventDefault();
		if (!cart.length) { return; }
		var f = e.target, btn = $('[data-submit]'), err = $('[data-err]');
		var data = { type: root.getAttribute('data-type'), table: root.getAttribute('data-table'), cart: cart.map(function (l) { return { id: l.id, qty: l.qty, opts: l.opts, notes: l.notes, to: multiOn() && isHamperLine(l) && hasTo(l) ? l.to : 0, ship_on: mode() === 'post' && isHamperLine(l) ? (l.ship_on || null) : null }; }) };
		new FormData(f).forEach(function (v, k) { data[k] = v; });
		// A tip only goes with a card payment; the server works out the real amount.
		var tp = f.querySelector('input[name=tip_pick]:checked');
		data.tip_percent = tp && (data.pay === 'online' || !f.querySelector('input[name=pay][value=later]')) ? +tp.value : 0;
		delete data.tip_pick;
		if (data.type === 'delivery') { data.time = data.dtime; data.date = data.ddate; } else if (data.ctime !== undefined) { data.time = data.ctime; data.date = data.cdate; }
		delete data.dtime; delete data.ctime; delete data.ddate; delete data.cdate;
		if (data.type === 'post') {
			// One address: in its parts, like the address popup; who it's for may not be the person ordering.
			var one = joinDrop({ first: (data.post_first || '').trim(), last: (data.post_last || '').trim(), line1: (data.post_line1 || '').trim(), line2: (data.post_line2 || '').trim(), town: (data.post_town || '').trim(), county: (data.post_county || '').trim(), postcode: (data.post_postcode || '').trim() });
			if (!multiOn() && (!one.first || !one.last || !one.line1 || !one.line2 || !one.town || !one.postcode)) {
				err.textContent = 'Please fill in who it’s going to and the address: first name, surname, house number or name, street, town and postcode.'; err.hidden = false; btn.disabled = false; return;
			}
			data.address = one.address; data.town = one.town; data.postcode = one.postcode; data.recipient = one; data.ship = shipChoice;
		}
		// Several addresses: each one goes with the order; the first one in use stands as the order's own address.
		if (data.type === 'post' && multiOn()) {
			if (!drops.length || cart.some(function (l) { return !hasTo(l); })) {
				err.textContent = 'Choose where each item is going: pick an address, or use “+ New address”.'; err.hidden = false; btn.disabled = false; return;
			}
			data.multi = true; data.addresses = drops; data.ship = shipChoice;
			var first = drops[(cart[0] && cart[0].to) || 0] || drops[0];
			data.address = first.address; data.town = first.town; data.postcode = first.postcode;
		}
		// Billing address: the same as where it's going, or its own.
		var bb = $('[data-billing]');
		if (bb && !bb.hidden) {
			if (data.bill_same && !multiOn()) { data.billing = 'same'; }
			else {
				var bill = joinDrop({ first: (data.bill_first || '').trim(), last: (data.bill_last || '').trim(), line1: (data.bill_line1 || '').trim(), line2: (data.bill_line2 || '').trim(), town: (data.bill_town || '').trim(), county: (data.bill_county || '').trim(), postcode: (data.bill_postcode || '').trim() });
				if (!bill.first || !bill.last || !bill.line1 || !bill.line2 || !bill.town || !bill.postcode) { err.textContent = 'Please fill in the billing address: first name, surname, house number or name, street, town and postcode.'; err.hidden = false; btn.disabled = false; return; }
				data.billing = bill;
			}
		}
		['first', 'last', 'line1', 'line2', 'town', 'county', 'postcode'].forEach(function (k) { delete data['post_' + k]; delete data['bill_' + k]; });
		Object.keys(data).forEach(function (k) { if (k.indexOf('ship_pick_') === 0) { delete data[k]; } }); delete data.multi_pick; delete data.bill_same;
		data.code = Q.code; data.voucher = Q.voucher; data.card = Q.card; data.use_points = Q.use_points; data.shop = root.getAttribute('data-shop') || null;
		btn.disabled = true; err.hidden = true;
		fetch(root.getAttribute('data-post'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(data) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (res.ok && res.j.redirect) {
					cart = []; save();
					try { sessionStorage.removeItem(key + '-checkout'); } catch (e2) {}
					// Inside a venue's website, card payment can't open in the frame: take the whole window there (or a new tab if the browser won't allow it).
					var away = res.j.redirect.indexOf(location.origin + '/') !== 0;
					if (away && window.top !== window) { try { window.top.location.href = res.j.redirect; } catch (e) { window.open(res.j.redirect, '_blank'); } return; }
					location.href = res.j.redirect; return;
				}
				var msg = res.j.errors ? Object.values(res.j.errors)[0][0] : (res.j.message || 'Something went wrong. Please try again.');
				err.textContent = msg; err.hidden = false; btn.disabled = false;
			})
			.catch(function () { err.textContent = 'No connection. Please try again.'; err.hidden = false; btn.disabled = false; });
	});
	restore();
	render();
	if (mode() === 'post') { quoteSoon(); }
	// What they type is kept as they go.
	root.addEventListener('input', function (e) { if (e.target.name && KEEP.test(e.target.name)) { keep(); } });
	root.addEventListener('change', function () { keep(); });

	/* Collection and delivery times as buttons guests can see and tap (the dropdown stays underneath, hidden, for the form). */
	// 17:00 -> 5pm, 17:30 -> 5:30pm, like the table booking page.
	function nice(v) { var p = v.split(':'), h = +p[0], m = p[1]; return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? 'am' : 'pm'); }
	// A day picker refills its times when the day changes.
	document.querySelectorAll('select[data-cdate], select[data-ddate]').forEach(function (ds) {
		var days = JSON.parse(ds.getAttribute('data-days') || '{}'), ts = document.querySelector(ds.hasAttribute('data-ddate') ? 'select[data-dtime]' : 'select[data-ctime]');
		ds.addEventListener('change', function () {
			if (!ts) { return; }
			ts.innerHTML = '<option value="">Choose a time…</option>' + (days[ds.value] || []).map(function (t) { return '<option>' + t + '</option>'; }).join('');
			ts.value = ''; ts.dispatchEvent(new Event('change', { bubbles: true }));
		});
	});
	document.querySelectorAll('select[data-cdate], select[data-ddate], select[data-ctime], select[data-dtime]').forEach(function (sel) {
		var isDay = sel.hasAttribute('data-cdate') || sel.hasAttribute('data-ddate');
		var box = document.createElement('div');
		box.className = 'ot-slots' + (isDay ? ' ot-days' : '');
		box.setAttribute('role', 'group');
		box.setAttribute('aria-label', isDay ? 'Days' : (sel.hasAttribute('data-dtime') ? 'Delivery times' : 'Collection times'));
		function build() {
			box.innerHTML = '';
			var n = 0;
			Array.prototype.forEach.call(sel.options, function (o) {
				if (!o.value) { return; }
				n++;
				var b = document.createElement('button');
				b.type = 'button'; b.className = 'slot' + (o.value === sel.value ? ' on' : ''); b.textContent = isDay ? o.textContent : nice(o.value); b.setAttribute('data-v', o.value);
				b.setAttribute('aria-pressed', o.value === sel.value ? 'true' : 'false');
				b.addEventListener('click', function () {
					sel.value = o.value; sel.dispatchEvent(new Event('change', { bubbles: true }));
					box.querySelectorAll('.slot').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
				});
				box.appendChild(b);
			});
			if (!n) { box.innerHTML = '<p class="muted" style="margin:0;font-size:14px">' + (document.querySelector('select[data-cdate], select[data-ddate]') ? 'Choose a day first.' : 'No times left today.') + '</p>'; }
		}
		build();
		sel.classList.add('ot-hidden');
		var after = sel.closest('.grid-2') || sel.closest('label');
		after.parentNode.insertBefore(box, after.nextSibling);
		new MutationObserver(build).observe(sel, { childList: true });
		sel.addEventListener('change', function () { box.querySelectorAll('.slot').forEach(function (x) { var on = x.getAttribute('data-v') === sel.value; x.classList.toggle('on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); }); });
	});
})();

/* Product pages in the shop: a sheet with every photo, the full description and the sizes, opened from the
   product's name or photo, or straight away from its own link (/shop/deli/p/123). */
(function () {
	var dlg = document.querySelector('[data-product-dialog]');
	if (!dlg) { return; }
	var cur = null, listUrl = location.pathname.replace(/\/p\/\d+\/?$/, '');
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function open(article, push) {
		var p; try { p = JSON.parse(article.getAttribute('data-product')); } catch (e) { return; }
		cur = article;
		dlg.querySelector('[data-p-name]').textContent = p.name;
		dlg.querySelector('[data-p-price]').textContent = p.price;
		dlg.querySelector('[data-p-desc]').innerHTML = esc(p.desc || '').replace(/\n/g, '<br>');
		dlg.querySelector('[data-p-allergens]').textContent = p.allergens || '';
		var ins = dlg.querySelector('[data-p-inside]'); if (ins) { ins.innerHTML = (p.inside || []).length ? '<p class="lbl">What’s inside</p><ul>' + p.inside.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : ''; }
		var main = dlg.querySelector('[data-p-main]'), th = dlg.querySelector('[data-p-thumbs]');
		main.hidden = !p.photos.length; if (p.photos.length) { main.src = p.photos[0]; main.alt = p.name; }
		// Grid layout: every picture at once, two side by side then one large, beside the details.
		var tiles = dlg.querySelector('[data-p-tiles]'), grid = p.layout === 'grid' && p.photos.length > 0;
		dlg.classList.toggle('psheet-grid', grid);
		if (tiles) { tiles.innerHTML = grid ? p.photos.map(function (u, i) { return '<img src="' + esc(u) + '" alt="' + (i ? '' : esc(p.name)) + '" loading="' + (i < 3 ? 'eager' : 'lazy') + '">'; }).join('') : ''; tiles.hidden = !grid; }
		if (grid) { main.hidden = true; th.innerHTML = ''; } else
		th.innerHTML = p.photos.length > 1 ? p.photos.map(function (u, i) { return '<button type="button" data-p-thumb="' + esc(u) + '" class="' + (i ? '' : 'on') + '" aria-label="Photo ' + (i + 1) + '"><img src="' + esc(u) + '" alt=""></button>'; }).join('') : '';
		// Reviews, and other things from the same shelf.
		var rv = dlg.querySelector('[data-p-reviews]');
		rv.innerHTML = (p.stars ? '<p class="psheet-stars">' + '★★★★★'.slice(0, Math.round(p.stars[0])) + '☆☆☆☆☆'.slice(0, 5 - Math.round(p.stars[0])) + ' <small>' + p.stars[0] + ' from ' + p.stars[1] + (p.stars[1] === 1 ? ' review' : ' reviews') + '</small></p>' : '')
			+ (p.reviews || []).map(function (x) { return '<blockquote><b>' + '★★★★★'.slice(0, x.r) + '</b> ' + esc(x.t || '') + '<cite>' + esc(x.n) + '</cite></blockquote>'; }).join('');
		var sec = document.querySelector('[data-order]').getAttribute('data-related') === '0' ? null : article.closest('.pm-sec'), rel = sec ? Array.prototype.filter.call(sec.querySelectorAll('[data-product]'), function (x) { return x !== article; }).slice(0, 4) : [];
		dlg.querySelector('[data-p-related]').innerHTML = rel.length ? '<p class="lbl">You may also like</p><div class="psheet-rel">' + rel.map(function (x) { var q = JSON.parse(x.getAttribute('data-product')); return '<button type="button" data-p-rel="' + q.id + '">' + (q.photos[0] ? '<img src="' + esc(q.photos[0]) + '" alt="">' : '') + '<span>' + esc(q.name) + '</span><small>' + esc(q.price) + '</small></button>'; }).join('') + '</div>' : '';
		var add = article.querySelector('[data-add]'), btn = dlg.querySelector('[data-p-add]');
		btn.hidden = !add; btn.textContent = add && JSON.parse(add.getAttribute('data-add')).options.length ? 'Choose and add' : 'Add to basket';
		if (push && p.url && history.pushState) { history.pushState({ p: p.id }, '', p.url); }
		document.title = p.name + ' · ' + document.title.split(' · ').slice(-2).join(' · ');
		dlg.showModal();
	}
	document.addEventListener('click', function (e) {
		var o = e.target.closest('[data-open-product]');
		if (o) { e.preventDefault(); open(o.closest('[data-product]'), true); return; }
		var t = e.target.closest('[data-p-thumb]');
		if (t) { dlg.querySelector('[data-p-main]').src = t.getAttribute('data-p-thumb'); dlg.querySelectorAll('[data-p-thumb]').forEach(function (b) { b.classList.toggle('on', b === t); }); }
		if (e.target.closest('[data-p-add]') && cur) { var a = cur.querySelector('[data-add]'); dlg.close(); if (a) { a.click(); } }
		var rl = e.target.closest('[data-p-rel]');
		if (rl) { var art = document.getElementById('p' + rl.getAttribute('data-p-rel')); if (art) { dlg.close(); open(art, true); } }
		var al = e.target.closest('[data-alert]');
		if (al) {
			var ad = document.querySelector('[data-alert-dialog]'), art2 = al.closest('[data-product]');
			ad.setAttribute('data-for', al.getAttribute('data-alert'));
			ad.querySelector('[data-alert-name]').textContent = art2 ? JSON.parse(art2.getAttribute('data-product')).name : '';
			ad.querySelector('[data-alert-msg]').hidden = true; ad.showModal();
		}
		if (e.target.closest('[data-alert-close]')) { document.querySelector('[data-alert-dialog]').close(); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('img[data-open-product]')) { open(e.target.closest('[data-product]'), true); } });
	dlg.addEventListener('close', function () { if (/\/p\/\d+\/?$/.test(location.pathname) && history.replaceState) { history.replaceState({}, '', listUrl); } });
	window.addEventListener('popstate', function () { if (dlg.open && !/\/p\/\d+/.test(location.pathname)) { dlg.close(); } });
	// Arrived on a product's own link.
	var m = location.pathname.match(/\/p\/(\d+)\/?$/);
	if (m) { var a = document.getElementById('p' + m[1]); if (a) { a.scrollIntoView({ block: 'center' }); open(a, false); } }
})();

/* "Email me when it's back" */
(function () {
	var f = document.querySelector('[data-alert-form]'); if (!f) { return; }
	var root = document.querySelector('[data-order]'), dlg = f.closest('dialog'), msg = f.querySelector('[data-alert-msg]');
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		fetch(root.getAttribute('data-alert-url'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
			body: JSON.stringify({ product: +dlg.getAttribute('data-for'), email: f.email.value }) })
			.then(function (r) { return r.json(); }).then(function (j) {
				msg.textContent = j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Something went wrong.'); msg.hidden = false; msg.className = j.ok ? 'ok' : 'err';
				if (j.ok) { setTimeout(function () { dlg.close(); }, 1600); var b = document.querySelector('[data-alert="' + dlg.getAttribute('data-for') + '"]'); if (b) { b.textContent = 'We’ll email you'; b.disabled = true; } }
			}).catch(function () { msg.textContent = 'No connection. Please try again.'; msg.hidden = false; });
	});
})();
