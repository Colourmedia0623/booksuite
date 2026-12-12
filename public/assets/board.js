/* BookSuite menu board screen: scale to the TV, fit the menu, rotate promos, refresh when the menu changes. */
(function () {
	var b = document.querySelector('[data-board]');
	if (!b) { return; }
	var W = b.offsetWidth, H = b.offsetHeight;
	function scale() {
		var s = Math.min(window.innerWidth / W, window.innerHeight / H);
		b.style.transform = 'translate(-50%, -50%) scale(' + s + ')';
	}
	window.addEventListener('resize', scale);
	scale();

	// Fit: start large and shrink the type until every column fits on the screen.
	var box = b.querySelector('[data-fit]');
	function fit() {
		if (!box) { return; }
		var fs = 1.35;
		b.style.setProperty('--fs', fs);
		var guard = 0;
		while ((box.scrollWidth > box.clientWidth + 2 || box.scrollHeight > box.clientHeight + 2) && fs > 0.42 && guard++ < 60) {
			fs -= 0.025; b.style.setProperty('--fs', fs.toFixed(3));
		}
	}
	if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); } else { fit(); }
	Array.prototype.forEach.call(b.querySelectorAll('img'), function (im) { if (!im.complete) { im.addEventListener('load', fit); } });
	fit();

	// Promo slides
	var slides = b.querySelectorAll('.mb-slide'), si = 0;
	if (slides.length > 1) {
		setInterval(function () { slides[si].classList.remove('on'); si = (si + 1) % slides.length; slides[si].classList.add('on'); }, (+b.getAttribute('data-rotate') || 8) * 1000);
	}

	// Clock
	var clock = b.querySelector('[data-clock]');
	if (clock) { var tick = function () { var d = new Date(); clock.textContent = ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }; tick(); setInterval(tick, 10000); }

	// Reload when the board or the menu changes (sold out, new prices).
	var v = b.getAttribute('data-v'), ping = b.getAttribute('data-ping');
	setInterval(function () {
		fetch(ping, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then(function (r) { return r.json(); })
			.then(function (j) { if (j.v && j.v !== v) { location.reload(); } }).catch(function () {});
	}, 30000);
	// A fresh page every few hours keeps long-running TV browsers healthy, but only when the
	// internet is there: if it's down, keep showing the menu and try again in ten minutes.
	function freshen() {
		fetch(ping, { headers: { Accept: 'application/json' }, cache: 'no-store' })
			.then(function (r) { if (r.ok) { location.reload(); } else { throw new Error(); } })
			.catch(function () { setTimeout(freshen, 600000); });
	}
	setTimeout(freshen, 4 * 3600 * 1000);
	if ('wakeLock' in navigator) { navigator.wakeLock.request('screen').catch(function () {}); }
	// Keep a copy of this screen so it still shows after a restart with the internet down.
	if ('serviceWorker' in navigator && location.protocol === 'https:') { navigator.serviceWorker.register('/sw.js').catch(function () {}); }
	document.addEventListener('dblclick', function () { if (!document.fullscreenElement && document.documentElement.requestFullscreen) { document.documentElement.requestFullscreen().catch(function () {}); } });
})();
