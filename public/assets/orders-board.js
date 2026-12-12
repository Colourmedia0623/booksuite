/* Live orders board: polls every 8 seconds, beeps on new orders, one tap to move an order along. */
(function () {
	var board = document.querySelector('[data-oboard]');
	if (!board) { return; }
	var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content, seen = null, audio = null, failed = 0;
	var next = { new: ['preparing', 'Start'], preparing: ['ready', 'Ready'], ready: ['done', 'Done'] };
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function beep() {
		try {
			audio = audio || new (window.AudioContext || window.webkitAudioContext)();
			[0, 0.25].forEach(function (t) {
				var o = audio.createOscillator(), g = audio.createGain();
				o.frequency.value = 880; o.connect(g); g.connect(audio.destination);
				g.gain.setValueAtTime(0.2, audio.currentTime + t); g.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + t + 0.2);
				o.start(audio.currentTime + t); o.stop(audio.currentTime + t + 0.22);
			});
		} catch (e) {}
	}
	document.addEventListener('click', function () { if (!audio) { try { audio = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {} } }, { once: true });
	function card(o, now) {
		var mins = o.placed ? Math.max(0, Math.floor((now - o.placed) / 60)) : 0;
		var el = document.createElement('div');
		el.className = 'ocard' + (o.status === 'new' && mins >= 5 ? ' late' : '') + (o.status === 'preparing' && mins >= 25 ? ' late' : '');
		var items = o.items.map(function (i) {
			return '<li><b>' + i.qty + '×</b> ' + esc(i.name) + (i.options && i.options.length ? '<small>' + esc(i.options.join(', ')) + '</small>' : '') + (i.notes ? '<small class="onote">“' + esc(i.notes) + '”</small>' : '') + '</li>';
		}).join('');
		el.innerHTML = '<div class="ohead"><b>#' + o.number + '</b><span>' + esc(o.where) + '</span><span class="omins">' + mins + 'm</span></div>' +
			(o.name ? '<div class="owho">' + esc(o.name) + (o.phone ? ' · ' + esc(o.phone) : '') + '</div>' : '') +
			'<ul>' + items + '</ul>' + (o.notes ? '<p class="onote">' + esc(o.notes) + '</p>' : '') +
			'<div class="ofoot"><span>' + esc(o.total) + (o.paid ? ' · paid' : ' · <b>to pay</b>') + '</span><span class="oacts"></span></div>';
		var acts = el.querySelector('.oacts');
		if (next[o.status]) {
			var b = document.createElement('button'); b.className = 'btn btn-primary btn-sm'; b.textContent = next[o.status][1];
			if (o.type === 'delivery' && o.status === 'preparing') { b.textContent = 'Out for delivery'; }
			if (o.type === 'delivery' && o.status === 'ready') { b.textContent = 'Delivered'; }
			b.addEventListener('click', function () { setStatus(o.id, next[o.status][0], o.status === 'ready' && !o.paid); });
			acts.appendChild(b);
		}
		if (o.status === 'new') {
			var c = document.createElement('button'); c.className = 'btn btn-ghost btn-sm'; c.textContent = 'Cancel';
			c.addEventListener('click', function () { if (window.confirm('Cancel order #' + o.number + '?')) { setStatus(o.id, 'cancelled'); } });
			acts.appendChild(c);
		}
		return el;
	}
	function setStatus(id, status, markPaid) {
		var body = new FormData(); body.append('status', status); if (markPaid) { body.append('paid', '1'); }
		fetch(board.getAttribute('data-status').replace('__ID__', id), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: body }).then(load);
	}
	function load() {
		fetch(board.getAttribute('data-feed'), { headers: { Accept: 'application/json' }, cache: 'no-store' })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
			.then(function (j) {
				failed = 0;
				var cols = { new: [], preparing: [], ready: [] }, ids = [];
				j.orders.forEach(function (o) { if (cols[o.status]) { cols[o.status].push(o); } if (o.status === 'new') { ids.push(o.id); } });
				Object.keys(cols).forEach(function (k) {
					var list = board.querySelector('[data-list="' + k + '"]'); list.innerHTML = '';
					cols[k].forEach(function (o) { list.appendChild(card(o, j.now)); });
					if (!cols[k].length) { list.innerHTML = '<p class="muted">None</p>'; }
					board.querySelector('[data-n="' + k + '"]').textContent = cols[k].length || '';
				});
				if (seen && ids.some(function (id) { return seen.indexOf(id) === -1; })) { beep(); }
				seen = ids;
				document.querySelector('[data-ostate]').textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + '. New orders beep (tap the page once to allow sound).';
			})
			.catch(function () { failed++; document.querySelector('[data-ostate]').textContent = 'Can’t reach BookSuite. Retrying…'; });
	}
	load();
	setInterval(load, 8000);
	var fs = document.querySelector('[data-fullscreen]');
	fs && fs.addEventListener('click', function () { var el = document.documentElement; (el.requestFullscreen || el.webkitRequestFullscreen || function () {}).call(el); document.body.classList.toggle('kds'); });
})();
