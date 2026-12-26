/* BookSuite chat bubble: <script src="…/assets/chat.js" data-chat="{slug}" data-base="{app url}" data-name="{assistant name}" async></script> */
/* Sits higher on pages with a bar along the bottom (the booking steps' Skip / Next). */
function lift(n) { return document.querySelector('.sdates-foot, .bm-full') ? n + 84 : n; }
(function () {
	var me = document.currentScript || document.querySelector('script[data-chat]'); if (!me) { return; }
	var slug = me.getAttribute('data-chat'), base = me.getAttribute('data-base') || '', who = me.getAttribute('data-name') || 'Ask us', colour = me.getAttribute('data-colour') || '#2f5d50';
	var key = 'bs-chat-' + slug, token = null, last = 0, timer = null, open = false;
	try { token = localStorage.getItem(key); } catch (e) {}
	var css = '.bsc-b{position:fixed;right:18px;bottom:'+lift(18)+'px;z-index:2147483000;border:0;border-radius:999px;padding:12px 18px;font:700 15px system-ui,sans-serif;color:#fff;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,.18)}'
		+ '.bsc-p{position:fixed;right:18px;bottom:'+lift(76)+'px;z-index:2147483000;width:min(360px,calc(100vw - 36px));height:min(520px,calc(100vh - 110px));background:#fff;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.22);display:flex;flex-direction:column;overflow:hidden;font:14.5px/1.45 system-ui,sans-serif;color:#222}'
		+ '.bsc-h{padding:12px 14px;color:#fff;font-weight:800;display:flex;justify-content:space-between;align-items:center}.bsc-h button{background:none;border:0;color:#fff;font-size:22px;cursor:pointer}'
		+ '.bsc-l{flex:1;overflow:auto;padding:12px;display:flex;flex-direction:column;gap:8px;background:#f7f5f1}'
		+ '.bsc-m{max-width:85%;padding:8px 11px;border-radius:14px;white-space:pre-wrap;word-wrap:break-word}.bsc-m.g{align-self:flex-end;color:#fff}.bsc-m.a,.bsc-m.s{align-self:flex-start;background:#fff;border:1px solid #e6e1d8}'
		+ '.bsc-m small{display:block;font-size:11px;opacity:.7;margin-bottom:2px}.bsc-m a{color:inherit;font-weight:700}'
		+ '.bsc-f{display:flex;gap:6px;padding:8px;border-top:1px solid #eee}.bsc-f textarea{flex:1;resize:none;border:1px solid #ddd;border-radius:10px;padding:8px;font:inherit;height:42px}.bsc-f button{border:0;border-radius:10px;color:#fff;font-weight:700;padding:0 14px;cursor:pointer}'
		+ '.bsc-w{font-size:12.5px;color:#666;text-align:center}';
	var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
	var btn = document.createElement('button'); btn.className = 'bsc-b'; btn.style.background = colour; btn.textContent = '💬 ' + who; btn.setAttribute('aria-expanded', 'false');
	var panel = document.createElement('div'); panel.className = 'bsc-p'; panel.hidden = true; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', who);
	panel.innerHTML = '<div class="bsc-h" style="background:' + colour + '"><span></span><button type="button" aria-label="Close">×</button></div><div class="bsc-l" aria-live="polite"></div><form class="bsc-f"><textarea placeholder="Ask about tables, rooms, menus…" aria-label="Your message" maxlength="2000"></textarea><button style="background:' + colour + '">Send</button></form>';
	panel.querySelector('.bsc-h span').textContent = who;
	document.body.appendChild(panel); document.body.appendChild(btn);
	// On pages with a bar along the bottom (Reserve, Next, Send enquiry…), the button sits in the bar beside the main button.
	var dockCss = document.createElement('style');
	dockCss.textContent = '.bsc-b.bsc-dock{position:static;box-shadow:none;margin-left:10px;padding:14px 20px;background:#fff!important;color:' + colour + ';border:1.5px solid ' + colour + ';white-space:nowrap;flex:none}'
		+ '.bsc-has{justify-content:flex-start!important}.bsc-has>:first-child{margin-right:auto}'
		+ '@media (max-width:520px){.bsc-b.bsc-dock{padding:11px 13px;font-size:14px}}';
	document.head.appendChild(dockCss);
	function dock() {
		var bar = null;
		document.querySelectorAll('.bm-bar, .sdates-foot').forEach(function (b) { if (!bar && !b.hidden && b.getClientRects().length) { bar = b; } });
		if (bar) {
			if (btn.parentNode !== bar) {
				// After the main button (Next, Reserve…), at the far right.
				bar.appendChild(btn); btn.classList.add('bsc-dock'); bar.classList.add('bsc-has');
			}
		} else if (btn.parentNode !== document.body) {
			if (btn.parentNode && btn.parentNode.classList) { btn.parentNode.classList.remove('bsc-has'); }
			document.body.appendChild(btn); btn.classList.remove('bsc-dock');
		}
	}
	dock(); setInterval(dock, 800); window.addEventListener('resize', dock);
	var list = panel.querySelector('.bsc-l'), form = panel.querySelector('form'), ta = form.querySelector('textarea');
	function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function linkify(s) { return esc(s).replace(/(https?:\/\/[^\s<]+)/g, function (u) { return '<a href="' + u + '" target="_top" rel="noopener">' + (u.indexOf('/stay') > -1 ? 'Book this room' : 'Book here') + '</a>'; }); }
	function render(j) {
		(j.messages || []).forEach(function (m) {
			if (m.id <= last) { return; } last = m.id;
			var d = document.createElement('div'); d.className = 'bsc-m ' + (m.from === 'guest' ? 'g' : (m.from === 'ai' ? 'a' : 's'));
			if (m.from === 'guest') { d.style.background = colour; }
			d.innerHTML = (m.from === 'staff' ? '<small>The team</small>' : '') + linkify(m.body);
			list.appendChild(d);
		});
		var w = list.querySelector('.bsc-w'); if (w) { w.remove(); }
		if (j.waiting) { var x = document.createElement('div'); x.className = 'bsc-w'; x.textContent = 'A member of the team will reply here.'; list.appendChild(x); }
		list.scrollTop = list.scrollHeight;
	}
	function poll() { if (!token) { return; } fetch(base + '/chat/' + slug + '/' + token, { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) { if (j) { render(j); } }).catch(function () {}); }
	function toggle() {
		open = !open; panel.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		if (open) { if (!last && !token) { render({ messages: [{ id: 0.5, from: 'ai', body: 'Hello! How can we help? Ask about tables, rooms, menus or anything else.' }] }); } poll(); timer = setInterval(poll, 6000); ta.focus(); } else { clearInterval(timer); }
	}
	btn.addEventListener('click', toggle); panel.querySelector('.bsc-h button').addEventListener('click', toggle);
	ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
	form.addEventListener('submit', function (e) {
		e.preventDefault(); var text = ta.value.trim(); if (!text) { return; }
		ta.value = ''; var temp = document.createElement('div'); temp.className = 'bsc-m g'; temp.style.background = colour; temp.textContent = text; list.appendChild(temp); list.scrollTop = list.scrollHeight;
		var dots = document.createElement('div'); dots.className = 'bsc-w'; dots.textContent = '…'; list.appendChild(dots);
		fetch(base + '/chat/' + slug, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ token: token, message: text }) })
			.then(function (r) { return r.json(); }).then(function (j) {
				temp.remove(); dots.remove();
				if (j.token) { token = j.token; try { localStorage.setItem(key, token); } catch (err) {} }
				render(j);
			}).catch(function () { dots.textContent = 'Sorry, that didn’t send. Please try again.'; });
	});
})();
