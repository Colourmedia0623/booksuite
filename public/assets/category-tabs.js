/*
 * A chip for each category: on the menu page, the takeaway page and in the shop, each menu's sections
 * (Starters, Mains… or Cheese, Wine, Hampers…) get a row of chips that stays at the top while the list scrolls.
 * Tapping a chip scrolls to that section, with the whole list still there; as the customer scrolls, the chip for
 * the section in view lights up and slides into sight. The row swipes sideways, with a fade where there's more,
 * and arrows on a computer.
 */
(function () {
	'use strict';
	var lock = 0; // while we scroll to a chip's section, the spy waits

	function stickyTop() {
		var t = document.querySelector('.menucard .pm-tabs, .menucard .menu-tabs');
		return t && t.offsetParent ? t.offsetHeight : 0;
	}
	function tabsHeight() { document.documentElement.style.setProperty('--pm-tabs-h', stickyTop() + 'px'); }

	function edges(row, wrap) {
		var max = row.scrollWidth - row.clientWidth;
		wrap.classList.toggle('more-l', row.scrollLeft > 4);
		wrap.classList.toggle('more-r', row.scrollLeft < max - 4);
	}
	function setOn(menu, i) {
		var row = menu.querySelector('.pm-cats-row'); if (!row) { return; }
		var on = null;
		row.querySelectorAll('[data-cat]').forEach(function (b) {
			var yes = b.getAttribute('data-cat') === String(i);
			b.classList.toggle('on', yes); b.setAttribute('aria-current', yes ? 'true' : 'false');
			if (yes) { on = b; }
		});
		if (on) {
			var l = on.offsetLeft - row.offsetLeft, r = l + on.offsetWidth;
			if (l < row.scrollLeft + 24 || r > row.scrollLeft + row.clientWidth - 24) {
				row.scrollTo({ left: Math.max(0, l - (row.clientWidth - on.offsetWidth) / 2), behavior: 'smooth' });
			}
		}
	}
	function offset(menu) { var w = menu.querySelector('.pm-cats'); return stickyTop() + (w ? w.offsetHeight : 0) + 12; }

	function spy() {
		if (Date.now() < lock) { return; }
		document.querySelectorAll('[data-menu-id]').forEach(function (menu) {
			if (!menu.offsetParent || !menu.querySelector('.pm-cats')) { return; }
			var line = offset(menu) + 8, cur = null;
			menu.querySelectorAll('.pm-sec').forEach(function (s, i) {
				var b = menu.querySelector('[data-cat="' + i + '"]');
				if (b) { b.hidden = s.hidden || !s.offsetParent; }
				if (s.hidden || !s.offsetParent) { return; }
				if (cur === null || s.getBoundingClientRect().top <= line) { cur = i; }
			});
			if (cur !== null) { setOn(menu, cur); }
		});
	}

	document.querySelectorAll('[data-menu-id]').forEach(function (menu) {
		var secs = menu.querySelectorAll('.pm-sec');
		if (secs.length < 2) { return; }
		var wrap = document.createElement('div'); wrap.className = 'pm-cats';
		var row = document.createElement('div'); row.className = 'pm-cats-row'; row.setAttribute('aria-label', 'Jump to a category');
		var prev = document.createElement('button'); prev.type = 'button'; prev.className = 'pm-cats-arrow pm-cats-prev'; prev.setAttribute('aria-label', 'Earlier categories'); prev.textContent = '‹';
		var next = document.createElement('button'); next.type = 'button'; next.className = 'pm-cats-arrow pm-cats-next'; next.setAttribute('aria-label', 'More categories'); next.textContent = '›';
		secs.forEach(function (s, i) {
			var h = s.querySelector('h2'), b = document.createElement('button');
			b.type = 'button'; b.setAttribute('data-cat', String(i)); b.textContent = h ? h.textContent.trim() : 'More';
			row.appendChild(b);
		});
		wrap.appendChild(prev); wrap.appendChild(row); wrap.appendChild(next);
		menu.insertBefore(wrap, menu.firstChild);
		row.addEventListener('click', function (e) {
			var b = e.target.closest('[data-cat]'); if (!b) { return; }
			var s = secs[+b.getAttribute('data-cat')]; if (!s) { return; }
			setOn(menu, b.getAttribute('data-cat'));
			lock = Date.now() + 900;
			window.scrollTo({ top: s.getBoundingClientRect().top + window.pageYOffset - offset(menu), behavior: 'smooth' });
		});
		prev.addEventListener('click', function () { row.scrollBy({ left: -row.clientWidth * 0.7, behavior: 'smooth' }); });
		next.addEventListener('click', function () { row.scrollBy({ left: row.clientWidth * 0.7, behavior: 'smooth' }); });
		row.addEventListener('scroll', function () { edges(row, wrap); }, { passive: true });
		window.addEventListener('resize', function () { edges(row, wrap); });
		edges(row, wrap);
		setOn(menu, 0);
	});

	var ticking = false;
	window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(function () { ticking = false; spy(); }); } }, { passive: true });
	tabsHeight();
	window.addEventListener('resize', function () { tabsHeight(); spy(); });
	// Menu tabs, diet filters and the basket show and hide sections: catch up after each click.
	document.addEventListener('click', function () { setTimeout(function () { tabsHeight(); spy(); document.querySelectorAll('.pm-cats').forEach(function (w) { var r = w.querySelector('.pm-cats-row'); if (r) { edges(r, w); } }); }, 60); });
	document.addEventListener('change', function () { setTimeout(spy, 60); });
	// Every section showing (the chips no longer hide any), and the first chip lit.
	window.BSCats = { reset: function () { document.querySelectorAll('[data-menu-id] .pm-sec[data-cat-off]').forEach(function (s) { s.removeAttribute('data-cat-off'); s.hidden = false; }); setTimeout(spy, 60); } };
})();
