/* BookSuite app: calendar drawers, live refresh, floor plan (live + editor). No build step. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var csrf = ($('meta[name="csrf-token"]') || {}).content;

	// "Are you sure?" forms.
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (f.matches && f.matches('form[data-confirm]') && !window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
	}, true);

	// Copy buttons.
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-copy]');
		if (!b) { return; }
		var done = function () { var t = b.textContent; b.textContent = 'Copied'; setTimeout(function () { b.textContent = t; }, 1500); };
		if (navigator.clipboard) { navigator.clipboard.writeText(b.getAttribute('data-copy')).then(done, function () {}); }
	});

	// Date picker jumps to that day.
	$$('[data-jump]').forEach(function (i) {
		i.addEventListener('change', function () {
			var u = new URL(location.href); u.searchParams.set('day', i.value); location.href = u.toString();
		});
	});

	function openDrawer(id) {
		var d = document.getElementById(id), bg = $('[data-drawer-bg]');
		if (!d) { return; }
		$$('[data-drawer]').forEach(function (x) { x.classList.toggle('open', x === d); });
		if (bg) { bg.classList.add('open'); }
		var first = d.querySelector('input:not([type=hidden]):not([type=radio]), select, button');
		setTimeout(function () { if (first) { first.focus(); } }, 50);
	}
	function closeDrawers() {
		$$('[data-drawer]').forEach(function (x) { x.classList.remove('open'); });
		var bg = $('[data-drawer-bg]'); if (bg) { bg.classList.remove('open'); }
	}
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-close]') || e.target.matches('[data-drawer-bg]')) { closeDrawers(); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDrawers(); } });

	var BookSuite = window.BookSuite = {};

	/* ---------- Calendar ---------- */
	BookSuite.diary = function (opt) {
		var form = $('[data-add-form]');
		var stamp = null;

		$$('[data-open="add"]').forEach(function (b) {
			b.addEventListener('click', function () {
				var src = b.getAttribute('data-source') || 'phone';
				var radio = form.querySelector('input[name=source][value="' + src + '"]');
				if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); }
				openDrawer('drawer-add');
				loadSlots();
			});
		});
		if (opt.openAdd) { openDrawer('drawer-add'); }

		// Party size buttons mirror the number box.
		var partyBox = form.querySelector('input[name=party]');
		$$('[data-party] button', form).forEach(function (b) {
			b.addEventListener('click', function () {
				partyBox.value = b.getAttribute('data-n');
				$$('[data-party] button', form).forEach(function (x) { x.classList.toggle('on', x === b); });
				loadSlots();
			});
		});
		partyBox.addEventListener('change', function () {
			$$('[data-party] button', form).forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-n') === partyBox.value); });
			loadSlots();
		});
		form.addEventListener('change', function (e) {
			if (e.target.name === 'source' && e.target.value === 'block') { showBlock(true); return; }
			if (e.target.name === 'source') { $('[data-when]', form).hidden = e.target.value === 'walkin'; }
			if (e.target.name === 'date') { loadSlots(); }
		});
		var slotBox = $('[data-slots]', form), timeBox = form.querySelector('input[name=time]'), seq = 0;
		function loadSlots() {
			var n = ++seq;
			slotBox.innerHTML = '<span class="muted">Checking…</span>';
			fetch(form.getAttribute('data-avail') + '?date=' + form.date.value + '&party=' + partyBox.value, { headers: { Accept: 'application/json' } })
				.then(function (r) { return r.json(); })
				.then(function (d) {
					if (n !== seq) { return; }
					slotBox.innerHTML = '';
					(d.slots || []).forEach(function (s) {
						var b = document.createElement('button');
						b.type = 'button'; b.className = 'slot' + (timeBox.value === s.time ? ' on' : ''); b.textContent = s.time; b.disabled = !s.ok;
						b.addEventListener('click', function () { timeBox.value = s.time; $$('.slot', slotBox).forEach(function (x) { x.classList.toggle('on', x === b); }); });
						slotBox.appendChild(b);
					});
					if (!d.slots || !d.slots.length) { slotBox.innerHTML = '<span class="muted">' + (d.message || 'No service times this day. You can still type a time.') + '</span>'; }
				});
		}

		if (opt.openAdd) { loadSlots(); }

		// Turn timers on seated tables: "seated 45m", red once past the booked end.
		var t0 = Date.now(), wall0 = Date.parse(String(opt.now || '').replace(' ', 'T') + 'Z');
		function wallNow() { return wall0 + (Date.now() - t0); }
		function wallMs(v) { return Date.parse(String(v).replace(' ', 'T') + 'Z'); }
		function fmtMins(m) { return m >= 60 ? Math.floor(m / 60) + 'h ' + ('0' + (m % 60)).slice(-2) + 'm' : m + 'm'; }
		function tickTimers() {
			if (isNaN(wall0)) { return; }
			$$('[data-seated]').forEach(function (el) {
				var mins = Math.max(0, Math.floor((wallNow() - wallMs(el.getAttribute('data-seated'))) / 60000));
				var over = Math.floor((wallNow() - wallMs(el.getAttribute('data-ends'))) / 60000);
				var t = el.querySelector('[data-timer]');
				if (t) { t.textContent = 'seated ' + fmtMins(mins) + (over > 0 ? ', ' + fmtMins(over) + ' over' : ''); }
				el.classList.toggle(el.classList.contains('bk') ? 'bk-over' : 'over', over > 0);
			});
		}
		tickTimers();
		setInterval(tickTimers, 30000);

		// Drag a booking along its row (new time) or onto another row (new table).
		function toast(msg, actions) {
			var old = $('.toast'); if (old) { old.remove(); }
			var t = document.createElement('div'); t.className = 'toast';
			var p = document.createElement('span'); p.textContent = msg; t.appendChild(p);
			(actions || []).forEach(function (a) {
				var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm ' + (a.cls || 'btn-ghost'); b.textContent = a.label;
				b.addEventListener('click', function () { t.remove(); a.run(); }); t.appendChild(b);
			});
			document.body.appendChild(t);
			if (!actions || !actions.length) { setTimeout(function () { t.remove(); }, 4000); }
		}
		var drag = null, justDragged = false;
		document.addEventListener('click', function (e) {
			if (justDragged) { e.stopImmediatePropagation(); e.preventDefault(); justDragged = false; }
		}, true);
		$$('[data-drag]').forEach(function (el) {
			el.addEventListener('pointerdown', function (e) {
				if (e.button !== 0) { return; }
				var lane = el.closest('[data-lane]');
				if (!lane) { return; }
				drag = { el: el, lane: lane, x: e.clientX, y: e.clientY, moving: false, target: lane, start: +el.getAttribute('data-start'), newStart: +el.getAttribute('data-start') };
			});
		});
		document.addEventListener('pointermove', function (e) {
			if (!drag) { return; }
			var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
			if (!drag.moving) {
				if (Math.abs(dx) < 6 && Math.abs(dy) < 6) { return; }
				drag.moving = true;
				drag.el.classList.add('dragging');
				drag.tip = document.createElement('span'); drag.tip.className = 'drag-tip'; drag.el.appendChild(drag.tip);
			}
			e.preventDefault();
			var rect = drag.lane.getBoundingClientRect();
			var from = +drag.lane.getAttribute('data-from'), to = +drag.lane.getAttribute('data-to');
			var shift = Math.round(dx / rect.width * (to - from) / 15) * 15;
			drag.newStart = Math.max(0, Math.min(24 * 60 - 15, drag.start + shift));
			var px = (drag.newStart - drag.start) / (to - from) * rect.width;
			var under = document.elementFromPoint(e.clientX, e.clientY);
			var lane = under && under.closest('[data-lane]');
			if (lane) { drag.target = lane; }
			$$('.tl-lane.drop').forEach(function (l) { l.classList.remove('drop'); });
			drag.target.classList.add('drop');
			var dy2 = drag.target.getBoundingClientRect().top - drag.lane.getBoundingClientRect().top;
			drag.el.style.transform = 'translate(' + px + 'px,' + dy2 + 'px)';
			var name = drag.target.closest('.tl-row').querySelector('.tl-label b').textContent;
			drag.tip.textContent = ('0' + Math.floor(drag.newStart / 60)).slice(-2) + ':' + ('0' + drag.newStart % 60).slice(-2) + ' · ' + name;
		});
		document.addEventListener('pointerup', function () {
			if (!drag) { return; }
			var d = drag; drag = null;
			if (!d.moving) { return; }
			justDragged = true; setTimeout(function () { justDragged = false; }, 300);
			$$('.tl-lane.drop').forEach(function (l) { l.classList.remove('drop'); });
			if (d.newStart === d.start && d.target === d.lane) { reset(); return; }
			function reset() { d.el.style.transform = ''; d.el.classList.remove('dragging'); if (d.tip) { d.tip.remove(); } }
			var time = ('0' + Math.floor(d.newStart / 60)).slice(-2) + ':' + ('0' + d.newStart % 60).slice(-2);
			function send(force) {
				var body = new FormData();
				body.append('date', d.el.getAttribute('data-day')); body.append('time', time); body.append('table_id', d.target.getAttribute('data-lane'));
				if (force) { body.append('force', '1'); }
				fetch(opt.moveUrl.replace('__ID__', d.el.getAttribute('data-booking')), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: body })
					.then(function (r) { return r.json().then(function (j) { return { status: r.status, j: j }; }); })
					.then(function (res) {
						if (res.status === 200) { toast(res.j.message); setTimeout(function () { location.reload(); }, 500); return; }
						if (res.status === 409) {
							toast(res.j.clash, [{ label: 'Move anyway', cls: 'btn-primary', run: function () { send(true); } }, { label: 'Undo', run: reset }]);
							return;
						}
						reset(); toast(res.j.error || res.j.message || 'Could not move that booking.');
					})
					.catch(function () { reset(); toast('Could not move that booking. Check your connection.'); });
			}
			send(false);
		});

		// Click an empty spot on a table's timeline row to book that table at that time.
		$$('[data-lane]').forEach(function (lane) {
			lane.addEventListener('click', function (e) {
				if (e.target.closest('[data-booking]')) { return; }
				var rect = lane.getBoundingClientRect();
				var from = +lane.getAttribute('data-from'), to = +lane.getAttribute('data-to');
				var m = from + (e.clientX - rect.left) / rect.width * (to - from);
				m = Math.max(from, Math.floor(m / 15) * 15) % 1440;
				var hhmm = ('0' + Math.floor(m / 60)).slice(-2) + ':' + ('0' + (m % 60)).slice(-2);
				var radio = form.querySelector('input[name=source][value="phone"]');
				if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); }
				timeBox.value = hhmm;
				var sel = form.querySelector('select[name=table_id]');
				if (sel) { sel.value = lane.getAttribute('data-lane'); }
				var min = +lane.getAttribute('data-min') || 1, max = +lane.getAttribute('data-max') || 99, p = +partyBox.value || 2;
				if (p < min || p > max) { partyBox.value = Math.min(max, Math.max(min, 2)); partyBox.dispatchEvent(new Event('change', { bubbles: true })); }
				openDrawer('drawer-add');
				loadSlots();
			});
		});

		// Booking details drawer.
		document.addEventListener('click', function (e) {
			if (e.target.closest('[data-stop]')) { return; }
			var el = e.target.closest('[data-booking]');
			if (!el) { return; }
			var body = $('[data-booking-body]');
			body.innerHTML = '<p class="muted">Loading…</p>';
			openDrawer('drawer-booking');
			fetch(opt.showUrl.replace('__ID__', el.getAttribute('data-booking')), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
				.then(function (r) { return r.text(); })
				.then(function (html) { body.innerHTML = html; });
		});

		if (opt.openId) {
			var tmp = document.createElement('span'); tmp.setAttribute('data-booking', opt.openId); document.body.appendChild(tmp); tmp.click(); tmp.remove();
		}

		// Live refresh: reload when bookings change (unless a drawer is open).
		setInterval(function () {
			if ($('[data-drawer].open') || document.hidden) { return; }
			fetch(opt.feedUrl, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
				if (stamp === null) { stamp = d.stamp; return; }
				if (d.stamp !== stamp) { location.reload(); }
			}).catch(function () {});
		}, 20000);
	};

	/* ---------- Live floor plan ---------- */
	/* Chairs round a table, as on the wedding floor plan: n seats placed for the table's shape. */
	BookSuite.tableChairs = function (shape, w, h, n) {
		var D = 14, G = 5, out = [], i;
		n = Math.max(0, Math.min(40, n | 0));
		if (!n) { return out; }
		if (shape === 'round' || shape === 'oval') {
			var rx = w / 2 + G + D / 2, ry = h / 2 + G + D / 2;
			for (i = 0; i < n; i++) { var a = -Math.PI / 2 + i * 2 * Math.PI / n; out.push([w / 2 + rx * Math.cos(a), h / 2 + ry * Math.sin(a)]); }
			return out;
		}
		var along = function (count, len, fixed, horiz, from) {
			for (var k = 0; k < count; k++) { var p = from + len * (k + 1) / (count + 1); out.push(horiz ? [p, fixed] : [fixed, p]); }
		};
		var top = -G - D / 2, bot = h + G + D / 2, left = -G - D / 2, right = w + G + D / 2;
		if (shape === 'booth') { along(n, w, bot, true, 0); return out; }
		if (Math.abs(w - h) < 12 && n <= 4) {
			var sides = [[w / 2, bot], [w / 2, top], [left, h / 2], [right, h / 2]];
			if (n === 2) { sides = [[w / 2, top], [w / 2, bot]]; }
			return sides.slice(0, n);
		}
		var wide = w >= h, ends = n % 2 && n > 1 ? 1 : 0, perSide = Math.floor((n - ends) / 2), extra = (n - ends) - perSide * 2;
		if (wide) { along(perSide + extra, w, top, true, 0); along(perSide, w, bot, true, 0); if (ends) { out.push([right, h / 2]); } }
		else { along(perSide + extra, h, left, false, 0); along(perSide, h, right, false, 0); if (ends) { out.push([w / 2, bot]); } }
		return out;
	};
	BookSuite.drawChairs = function (el, shape, w, h, n, full) {
		var box = el.querySelector('.chairs');
		if (!box) { box = document.createElement('i'); box.className = 'chairs'; box.setAttribute('aria-hidden', 'true'); el.insertBefore(box, el.firstChild); }
		box.innerHTML = '';
		BookSuite.tableChairs(shape, w, h, n).forEach(function (c, k) {
			var s = document.createElement('i'); s.className = 'ch' + (k < (full || 0) ? ' full' : '');
			s.style.left = (c[0] - 7) + 'px'; s.style.top = (c[1] - 7) + 'px'; box.appendChild(s);
		});
	};
	/* The live floor fits the screen: each room scales down to the space it has. */
	function fitRooms() {
		$$('.room.live').forEach(function (r) {
			var c = r.querySelector('.room-canvas'); if (!c) { return; }
			var w = parseInt(c.getAttribute('data-w'), 10) || c.offsetWidth, room = r.clientWidth - 44;
			c.style.zoom = Math.min(1, Math.max(.45, room / w));
		});
	}

	BookSuite.floorLive = function (opt) {
		$$('.room.live [data-table]').forEach(function (el) {
			BookSuite.drawChairs(el, el.getAttribute('data-shape'), +el.getAttribute('data-w'), +el.getAttribute('data-h'), +el.getAttribute('data-max'), 0);
		});
		fitRooms(); window.addEventListener('resize', fitRooms);
		function paint() {
			fetch(opt.feedUrl, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
				var now = d.now.slice(11);
				var byTable = {};
				d.bookings.forEach(function (b) {
					if (!b.table || ['cancelled', 'no_show', 'expired', 'completed'].indexOf(b.status) > -1) { return; }
					(b.tables && b.tables.length ? b.tables : [b.table]).forEach(function (t) { (byTable[t] = byTable[t] || []).push(b); });
				});
				var sum = { free: 0, later: 0, due: 0, arrived: 0, seated: 0 };
				$$('[data-table]').forEach(function (el) {
					var list = (byTable[el.getAttribute('data-table')] || []).sort(function (a, b) { return a.start < b.start ? -1 : 1; });
					var cur = list.find(function (b) { return b.status === 'seated' || b.status === 'arrived' || (b.start <= now && (b.end > now || b.endsNextDay)); });
					var next = list.find(function (b) { return b.start > now && b !== cur; });
					el.className = el.className.replace(/\bst-\S+/g, '').trim();
					var here = cur && ['seated', 'arrived'].indexOf(cur.status) > -1 ? cur.party : 0;
					$$('.ch', el).forEach(function (ch, k) { ch.classList.toggle('full', k < here); });
					var state = el.querySelector('.tstate'), detail = el.querySelector('.tdetail'), st, label, info;
					var fm = function (m) { return m >= 60 ? Math.floor(m / 60) + 'h ' + ('0' + (m % 60)).slice(-2) + 'm' : m + 'm'; };
					if (cur && cur.status === 'seated') { st = cur.over > 0 ? 'over' : 'seated'; label = cur.over > 0 ? fm(cur.over) + ' over' : 'Seated ' + fm(cur.seatedMins || 0); info = cur.party + ' · ' + cur.name; }
					else if (cur && cur.status === 'arrived') { st = 'arrived'; label = 'Arrived'; info = cur.party + ' · ' + cur.name; }
					else if (cur) { st = 'due'; label = 'Due ' + cur.start; info = cur.party + ' · ' + cur.name; }
					else if (next) { st = 'later'; label = 'Booked ' + next.start; info = next.party + ' · ' + next.name; }
					else { st = 'free'; label = 'Free'; info = ''; }
					sum[st === 'over' ? 'seated' : st]++;
					if (st === 'over') { el.classList.add('st-seated'); }
					el.classList.add('st-' + st);
					state.textContent = label;
					detail.textContent = info;
					var who = cur || next;
					var al = el.querySelector('.tallergy');
					if (who && who.allergies) {
						if (!al) { al = document.createElement('span'); al.className = 'tallergy'; al.textContent = '⚠'; el.appendChild(al); }
					} else if (al) { al.remove(); }
					if (who && (who.visit || who.allergies)) { info += (info ? ' · ' : '') + [who.visit, who.allergies ? 'Allergies: ' + who.allergies : ''].filter(Boolean).join(' · '); }
					el.title = el.querySelector('.tn').textContent + ': ' + label + (info ? ' (' + info + ')' : '');
					el._cur = cur || null;
					el._next = next || null;
				});
				var fs = $('[data-floor-sum]');
				if (fs) {
					fs.innerHTML = '';
					[['seated', 'occupied'], ['arrived', 'arrived'], ['due', 'booked now'], ['later', 'booked later'], ['free', 'free']].forEach(function (p) {
						var c = document.createElement('span');
						c.className = 'fs fs-' + p[0];
						c.innerHTML = '<b></b> ';
						c.querySelector('b').textContent = sum[p[0]];
						c.appendChild(document.createTextNode(p[1]));
						fs.appendChild(c);
					});
				}
				var up = $('[data-upcoming]');
				if (up) {
					var soon = d.bookings.filter(function (b) { return b.start >= now && ['confirmed', 'pending', 'arrived'].indexOf(b.status) > -1; }).slice(0, 12);
					up.innerHTML = soon.length ? '' : '<p class="muted">Nobody else due today.</p>';
					soon.forEach(function (b) {
						var row = document.createElement('div');
						row.className = 'brow brow-' + b.status;
						row.style.gridTemplateColumns = '60px 1fr';
						row.setAttribute('data-booking', b.id);
						row.innerHTML = '<div class="t" style="font-size:16px"></div><div class="who"><b></b><div class="meta"></div></div>';
						row.querySelector('.t').textContent = b.start;
						row.querySelector('b').textContent = b.name;
						row.querySelector('.meta').textContent = b.party + ' people · ' + b.statusLabel + (b.guestConfirmed ? ' ✓' : '') + (b.visit ? ' · ' + b.visit : '') + (b.allergies ? ' · ⚠ ' + b.allergies : '');
						up.appendChild(row);
					});
				}
			});
		}
		paint();
		setInterval(function () { if (!document.hidden) { paint(); } }, 20000);
		// Coming-up list: open the booking.
		document.addEventListener('click', function (e) {
			var row = e.target.closest('[data-upcoming] [data-booking]');
			if (row && opt.diaryUrl) { location.href = opt.diaryUrl + '&open=' + row.getAttribute('data-booking'); }
		});
		// Click a table: book it, seat a walk-in on it, or open its booking.
		var pop = document.createElement('div');
		pop.className = 'tbl-pop'; pop.hidden = true;
		document.body.appendChild(pop);
		function link(text, href, cls) {
			var a = document.createElement('a'); a.href = href; a.className = 'btn btn-sm ' + (cls || 'btn-ghost'); a.textContent = text; pop.appendChild(a);
		}
		document.addEventListener('click', function (e) {
			var el = e.target.closest('[data-table]');
			if (!el) { if (!e.target.closest('.tbl-pop')) { pop.hidden = true; } return; }
			var id = el.getAttribute('data-table'), name = el.querySelector('.tn').textContent;
			var party = Math.min(+el.getAttribute('data-max') || 2, Math.max(+el.getAttribute('data-min') || 1, 2));
			pop.innerHTML = '';
			var h = document.createElement('b'); h.textContent = name + ' · ' + el.getAttribute('data-min') + '–' + el.getAttribute('data-max') + ' seats'; pop.appendChild(h);
			var c = el._cur, n = el._next;
			if (c) { link('Open booking: ' + c.party + ' · ' + c.name + ' (' + c.statusLabel + ')', opt.diaryUrl + '&open=' + c.id, 'btn-primary'); }
			link('New booking on ' + name, opt.addUrl + '&table=' + id + '&party=' + party, c ? 'btn-ghost' : 'btn-primary');
			if (!c) { link('Seat a walk-in on ' + name, opt.addUrl + '&table=' + id + '&party=' + party + '&source=walkin'); }
			if (n) { link('Next: ' + n.start + ' · ' + n.party + ' · ' + n.name, opt.diaryUrl + '&open=' + n.id); }
			pop.hidden = false;
			var r = el.getBoundingClientRect(), w = 260;
			pop.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.left + window.scrollX + r.width / 2 - w / 2)) + 'px';
			pop.style.top = (r.bottom + window.scrollY + 8) + 'px';
		});
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { pop.hidden = true; } });
	};

	/* ---------- Floor plan editor ---------- */
	BookSuite.floorEditor = function (opt) {
		var state = opt.state; // {areas:[{id,key,name,width,height}], tables:[{id,area,name,min,max,online,shape,x,y,w,h,rotation}]}
		var current = state.areas.length ? state.areas[0].key : null;
		var sel = null, dirty = false;
		var room = $('[data-room]'), canvas = $('[data-canvas]'), tabs = $('[data-area-tabs]'), panel = $('[data-panel]');
		var GRID = 10;
		var snap = function (v) { return Math.round(v / GRID) * GRID; };

		function key() { return 'k' + Math.random().toString(36).slice(2, 9); }
		function area() { return state.areas.find(function (a) { return a.key === current; }); }
		function nextName() {
			var n = state.tables.reduce(function (m, t) { var x = parseInt(String(t.name).replace(/\D/g, ''), 10); return isNaN(x) ? m : Math.max(m, x); }, 0);
			return 'T' + (n + 1);
		}
		function mark() { dirty = true; $('[data-save]').classList.add('btn-grad'); $('[data-save]').textContent = 'Save floor plan'; }

		function renderTabs() {
			tabs.innerHTML = '';
			state.areas.forEach(function (a) {
				var b = document.createElement('a');
				b.href = '#'; b.textContent = a.name; b.className = a.key === current ? 'on' : '';
				b.addEventListener('click', function (e) { e.preventDefault(); current = a.key; sel = null; render(); });
				tabs.appendChild(b);
			});
		}
		function render() {
			renderTabs();
			var a = area();
			canvas.innerHTML = '';
			if (!a) { return; }
			canvas.style.width = a.width + 'px'; canvas.style.height = a.height + 'px';
			state.tables.filter(function (t) { return t.area === a.key; }).forEach(function (t) {
				var el = document.createElement('div');
				el.className = 'tbl' + (t.shape === 'round' || t.shape === 'oval' ? ' round' : '') + (t.shape === 'booth' ? ' booth' : '') + (t.online ? '' : ' offline') + (t === sel ? ' sel' : '');
				el.style.left = t.x + 'px'; el.style.top = t.y + 'px'; el.style.width = t.w + 'px'; el.style.height = t.h + 'px';
				el.style.transform = t.rotation ? 'rotate(' + t.rotation + 'deg)' : '';
				el.innerHTML = '<span class="tn"></span><small></small><i class="grip"></i>';
				el.querySelector('.tn').textContent = t.name;
				el.querySelector('small').textContent = t.min + '–' + t.max;
				BookSuite.drawChairs(el, t.shape, t.w, t.h, t.max, 0);
				el.tabIndex = 0;
				drag(el, t);
				canvas.appendChild(el);
			});
			renderPanel();
		}
		function drag(el, t) {
			el.addEventListener('pointerdown', function (e) {
				var resizing = e.target.classList.contains('grip');
				sel = t; $$('.tbl', canvas).forEach(function (x) { x.classList.toggle('sel', x === el); }); renderPanel();
				var sx = e.clientX, sy = e.clientY, ox = t.x, oy = t.y, ow = t.w, oh = t.h;
				el.setPointerCapture(e.pointerId);
				function mv(ev) {
					var dx = ev.clientX - sx, dy = ev.clientY - sy;
					if (resizing) {
						t.w = Math.max(40, snap(ow + dx)); t.h = Math.max(40, snap(oh + dy));
						if (t.shape === 'round') { t.h = t.w; }
						el.style.width = t.w + 'px'; el.style.height = t.h + 'px';
						BookSuite.drawChairs(el, t.shape, t.w, t.h, t.max, 0);
					} else {
						var a = area();
						t.x = Math.min(Math.max(0, snap(ox + dx)), a.width - t.w); t.y = Math.min(Math.max(0, snap(oy + dy)), a.height - t.h);
						el.style.left = t.x + 'px'; el.style.top = t.y + 'px';
					}
					if (dx || dy) { mark(); }
				}
				function up() { el.removeEventListener('pointermove', mv); el.removeEventListener('pointerup', up); }
				el.addEventListener('pointermove', mv); el.addEventListener('pointerup', up);
				e.preventDefault();
			});
			el.addEventListener('keydown', function (e) {
				var step = e.shiftKey ? 50 : GRID, moved = true;
				if (e.key === 'ArrowLeft') { t.x = Math.max(0, t.x - step); } else if (e.key === 'ArrowRight') { t.x += step; } else if (e.key === 'ArrowUp') { t.y = Math.max(0, t.y - step); } else if (e.key === 'ArrowDown') { t.y += step; } else if (e.key === 'Delete' || e.key === 'Backspace') { remove(t); return; } else { moved = false; }
				if (moved) { e.preventDefault(); mark(); sel = t; render(); canvas.querySelector('.tbl.sel').focus(); }
			});
		}
		function remove(t) {
			if (!window.confirm('Remove ' + t.name + '? Bookings on it keep their details but lose the table.')) { return; }
			state.tables.splice(state.tables.indexOf(t), 1); sel = null; mark(); render();
		}
		function renderPanel() {
			if (!sel) {
				panel.innerHTML = '<h3>Tables &amp; dining areas</h3><p class="muted">Tap a table on the left to add it, then drag it into place. Click a table to change its name, seats, shape or size; drag the corner to resize. Arrow keys nudge the selected table.</p>';
				if ((state.presets || []).length) {
					var h = '<h3 style="margin-top:16px">Your table types</h3><div class="blist">';
					state.presets.forEach(function (p, i) { h += '<div class="brow" style="grid-template-columns:1fr auto;cursor:default"><div><b></b><br><small class="muted"></small></div><button type="button" class="btn btn-ghost btn-sm" data-rm-type="' + i + '">Remove</button></div>'; });
					panel.insertAdjacentHTML('beforeend', h + '</div>');
					$$('[data-rm-type]', panel).forEach(function (b, i) {
						var p = state.presets[i], row = b.parentNode;
						row.querySelector('b').textContent = p.label;
						row.querySelector('small').textContent = p.min + '–' + p.max + ' seats · ' + p.w + ' × ' + p.h;
						b.addEventListener('click', function () { state.presets.splice(i, 1); mark(); fillPresets(); renderPanel(); });
					});
				}
				return;
			}
			var t = sel;
			panel.innerHTML =
				'<h3>Table</h3>' +
				'<label class="field"><span>Name</span><input data-k="name" maxlength="40"></label>' +
				'<div class="grid-2"><label class="field"><span>Seats from</span><input type="number" min="1" max="99" data-k="min"></label>' +
				'<label class="field"><span>Up to</span><input type="number" min="1" max="99" data-k="max"></label></div>' +
				'<div class="seg"><label><input type="radio" name="shape" value="rect"> Straight</label><label><input type="radio" name="shape" value="round"> Round</label><label><input type="radio" name="shape" value="oval"> Oval</label><label><input type="radio" name="shape" value="booth"> Booth</label></div>' +
				'<div class="grid-2"><label class="field"><span>Width</span><input type="number" min="30" max="800" step="10" data-k="w"></label>' +
				'<label class="field"><span>Length</span><input type="number" min="30" max="800" step="10" data-k="h"></label></div>' +
				'<label class="field"><span>Rotate</span><input type="range" min="0" max="345" step="15" data-k="rotation"></label>' +
				'<label class="switch" style="margin-bottom:14px"><input type="checkbox" data-k="online"> Bookable online</label>' +
				'<p class="muted" style="font-size:13px">Untick for tables you keep for walk-ins and phone bookings.</p>' +
				'<label class="field"><span>Room</span><select data-k="area"></select></label>' +
				'<div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost btn-sm" data-dup>Duplicate</button><button type="button" class="btn btn-ghost btn-sm" data-save-type>Save as a table type</button><button type="button" class="btn btn-danger btn-sm" data-del>Remove</button></div>';
			var areaSel = panel.querySelector('[data-k=area]');
			state.areas.forEach(function (a) { var o = document.createElement('option'); o.value = a.key; o.textContent = a.name; areaSel.appendChild(o); });
			$$('[data-k]', panel).forEach(function (inp) {
				var k = inp.getAttribute('data-k');
				if (inp.type === 'checkbox') { inp.checked = !!t[k]; } else { inp.value = t[k]; }
				inp.addEventListener('input', function () {
					t[k] = inp.type === 'checkbox' ? inp.checked : (inp.type === 'number' || inp.type === 'range' ? parseInt(inp.value || '0', 10) : inp.value);
					mark();
					if (k === 'area') { sel = null; }
					if (k === 'w' || k === 'h') { t[k] = Math.max(30, Math.min(800, t[k] || 30)); if (t.shape === 'round') { t.h = t.w = t[k]; } }
					render();
				});
			});
			$$('input[name=shape]', panel).forEach(function (r) {
				r.checked = r.value === t.shape;
				r.addEventListener('change', function () { t.shape = r.value; if (t.shape === 'round') { t.h = t.w; } mark(); render(); renderPanel(); });
			});
			panel.querySelector('[data-save-type]').addEventListener('click', function () {
				var label = window.prompt('Name this table type (e.g. "Long 14" or "Window booth"):', (t.shape === 'round' ? 'Round ' : t.shape === 'oval' ? 'Oval ' : t.shape === 'booth' ? 'Booth ' : 'Table ') + t.max);
				if (!label) { return; }
				state.presets = state.presets || [];
				if (state.presets.length >= 30) { window.alert('You can save up to 30 table types.'); return; }
				state.presets.push({ label: label.slice(0, 40), shape: t.shape, w: t.w, h: t.h, min: t.min, max: t.max });
				mark(); fillPresets(); window.alert('Saved. It’s in the Add table list once you save the floor plan.');
			});
			panel.querySelector('[data-del]').addEventListener('click', function () { remove(t); });
			panel.querySelector('[data-dup]').addEventListener('click', function () {
				var c = Object.assign({}, t, { id: null, name: nextName(), x: t.x + 20, y: t.y + 20 });
				state.tables.push(c); sel = c; mark(); render();
			});
		}

		var PRESETS = [
			['Round', [['Round 2', 'round', 70, 70, 1, 2], ['Round 4', 'round', 100, 100, 2, 4], ['Round 6', 'round', 130, 130, 4, 6], ['Round 8', 'round', 160, 160, 6, 8], ['Round 10', 'round', 190, 190, 8, 10], ['Round 12', 'round', 220, 220, 10, 12]]],
			['Square', [['Square 2', 'rect', 70, 70, 1, 2], ['Square 4', 'rect', 100, 100, 2, 4], ['Square 8', 'rect', 160, 160, 6, 8]]],
			['Long', [['Long 4', 'rect', 120, 70, 2, 4], ['Long 6', 'rect', 160, 80, 4, 6], ['Long 8', 'rect', 210, 80, 6, 8], ['Long 10', 'rect', 260, 80, 8, 10], ['Long 12', 'rect', 310, 80, 10, 12], ['Long 14', 'rect', 360, 80, 12, 14], ['Long 16', 'rect', 410, 80, 14, 16], ['Banquet 20', 'rect', 510, 90, 16, 20], ['Banquet 24', 'rect', 610, 90, 20, 24], ['Banquet 30', 'rect', 760, 90, 24, 30]]],
			['Oval', [['Oval 6', 'oval', 170, 100, 4, 6], ['Oval 8', 'oval', 220, 110, 6, 8], ['Oval 10', 'oval', 270, 120, 8, 10]]],
			['Booths, bar and lounge', [['Booth 2', 'booth', 90, 80, 1, 2], ['Booth 4', 'booth', 130, 90, 2, 4], ['Booth 6', 'booth', 180, 100, 4, 6], ['Bar seat', 'round', 40, 40, 1, 1], ['Bar counter 6', 'rect', 300, 50, 1, 6], ['Sofa / lounge 4', 'booth', 160, 110, 2, 4], ['High table 4', 'round', 80, 80, 2, 4]]],
		];
		var palette = $('[data-palette]');
		function fillPresets() {
			palette.innerHTML = '';
			var all = PRESETS.slice();
			if ((state.presets || []).length) { all.unshift(['Your table types', state.presets.map(function (p) { return [p.label, p.shape, p.w, p.h, p.min, p.max]; })]); }
			all.push(['Other', [['Custom size', 'rect', 120, 80, 2, 4, 'custom']]]);
			all.forEach(function (g) {
				var h = document.createElement('p'); h.className = 'fl-group'; h.textContent = g[0]; palette.appendChild(h);
				var grid = document.createElement('div'); grid.className = 'fl-palette'; palette.appendChild(grid);
				g[1].forEach(function (p) {
					var b = document.createElement('button'); b.type = 'button'; b.className = 'fp-add';
					var ico = document.createElement('i'), long = p[2] / p[3];
					ico.className = 'fl-ico fl-ico-' + p[1];
					ico.style.width = Math.round(Math.min(40, 16 * Math.max(1, long))) + 'px'; ico.style.height = Math.round(Math.min(24, 16 * Math.max(1, 1 / long))) + 'px';
					b.appendChild(ico);
					var l = document.createElement('span'); l.textContent = p[0]; b.appendChild(l);
					var s = document.createElement('small'); s.textContent = p[6] === 'custom' ? 'Any size' : (p[4] === p[5] ? p[5] : p[4] + '–' + p[5]) + ' seats'; b.appendChild(s);
					b.addEventListener('click', function () { addTable(p[6] === 'custom' ? 'custom' : p); });
					grid.appendChild(b);
				});
			});
		}
		fillPresets();
		function addTable(v) {
			var a = area(); if (!v || !a) { return; }
			var p = v === 'custom' ? ['Custom', 'rect', 120, 80, 2, 4] : v;
			var t = { id: null, area: a.key, name: nextName(), min: p[4], max: p[5], online: true, shape: p[1], x: 20, y: 20, w: Math.min(p[2], a.width - 20), h: p[3], rotation: 0 };
			// Drop it somewhere free near the top left, not on top of the last one.
			var taken = state.tables.filter(function (x) { return x.area === a.key; });
			for (var tries = 0; tries < 60 && taken.some(function (x) { return Math.abs(x.x - t.x) < 30 && Math.abs(x.y - t.y) < 30; }); tries++) { t.x += 30; if (t.x + t.w > a.width) { t.x = 20; t.y += 30; } }
			state.tables.push(t); sel = t; mark(); render();
			if (v === 'custom') { var w = panel.querySelector('[data-k=w]'); if (w) { w.focus(); w.select(); } }
		}
		$('[data-add-area]').addEventListener('click', function () {
			var name = window.prompt('Name of the dining area (e.g. Bar, Terrace, Upstairs):');
			if (!name) { return; }
			var a = { id: null, key: key(), name: name.slice(0, 60), width: 1000, height: 640 };
			state.areas.push(a); current = a.key; sel = null; mark(); render();
		});
		$('[data-rename-area]').addEventListener('click', function () {
			var a = area(); if (!a) { return; }
			var name = window.prompt('Rename this dining area:', a.name);
			if (name) { a.name = name.slice(0, 60); mark(); render(); }
		});
		$('[data-del-area]').addEventListener('click', function () {
			var a = area(); if (!a || state.areas.length < 2) { window.alert('You need at least one room.'); return; }
			if (!window.confirm('Remove the dining area “' + a.name + '” and its tables?')) { return; }
			state.tables = state.tables.filter(function (t) { return t.area !== a.key; });
			state.areas.splice(state.areas.indexOf(a), 1); current = state.areas[0].key; sel = null; mark(); render();
		});
		$('[data-grow]').addEventListener('click', function () { var a = area(); a.height += 200; mark(); render(); });
		$('[data-save]').addEventListener('click', function () {
			var btn = this; btn.disabled = true; btn.textContent = 'Saving…';
			fetch(opt.saveUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(state) })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
				.then(function (res) {
					btn.disabled = false;
					if (!res.ok) { btn.textContent = 'Save floor plan'; window.alert(res.j.message || 'Couldn’t save. Check each table has a name and seats.'); return; }
					dirty = false; btn.classList.remove('btn-grad'); btn.textContent = 'Saved ✓';
					setTimeout(function () { location.reload(); }, 600);
				})
				.catch(function () { btn.disabled = false; btn.textContent = 'Save floor plan'; window.alert('Couldn’t save. Check your connection.'); });
		});
		window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
		canvas.addEventListener('pointerdown', function (e) { if (e.target === canvas) { sel = null; render(); } });
		render();
	};
})();

/* Block tables: a third tab in the New booking drawer. */
(function () {
	var bf = document.querySelector('[data-block-form]'), af = document.querySelector('[data-add-form]');
	if (!bf || !af) { return; }
	function q(sel) { return bf.querySelector(sel); }
	window.showBlock = function (on) {
		bf.hidden = !on; af.hidden = on;
		if (on) {
			var d = af.querySelector('input[name=date]'), t = af.querySelector('input[name=time]'), tb = af.querySelector('select[name=table_id]');
			if (d && d.value) { q('[data-block-date]').value = d.value; }
			if (t && t.value && !q('[data-block-from]').value) {
				q('[data-block-from]').value = t.value;
				var p = t.value.split(':'), m = (+p[0] * 60 + +p[1] + 120) % 1440;
				q('[data-block-until]').value = ('0' + Math.floor(m / 60)).slice(-2) + ':' + ('0' + m % 60).slice(-2);
			}
			if (tb && tb.value && /^\d+$/.test(tb.value)) { var c = bf.querySelector('[data-block-table][value="' + tb.value + '"]'); if (c) { c.checked = true; } }
		} else {
			var r = af.querySelector('input[name=source][value=phone]'); if (r) { r.checked = true; }
		}
	};
	q('[data-back-booking]').addEventListener('change', function () { this.checked = false; showBlock(false); });
	q('[data-back-walkin]').addEventListener('change', function () { this.checked = false; showBlock(false); var w = af.querySelector('input[name=source][value=walkin]'); if (w) { w.checked = true; w.dispatchEvent(new Event('change', { bubbles: true })); } });
	q('[data-block-allday]').addEventListener('change', function () { q('[data-block-times]').hidden = this.checked; });
	q('[data-block-repeat]').addEventListener('change', function () { q('[data-block-times-n]').hidden = this.value === 'none'; });
	q('[data-block-all]').addEventListener('click', function () { bf.querySelectorAll('[data-block-table]').forEach(function (c) { c.checked = true; }); });
	q('[data-block-none]').addEventListener('click', function () { bf.querySelectorAll('[data-block-table]').forEach(function (c) { c.checked = false; }); });
	if (document.querySelector('[data-block-open]')) { showBlock(true); }
})();

/* Calendar full screen: hides everything but the day bar and timeline, rows stretch to fill. Stays on while you change day. */
(function () {
	var btn = document.querySelector('[data-fs]'), tl = document.querySelector('[data-timeline]');
	if (!btn || !tl) { return; }
	var KEY = 'bsDiaryFs', label = btn.querySelector('[data-fs-label]');
	function store(on) { try { if (on) { sessionStorage.setItem(KEY, '1'); } else { sessionStorage.removeItem(KEY); } } catch (e) { /* private mode */ } }
	function stored() { try { return sessionStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
	function size() {
		if (!document.body.classList.contains('diary-fs')) { tl.style.removeProperty('--row-h'); tl.style.removeProperty('--tl-max'); return; }
		var top = tl.getBoundingClientRect().top + window.scrollY, legend = document.querySelector('.legend');
		var avail = window.innerHeight - top - (legend ? legend.offsetHeight + 16 : 16);
		var head = tl.querySelector('.tl-head'), rows = tl.querySelectorAll('.tl-row:not(.tl-head)').length || 1;
		var h = Math.max(46, Math.min(120, Math.floor((avail - (head ? head.offsetHeight : 40) - 30 * tl.querySelectorAll('.tl-area').length) / rows)));
		if (document.body.classList.contains('diary-half')) { h = Math.max(25, Math.floor(h / 2)); }
		tl.style.setProperty('--row-h', h + 'px');
		tl.style.setProperty('--tl-max', Math.max(240, avail) + 'px');
	}
	function set(on) {
		document.body.classList.toggle('diary-fs', on);
		label.textContent = on ? 'Exit full screen' : 'Full screen';
		store(on);
		window.scrollTo(0, 0);
		size();
	}
	btn.addEventListener('click', function () {
		var on = !document.body.classList.contains('diary-fs');
		set(on);
		var el = document.documentElement;
		if (on && !document.fullscreenElement && el.requestFullscreen) { el.requestFullscreen().catch(function () { /* the browser said no: the page still fills the window */ }); }
		if (!on && document.fullscreenElement && document.exitFullscreen) { document.exitFullscreen().catch(function () {}); }
	});
	document.addEventListener('fullscreenchange', function () {
		if (!document.fullscreenElement && document.body.classList.contains('diary-fs') && !set.leaving) { set(false); }
		size();
	});
	window.addEventListener('resize', size);
	if (stored()) { set(true); }
	/* Half-height rows: remembered in this browser, works in and out of full screen. */
	var rb = document.querySelector('[data-rows]'), HK = 'bsDiaryHalf';
	function half(on) {
		document.body.classList.toggle('diary-half', on);
		if (rb) { rb.setAttribute('aria-pressed', on ? 'true' : 'false'); rb.querySelector('[data-rows-label]').textContent = on ? 'Full-height rows' : 'Half-height rows'; }
		try { if (on) { localStorage.setItem(HK, '1'); } else { localStorage.removeItem(HK); } } catch (e) { /* private mode */ }
		size();
	}
	var was = false; try { was = localStorage.getItem(HK) === '1'; } catch (e) { /* private mode */ }
	if (was) { half(true); }
	if (rb) { rb.addEventListener('click', function () { half(!document.body.classList.contains('diary-half')); }); }
})();

/* Side panel: links marked data-panel open beside the page instead of leaving it (e.g. stock items from a count). */
(function () {
	if (document.body.classList.contains('inpanel')) { return; }
	var wrap = null;
	function close() { if (wrap) { wrap.classList.remove('open'); setTimeout(function () { if (wrap && !wrap.classList.contains('open')) { wrap.remove(); wrap = null; } }, 250); } }
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[data-panel]');
		if (!a || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
		e.preventDefault();
		if (wrap) { wrap.remove(); }
		var url = a.href + (a.href.indexOf('?') > -1 ? '&' : '?') + 'panel=1';
		wrap = document.createElement('div'); wrap.className = 'sidepanel';
		wrap.innerHTML = '<div class="sp-bg" data-spclose></div><aside class="sp-box" role="dialog" aria-label="Details"><div class="sp-bar"><a class="btn btn-ghost btn-sm" href="' + a.href + '">Open full page</a><button type="button" class="btn btn-ghost btn-sm" data-spclose>Close ✕</button></div><iframe src="' + url + '" title="Details"></iframe></aside>';
		document.body.appendChild(wrap);
		wrap.querySelectorAll('[data-spclose]').forEach(function (x) { x.addEventListener('click', close); });
		requestAnimationFrame(function () { wrap.classList.add('open'); });
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
})();
