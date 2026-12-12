/* BookSuite kiosk: self-serve ordering on a tablet in the restaurant. Prices here are a guide; the server works out the real total. */
(function () {
	var root = document.querySelector('[data-kiosk]');
	if (!root) { return; }
	var $ = function (s, el) { return (el || root).querySelector(s); }, $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
	function money(p) { return '£' + (p / 100).toFixed(2); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	var menus = []; try { menus = JSON.parse(document.getElementById('k-menus').textContent || '[]'); } catch (e) {}
	var payMode = root.getAttribute('data-pay'), dineMode = root.getAttribute('data-dine'), idleSecs = +root.getAttribute('data-idle') || 90;
	var loadedAt = Date.now(), cart = [], dine = null, wake = null;

	// Full screen and keeping the screen awake
	function fullScreen() {
		var el = document.documentElement;
		if (!document.fullscreenElement && el.requestFullscreen) { el.requestFullscreen().catch(function () {}); }
		if ('wakeLock' in navigator && !wake) { navigator.wakeLock.request('screen').then(function (w) { wake = w; w.addEventListener('release', function () { wake = null; }); }).catch(function () {}); }
	}
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && root.querySelector('.k-screen.on:not(.k-attract)')) { fullScreen(); } });
	// Staff: tap the top-right corner five times quickly to leave full screen.
	var taps = [];
	$('[data-fs]').addEventListener('click', function () {
		var now = Date.now(); taps = taps.filter(function (t) { return now - t < 2500; }); taps.push(now);
		if (taps.length >= 5) { taps = []; if (document.fullscreenElement) { document.exitFullscreen(); } else { fullScreen(); } }
	});
	document.addEventListener('contextmenu', function (e) { e.preventDefault(); });

	function show(name) {
		$$('.k-screen').forEach(function (s) { s.classList.toggle('on', s.getAttribute('data-screen') === name); });
		$$('.k-sheet').forEach(function (s) { s.hidden = true; });
		if (name !== 'attract') { poke(); }
	}
	function reset() {
		cart = []; dine = null; render();
		var f = $('[data-check-form]'); if (f) { f.reset(); }
		clearTimeout(idleT); clearInterval(idleTick); clearInterval(doneTick);
		// Pick up menu changes (sold-out dishes, prices) between guests.
		if (Date.now() - loadedAt > 5 * 60 * 1000) { location.reload(); return; }
		show('attract');
	}
	$$('[data-reset]').forEach(function (b) { b.addEventListener('click', reset); });
	var start = $('[data-start]');
	if (!start) { return; }
	start.addEventListener('click', function () {
		fullScreen();
		if (dineMode === 'ask') { show('dine'); } else { dine = dineMode; showMenu(); }
	});
	$$('[data-dine-pick]').forEach(function (b) { b.addEventListener('click', function () { dine = b.getAttribute('data-dine-pick'); showMenu(); }); });
	function showMenu() {
		$('[data-dine-tag]').textContent = dine === 'eatin' ? 'Eating in' : (dine === 'takeaway' ? 'Taking away' : '');
		$('[data-dine-tag]').hidden = !dine;
		show('menu');
		$('[data-items]').scrollTop = 0;
	}

	// Menu: one rail entry per section, across all menus
	var rail = $('[data-rail]'), itemsBox = $('[data-items]'), byId = {}, secN = 0;
	menus.forEach(function (m) {
		if (menus.length > 1) { var h = document.createElement('p'); h.className = 'k-rail-menu'; h.textContent = m.name; rail.appendChild(h); }
		m.sections.forEach(function (s) {
			var id = 'k-sec-' + (secN++);
			var a = document.createElement('button'); a.type = 'button'; a.textContent = s.name; a.setAttribute('data-to', id); rail.appendChild(a);
			var sec = document.createElement('section'); sec.className = 'k-sec'; sec.id = id;
			sec.innerHTML = '<h2>' + esc(s.name) + '</h2><div class="k-grid"></div>';
			var grid = $('.k-grid', sec);
			s.items.forEach(function (it) {
				byId[it.id] = it;
				var c = document.createElement('button'); c.type = 'button'; c.className = 'k-card' + (it.available ? '' : ' out'); c.setAttribute('data-item', it.id);
				if (!it.available) { c.disabled = true; }
				c.innerHTML = '<div class="k-card-img"' + (it.photo ? ' style="background-image:url(\'' + encodeURI(it.photo) + '\')"' : '') + '>' + (it.photo ? '' : '<span>' + esc(it.name.charAt(0)) + '</span>') + (it.available ? '' : '<em>Sold out</em>') + '</div>' +
					'<div class="k-card-b"><b>' + esc(it.name) + '</b>' + (it.diet.length ? '<small>' + esc(it.diet.join(' · ')) + '</small>' : '') + '<span class="k-price">' + money(it.price) + '</span></div><i class="k-plus">+</i>';
				grid.appendChild(c);
			});
			itemsBox.appendChild(sec);
		});
	});
	var firstRail = $('[data-to]'); if (firstRail) { firstRail.classList.add('on'); }
	rail.addEventListener('click', function (e) {
		var b = e.target.closest('[data-to]'); if (!b) { return; }
		var t = document.getElementById(b.getAttribute('data-to'));
		itemsBox.scrollTo({ top: t.offsetTop - itemsBox.offsetTop - 8, behavior: 'smooth' });
	});
	itemsBox.addEventListener('scroll', function () {
		var cur = null;
		$$('.k-sec', itemsBox).forEach(function (s) { if (s.offsetTop - itemsBox.offsetTop - 40 <= itemsBox.scrollTop) { cur = s.id; } });
		if (cur) { $$('[data-to]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-to') === cur); }); }
	}, { passive: true });

	// Dish sheet
	var dish = $('[data-dish]'), cur = null, qty = 1;
	function dishPrice() {
		var extra = 0;
		cur.options.forEach(function (g, gi) { $$('input[name="g' + gi + '"]:checked', dish).forEach(function (p) { extra += g.choices[+p.value].price_pence; }); });
		return cur.price + extra;
	}
	function dishBtn() { $('[data-dish-qty]').textContent = qty; $('[data-dish-add]').textContent = 'Add ' + (qty > 1 ? qty + ' ' : '') + 'to order · ' + money(dishPrice() * qty); }
	itemsBox.addEventListener('click', function (e) {
		var c = e.target.closest('[data-item]'); if (!c) { return; }
		cur = byId[c.getAttribute('data-item')]; qty = 1;
		$('[data-dish-img]').style.backgroundImage = cur.photo ? "url('" + encodeURI(cur.photo) + "')" : '';
		$('[data-dish-img]').hidden = !cur.photo;
		$('[data-dish-name]').textContent = cur.name;
		$('[data-dish-desc]').textContent = cur.desc;
		$('[data-dish-diet]').innerHTML = cur.diet.map(function (d) { return '<span>' + esc(d) + '</span>'; }).join('');
		$('[data-dish-all]').textContent = cur.allergens.length ? 'Allergens: contains ' + cur.allergens.join(', ') + '.' : 'None of the 14 main allergens listed.';
		var box = $('[data-dish-opts]'); box.innerHTML = '';
		cur.options.forEach(function (g, gi) {
			var single = g.max === 1, fs = document.createElement('fieldset'); fs.className = 'k-opt';
			fs.innerHTML = '<legend>' + esc(g.name) + ' <small>' + (g.min && g.min === g.max ? 'choose ' + g.min : (g.max ? 'up to ' + g.max : 'optional')) + '</small></legend>';
			g.choices.forEach(function (ch, ci) {
				var l = document.createElement('label');
				l.innerHTML = '<input type="' + (single ? 'radio' : 'checkbox') + '" name="g' + gi + '" value="' + ci + '"><span>' + esc(ch.name) + '</span>' + (ch.price_pence ? '<small>+' + money(ch.price_pence) + '</small>' : '');
				fs.appendChild(l);
			});
			box.appendChild(fs);
		});
		$('[data-dish-err]').hidden = true;
		dishBtn(); dish.hidden = false; $('.k-sheet-in', dish).scrollTop = 0;
	});
	dish.addEventListener('change', dishBtn);
	$$('[data-q]', dish).forEach(function (b) { b.addEventListener('click', function () { qty = Math.max(1, Math.min(30, qty + +b.getAttribute('data-q'))); dishBtn(); }); });
	$('[data-dish-close]').addEventListener('click', function () { dish.hidden = true; });
	dish.addEventListener('click', function (e) { if (e.target === dish) { dish.hidden = true; } });
	$('[data-dish-add]').addEventListener('click', function () {
		var opts = [], labels = [], bad = null;
		cur.options.forEach(function (g, gi) {
			var picked = $$('input[name="g' + gi + '"]:checked', dish);
			if (picked.length < g.min || (g.max && picked.length > g.max)) { bad = bad || 'Please choose ' + g.name.toLowerCase() + '.'; }
			picked.forEach(function (p) { opts.push([gi, +p.value]); labels.push(g.choices[+p.value].name); });
		});
		if (bad) { var er = $('[data-dish-err]'); er.textContent = bad; er.hidden = false; return; }
		var unit = dishPrice();
		var same = cart.find(function (l) { return l.id === cur.id && JSON.stringify(l.opts) === JSON.stringify(opts); });
		if (same) { same.qty = Math.min(30, same.qty + qty); } else { cart.push({ id: cur.id, name: cur.name, unit: unit, qty: qty, opts: opts, labels: labels }); }
		dish.hidden = true; render(true);
	});

	// Basket
	function count() { return cart.reduce(function (a, l) { return a + l.qty; }, 0); }
	function total() { return cart.reduce(function (a, l) { return a + l.unit * l.qty; }, 0); }
	function render(bump) {
		var box = $('[data-lines]');
		if (!box) { return; }
		box.innerHTML = cart.length ? '' : '<p class="k-empty">Tap a dish to add it.</p>';
		cart.forEach(function (l, i) {
			var row = document.createElement('div'); row.className = 'k-line';
			row.innerHTML = '<div><b>' + esc(l.name) + '</b>' + (l.labels.length ? '<small>' + esc(l.labels.join(', ')) + '</small>' : '') + '</div>' +
				'<div class="k-qty k-qty-sm"><button type="button" data-dec="' + i + '" aria-label="One fewer">−</button><span>' + l.qty + '</span><button type="button" data-inc="' + i + '" aria-label="One more">+</button></div><span class="k-lp">' + money(l.unit * l.qty) + '</span>';
			box.appendChild(row);
		});
		var n = count(), t = total();
		$('[data-total]').textContent = money(t);
		$('[data-checkout]').disabled = !n;
		$('[data-mbar]').hidden = !n;
		$('[data-mcount]').textContent = n + (n === 1 ? ' item' : ' items');
		$('[data-mtotal]').textContent = money(t);
		if (bump) { var bk = $('.k-basket'); bk.classList.remove('bump'); void bk.offsetWidth; bk.classList.add('bump'); }
	}
	root.addEventListener('click', function (e) {
		var inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]');
		if (inc) { var a = cart[+inc.getAttribute('data-inc')]; a.qty = Math.min(30, a.qty + 1); render(); }
		if (dec) { var i = +dec.getAttribute('data-dec'); cart[i].qty--; if (cart[i].qty < 1) { cart.splice(i, 1); } render(); }
	});
	// Narrow screens: the basket slides up from the bottom bar.
	$('[data-mbar]').addEventListener('click', function () { $('.k-basket').classList.toggle('open'); });

	// Checkout
	var check = $('[data-check]'), form = $('[data-check-form]'), payChoice = 'counter';
	$('[data-checkout]').addEventListener('click', function () {
		$('.k-basket').classList.remove('open');
		$('[data-check-count]').textContent = count() + (count() === 1 ? ' item' : ' items');
		$('[data-check-total]').textContent = money(total());
		$('[data-check-err]').hidden = true;
		check.hidden = false;
		setTimeout(function () { $('input[name=name]', form).focus(); }, 50);
	});
	$('[data-check-close]').addEventListener('click', function () { check.hidden = true; });
	$$('[data-pay-btn]').forEach(function (b) { b.addEventListener('click', function () { payChoice = b.getAttribute('data-pay-btn'); }); });
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var err = $('[data-check-err]'), btns = $$('[data-pay-btn]');
		var data = { cart: cart.map(function (l) { return { id: l.id, qty: l.qty, opts: l.opts }; }), dine: dine, pay: payMode === 'either' ? payChoice : (payMode === 'card' ? 'card' : 'counter') };
		new FormData(form).forEach(function (v, k) { data[k] = v; });
		btns.forEach(function (b) { b.disabled = true; });
		err.hidden = true;
		fetch(root.getAttribute('data-post'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(data) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (!res.ok) { throw new Error(res.j.errors ? Object.values(res.j.errors)[0][0] : (res.j.message || 'Something went wrong.')); }
				if (res.j.redirect) { location.href = res.j.redirect; return; }
				finished(res.j);
			})
			.catch(function (x) { err.textContent = x.message || 'Something went wrong. Please try again, or order at the counter.'; err.hidden = false; })
			.then(function () { btns.forEach(function (b) { b.disabled = false; }); });
	});

	var doneTick = null;
	function finished(o) {
		$('[data-done-name]').textContent = o.name ? ', ' + o.name : '';
		$('[data-done-num]').textContent = o.number;
		$('[data-done-msg]').textContent = 'Please pay ' + o.total + ' at the counter. We’ll call your number when your order is ready.';
		show('done');
		cart = []; render();
		var n = 20;
		$('[data-done-count]').textContent = 'This screen resets in ' + n + ' seconds';
		doneTick = setInterval(function () { n--; $('[data-done-count]').textContent = 'This screen resets in ' + n + ' seconds'; if (n <= 0) { reset(); } }, 1000);
		clearTimeout(idleT);
	}

	// Idle: ask, then start again
	var idleT = null, idleTick = null, idleBox = $('[data-idle-box]');
	function poke() {
		clearTimeout(idleT);
		if ($('.k-screen.on').getAttribute('data-screen') === 'attract' || $('.k-screen.on').getAttribute('data-screen') === 'done') { return; }
		idleT = setTimeout(function () {
			var n = 15; $('[data-idle-n]').textContent = n; idleBox.hidden = false;
			idleTick = setInterval(function () { n--; $('[data-idle-n]').textContent = n; if (n <= 0) { clearInterval(idleTick); reset(); } }, 1000);
		}, idleSecs * 1000);
	}
	$('[data-idle-stay]').addEventListener('click', function () { clearInterval(idleTick); idleBox.hidden = true; poke(); });
	['pointerdown', 'keydown', 'scroll'].forEach(function (ev) { root.addEventListener(ev, function (e) { if (!idleBox.hidden && !e.target.closest('[data-idle-stay]')) { return; } poke(); }, { passive: true, capture: true }); });
	render();
})();
