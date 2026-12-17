/* BookSuite ordering: basket, options, checkout. Prices shown here are a guide; the server works out the real total. */
(function () {
	var root = document.querySelector('[data-order]');
	if (!root) { return; }
	var key = root.getAttribute('data-key'), cart = [];
	try { cart = JSON.parse(sessionStorage.getItem(key) || '[]') || []; } catch (e) { cart = []; }
	function save() { try { sessionStorage.setItem(key, JSON.stringify(cart)); } catch (e) {} }
	var CUR = (function () { try { return JSON.parse(document.querySelector('meta[name="bs-money"]').content); } catch (e) { return { s: '£', b: true, d: '.', t: ',', sp: false }; } })();
	function fmtMoney(p, keep2) { var neg = p < 0; p = Math.abs(p || 0); var whole = Math.floor(p / 100), cents = p % 100; var n = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, CUR.t) + (keep2 || cents ? CUR.d + (cents < 10 ? '0' : '') + cents : ''); return (neg ? '−' : '') + (CUR.b ? CUR.s + (CUR.sp || /^[A-Za-z]{2,}$/.test(CUR.s) ? ' ' : '') + n : n + ' ' + CUR.s); }
	function money(p) { return fmtMoney(p, false); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	var $ = function (s, el) { return (el || root).querySelector(s); }, $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };

	// Menu tabs
	$$('[data-tab]').forEach(function (t) {
		t.addEventListener('click', function () {
			$$('[data-tab]').forEach(function (x) { x.classList.toggle('on', x === t); });
			$$('[data-menu-id]').forEach(function (m) { m.hidden = m.getAttribute('data-menu-id') !== t.getAttribute('data-tab'); });
		});
	});

	function lineTotal(l) { return l.unit * l.qty; }
	function render() {
		var n = cart.reduce(function (a, l) { return a + l.qty; }, 0), sum = cart.reduce(function (a, l) { return a + lineTotal(l); }, 0);
		$('[data-bar]').hidden = n === 0;
		$('[data-count]').textContent = n + (n === 1 ? ' item' : ' items');
		$$('[data-sum]').forEach(function (s) { s.textContent = money(sum); });
		$$('[data-tipamt]').forEach(function (s) { s.textContent = money(Math.round(sum * parseFloat(s.getAttribute('data-tipamt')) / 100)); });
		delivery(sum);
		var box = $('[data-lines]');
		box.innerHTML = cart.length ? '' : '<p class="muted">Nothing here yet.</p>';
		cart.forEach(function (l, i) {
			var row = document.createElement('div'); row.className = 'bline';
			row.innerHTML = '<div><b>' + esc(l.name) + '</b>' + (l.labels.length ? '<br><small>' + esc(l.labels.join(', ')) + '</small>' : '') + (l.notes ? '<br><small>“' + esc(l.notes) + '”</small>' : '') + '</div>' +
				'<div class="qty"><button type="button" aria-label="One fewer" data-dec="' + i + '">−</button><span>' + l.qty + '</span><button type="button" aria-label="One more" data-inc="' + i + '">+</button></div><div class="bprice">' + money(lineTotal(l)) + '</div>';
			box.appendChild(row);
		});
		save();
	}
	root.addEventListener('click', function (e) {
		var inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]');
		if (inc) { cart[+inc.getAttribute('data-inc')].qty = Math.min(30, cart[+inc.getAttribute('data-inc')].qty + 1); render(); }
		if (dec) { var i = +dec.getAttribute('data-dec'); cart[i].qty--; if (cart[i].qty < 1) { cart.splice(i, 1); } render(); }
	});

	// Add, with options when the dish has them
	var optDlg = $('[data-opt-dialog]'), current = null;
	function add(item, opts, labels, notes, extra) {
		var same = cart.find(function (l) { return l.id === item.id && JSON.stringify(l.opts) === JSON.stringify(opts) && l.notes === notes; });
		if (same) { same.qty++; } else { cart.push({ id: item.id, name: item.name, unit: item.price + extra, qty: 1, opts: opts, labels: labels, notes: notes }); }
		render();
	}
	$$('[data-add]').forEach(function (b) {
		b.addEventListener('click', function () {
			var item = JSON.parse(b.getAttribute('data-add'));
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
					l.innerHTML = '<input type="' + (single ? 'radio' : 'checkbox') + '" name="g' + gi + '" value="' + ci + '"> <span>' + esc(c.name) + (c.price_pence ? ' <small>+' + money(c.price_pence) + '</small>' : '') + '</span>';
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
								? '<b>' + left + '</b> ' + (left === 1 ? 'space' : 'spaces') + ' left in your hamper' + (on.length ? '' : '. Tap to add things.')
								: '<b>✓</b> Your hamper is full. Tap an item to take it out and swap it.';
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
		$$('[data-collect-fields]').forEach(function (el) { el.hidden = isD; });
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
	}
	root.addEventListener('change', function (e) { if (e.target.matches('[data-mode]')) { render(); } });
	root.addEventListener('input', function (e) { if (e.target.matches('[data-postcode]')) { render(); } });

	// Basket and checkout
	var basket = $('[data-basket]');
	$('[data-open-basket]').addEventListener('click', function () { render(); basket.showModal(); });
	$('[data-close]').addEventListener('click', function () { basket.close(); });
	$('[data-checkout]').addEventListener('submit', function (e) {
		e.preventDefault();
		if (!cart.length) { return; }
		var f = e.target, btn = $('[data-submit]'), err = $('[data-err]');
		var data = { type: root.getAttribute('data-type'), table: root.getAttribute('data-table'), cart: cart.map(function (l) { return { id: l.id, qty: l.qty, opts: l.opts, notes: l.notes }; }) };
		new FormData(f).forEach(function (v, k) { data[k] = v; });
		// A tip only goes with a card payment; the server works out the real amount.
		var tp = f.querySelector('input[name=tip_pick]:checked');
		data.tip_percent = tp && (data.pay === 'online' || !f.querySelector('input[name=pay][value=later]')) ? +tp.value : 0;
		delete data.tip_pick;
		if (data.type === 'delivery') { data.time = data.dtime; } else if (data.ctime !== undefined) { data.time = data.ctime; }
		delete data.dtime; delete data.ctime;
		btn.disabled = true; err.hidden = true;
		fetch(root.getAttribute('data-post'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(data) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (res.ok && res.j.redirect) {
					cart = []; save();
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
	render();

	/* Collection and delivery times as buttons guests can see and tap (the dropdown stays underneath, hidden, for the form). */
	// 17:00 -> 5pm, 17:30 -> 5:30pm, like the table booking page.
	function nice(v) { var p = v.split(':'), h = +p[0], m = p[1]; return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? 'am' : 'pm'); }
	document.querySelectorAll('select[data-ctime], select[data-dtime]').forEach(function (sel) {
		var box = document.createElement('div');
		box.className = 'ot-slots';
		box.setAttribute('role', 'group');
		box.setAttribute('aria-label', sel.hasAttribute('data-dtime') ? 'Delivery times' : 'Collection times');
		function build() {
			box.innerHTML = '';
			var n = 0;
			Array.prototype.forEach.call(sel.options, function (o) {
				if (!o.value) { return; }
				n++;
				var b = document.createElement('button');
				b.type = 'button'; b.className = 'slot' + (o.value === sel.value ? ' on' : ''); b.textContent = nice(o.value); b.setAttribute('data-v', o.value);
				b.setAttribute('aria-pressed', o.value === sel.value ? 'true' : 'false');
				b.addEventListener('click', function () {
					sel.value = o.value; sel.dispatchEvent(new Event('change', { bubbles: true }));
					box.querySelectorAll('.slot').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
				});
				box.appendChild(b);
			});
			if (!n) { box.innerHTML = '<p class="muted" style="margin:0;font-size:14px">No times left today.</p>'; }
		}
		build();
		sel.classList.add('ot-hidden');
		var after = sel.closest('.grid-2') || sel.closest('label');
		after.parentNode.insertBefore(box, after.nextSibling);
		new MutationObserver(build).observe(sel, { childList: true });
		sel.addEventListener('change', function () { box.querySelectorAll('.slot').forEach(function (x) { var on = x.getAttribute('data-v') === sel.value; x.classList.toggle('on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); }); });
	});
})();
