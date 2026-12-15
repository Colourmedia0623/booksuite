/* Kitchen screen: polls the tickets the till has sent, ticks dishes off, Done bumps a ticket, recall brings it back. */
(function () {
	var box = document.querySelector('[data-kds]');
	if (!box) { return; }
	var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content, audio = null, seen = null, failed = 0, data = null, base = 0;
	var $ = function (s) { return box.querySelector(s); };
	var KEY = 'bsKdsTicks';
	function ticks() { try { return JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { return {}; } }
	function saveTicks(t) { try { localStorage.setItem(KEY, JSON.stringify(t)); } catch (e) { /* private mode */ } }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function beep() {
		if (!audio) { return; }
		try {
			[0, 0.25].forEach(function (t) {
				var o = audio.createOscillator(), g = audio.createGain();
				o.frequency.value = 988; o.connect(g); g.connect(audio.destination);
				g.gain.setValueAtTime(0.25, audio.currentTime + t); g.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + t + 0.18);
				o.start(audio.currentTime + t); o.stop(audio.currentTime + t + 0.2);
			});
		} catch (e) { /* no sound */ }
	}
	document.addEventListener('click', function () { if (!audio) { try { audio = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { /* no sound */ } } }, { once: true });
	function mins(sec) { var m = Math.floor(sec / 60); return m < 1 ? 'now' : m + ' min'; }
	function render() {
		if (!data) { return; }
		var t = ticks(), extra = Math.floor((Date.now() - base) / 1000), html = '';
		data.open.forEach(function (k) {
			var age = k.age + extra, cls = k.void ? ' void' : (age >= 1200 ? ' late' : (age >= 600 ? ' warn' : ''));
			html += '<article class="kds-t' + cls + '" data-id="' + k.id + '"><header><b>' + esc(k.label.replace(/ · (Starters|Mains|Desserts|Drinks|Food)( ·|$)/, '$2')) + '</b><span class="kds-age">' + mins(age) + '</span></header>';
			html += '<div class="kds-c">' + esc(k.void ? 'Take off' : k.courseName) + ' · ' + esc(k.time) + '</div><ul>';
			k.lines.forEach(function (l, i) {
				var on = t[k.id] && t[k.id].indexOf(i) > -1;
				html += '<li class="' + (on ? 'tick' : '') + '" data-line="' + i + '"><span class="q">' + l.qty + '</span><span class="n">' + esc(l.name) + (l.seat ? ' <small>seat ' + esc(l.seat) + '</small>' : '');
				if (l.options && l.options.length) { html += '<em>' + esc(l.options.join(', ')) + '</em>'; }
				if (l.notes) { html += '<em class="note">“' + esc(l.notes) + '”</em>'; }
				html += '</span></li>';
			});
			html += '</ul><button type="button" class="kds-done" data-done>' + (k.void ? 'Seen' : 'Done') + '</button></article>';
		});
		$('[data-kds-open]').innerHTML = html;
		$('[data-kds-empty]').hidden = data.open.length > 0;
		var tot = $('[data-kds-totals]');
		tot.hidden = data.totals.length < 1;
		tot.innerHTML = '<span class="muted">To make:</span> ' + data.totals.slice(0, 14).map(function (x) { return '<span class="kds-tot"><b>' + x.qty + '</b> ' + esc(x.name) + '</span>'; }).join('');
		var rc = $('[data-kds-recall]');
		rc.hidden = data.done.length < 1;
		$('[data-kds-done]').innerHTML = data.done.map(function (k) { return '<button type="button" class="kds-rc" data-undo="' + k.id + '">' + esc(k.label.split(' · ')[0]) + ' · ' + esc(k.courseName) + '</button>'; }).join('');
	}
	function load() {
		return fetch(box.getAttribute('data-feed'), { headers: { Accept: 'application/json' }, cache: 'no-store' })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
			.then(function (d) {
				var ids = d.open.map(function (k) { return k.id; });
				if (seen && ids.some(function (id) { return seen.indexOf(id) < 0; })) { beep(); }
				seen = ids; data = d; base = Date.now(); failed = 0;
				// Forget ticks for tickets no longer on screen.
				var t = ticks(), keep = {}; ids.forEach(function (id) { if (t[id]) { keep[id] = t[id]; } }); saveTicks(keep);
				render();
				$('[data-kds-state]').textContent = 'Updated ' + new Date().toTimeString().slice(0, 5) + '. Checks every 5 seconds.';
			})
			.catch(function () { failed++; $('[data-kds-state]').textContent = 'Can’t reach BookSuite' + (failed > 1 ? ' (tried ' + failed + ' times)' : '') + '. Still trying. Check the internet connection.'; });
	}
	function post(kind, id) {
		return fetch(box.getAttribute('data-' + kind + '-url').replace('__ID__', id), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } })
			.then(load, function (e) {
				var msg = 'That didn’t save' + (String(e.message) === '419' ? ' because the page has been open a long time. Refresh the page and try again.' : '. Check the internet connection and try again.');
				load().then(function () { $('[data-kds-state]').textContent = msg; });
			});
	}
	box.addEventListener('click', function (e) {
		var u = e.target.closest('[data-undo]');
		if (u) { post('undo', u.getAttribute('data-undo')); return; }
		var art = e.target.closest('.kds-t');
		if (!art) { return; }
		var id = art.getAttribute('data-id');
		if (e.target.closest('[data-done]')) {
			art.classList.add('going');
			data.open = data.open.filter(function (k) { return String(k.id) !== id; });
			setTimeout(render, 150);
			post('done', id);
			return;
		}
		var li = e.target.closest('li[data-line]');
		if (li) {
			var t = ticks(), n = +li.getAttribute('data-line'), a = t[id] || [];
			a = a.indexOf(n) > -1 ? a.filter(function (x) { return x !== n; }) : a.concat([n]);
			t[id] = a; saveTicks(t); li.classList.toggle('tick');
		}
	});
	var fs = document.querySelector('[data-kds-fs]');
	if (fs) {
		fs.addEventListener('click', function () {
			var on = !document.body.classList.contains('kds-fs');
			document.body.classList.toggle('kds-fs', on);
			var el = document.documentElement;
			if (on && !document.fullscreenElement && el.requestFullscreen) { el.requestFullscreen().catch(function () {}); }
			if (!on && document.fullscreenElement && document.exitFullscreen) { document.exitFullscreen().catch(function () {}); }
		});
		document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) { document.body.classList.remove('kds-fs'); } });
	}
	load();
	setInterval(load, 5000);
	setInterval(render, 30000);
})();
