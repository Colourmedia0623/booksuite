/* BookSuite ordering: basket, options, checkout. Prices shown here are a guide; the server works out the real total. */
(function () {
	var root = document.querySelector('[data-order]');
	if (!root) { return; }
	var key = root.getAttribute('data-key'), cart = [];
	try { cart = JSON.parse(sessionStorage.getItem(key) || '[]') || []; } catch (e) { cart = []; }
	function save() { try { sessionStorage.setItem(key, JSON.stringify(cart)); } catch (e) {} }
	function money(p) { return '£' + (p / 100).toFixed(2).replace(/\.00$/, ''); }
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
			item.options.forEach(function (grp, gi) {
				var single = grp.max === 1;
				var fs = document.createElement('fieldset'); fs.className = 'optgroup';
				fs.innerHTML = '<legend>' + esc(grp.name) + ' <small>' + (grp.min && grp.min === grp.max ? 'choose ' + grp.min : (grp.max ? 'up to ' + grp.max : 'optional')) + '</small></legend>';
				grp.choices.forEach(function (c, ci) {
					var l = document.createElement('label'); l.className = 'check';
					l.innerHTML = '<input type="' + (single ? 'radio' : 'checkbox') + '" name="g' + gi + '" value="' + ci + '"> <span>' + esc(c.name) + (c.price_pence ? ' <small>+' + money(c.price_pence) + '</small>' : '') + '</span>';
					fs.appendChild(l);
				});
				g.appendChild(fs);
			});
			$('[data-opt-form]').reset(); $('[data-opt-err]').hidden = true;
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
		btn.disabled = true; err.hidden = true;
		fetch(root.getAttribute('data-post'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(data) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (res.ok && res.j.redirect) { cart = []; save(); location.href = res.j.redirect; return; }
				var msg = res.j.errors ? Object.values(res.j.errors)[0][0] : (res.j.message || 'Something went wrong. Please try again.');
				err.textContent = msg; err.hidden = false; btn.disabled = false;
			})
			.catch(function () { err.textContent = 'No connection. Please try again.'; err.hidden = false; btn.disabled = false; });
	});
	render();
})();
