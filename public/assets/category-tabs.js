/*
 * A tab for each category: on the menu page and in the shop, each menu's sections (Breakfast, Lunch… or
 * Cheese, Wine, Hampers…) get a row of tabs: "All" and one per category, showing one list at a time.
 */
(function () {
	'use strict';
	function apply(menu, id) {
		menu.querySelectorAll('.pm-sec').forEach(function (s, i) {
			var off = id !== 'all' && String(i) !== id;
			if (off) { s.setAttribute('data-cat-off', ''); } else { s.removeAttribute('data-cat-off'); }
			s.hidden = off;
		});
		menu.querySelectorAll('[data-cat]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-cat') === id); b.setAttribute('aria-selected', b.getAttribute('data-cat') === id ? 'true' : 'false'); });
	}
	document.querySelectorAll('[data-menu-id]').forEach(function (menu) {
		var secs = menu.querySelectorAll('.pm-sec');
		if (secs.length < 2) { return; }
		var bar = document.createElement('div');
		bar.className = 'pm-cats'; bar.setAttribute('role', 'tablist'); bar.setAttribute('aria-label', 'Categories');
		var html = '<button type="button" role="tab" data-cat="all" class="on">All</button>';
		secs.forEach(function (s, i) { var h = s.querySelector('h2'); html += '<button type="button" role="tab" data-cat="' + i + '">' + (h ? h.textContent.replace(/[<&]/g, '') : 'More') + '</button>'; });
		bar.innerHTML = html;
		menu.insertBefore(bar, menu.firstChild);
		bar.addEventListener('click', function (e) {
			var b = e.target.closest('[data-cat]'); if (!b) { return; }
			apply(menu, b.getAttribute('data-cat'));
			var top = bar.getBoundingClientRect().top + window.pageYOffset - 10;
			if (window.pageYOffset > top) { window.scrollTo({ top: top, behavior: 'smooth' }); }
		});
	});
	window.BSCats = { reset: function () { document.querySelectorAll('[data-menu-id]').forEach(function (m) { if (m.querySelector('.pm-cats')) { apply(m, 'all'); } }); } };
})();
