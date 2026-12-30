/*
 * BookSuite: the CAPTCHA on public forms. Nothing for a guest to click: the page carries a signed token, the browser
 * solves a small puzzle with it (a fraction of a second), and every form, fetch() post and basket sends the answer.
 * Cloudflare Turnstile is added on top when the page says so (data-ts on the meta tag), for ordinary form posts.
 */
(function () {
	'use strict';
	var meta = document.querySelector('meta[name="bs-bt"]');
	if (!meta || window.__bsBot) { return; }
	window.__bsBot = true;
	var HP = 'bs_hp_website', MIN_MS = 1200, REFRESH_MS = 6 * 3600 * 1000;
	var hosts = (meta.getAttribute('data-hosts') || location.hostname).split(',');
	var tsKey = meta.getAttribute('data-ts') || '';
	var born = Date.now(), proof = null, solving = null;

	function ours(url) {
		try {
			var u = new URL(url || location.href, location.href);
			if (u.origin === location.origin) { return true; }
			return hosts.some(function (h) { return h && (u.hostname === h || u.hostname.slice(-(h.length + 1)) === '.' + h); });
		} catch (e) { return false; }
	}
	function hex(buf) { return Array.prototype.map.call(new Uint8Array(buf), function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); }
	// The puzzle: find n so that sha256(token + ':' + n) starts with 000.
	function solve(t) {
		if (!(window.crypto && crypto.subtle && window.TextEncoder)) { return Promise.resolve(''); }
		var enc = new TextEncoder(), n = 0;
		return new Promise(function (done) {
			(function batch() {
				var tries = [];
				for (var i = 0; i < 128; i++) { tries.push(n++); }
				Promise.all(tries.map(function (k) { return crypto.subtle.digest('SHA-256', enc.encode(t + ':' + k)).then(function (h) { return [k, hex(h)]; }); }))
					.then(function (rs) {
						for (var j = 0; j < rs.length; j++) { if (rs[j][1].slice(0, 3) === '000') { return done(String(rs[j][0])); } }
						if (n > 400000) { return done(''); }
						batch();
					});
			})();
		});
	}
	function token() {
		if (Date.now() - born < REFRESH_MS) { return Promise.resolve(meta.content); }
		return fetch('/_bt', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
			.then(function (r) { return r.json(); }).then(function (j) { meta.content = j.t; born = Date.now(); proof = null; return j.t; })
			.catch(function () { return meta.content; });
	}
	function wait() { var w = MIN_MS - (Date.now() - born); return w > 0 ? new Promise(function (r) { setTimeout(r, w); }) : Promise.resolve(); }
	/** The answer for this page: worked out once, then reused. */
	function getProof() {
		if (proof && Date.now() - born < REFRESH_MS) { return wait().then(function () { return proof; }); }
		if (!solving) {
			solving = token().then(function (t) { return solve(t).then(function (n) { proof = { t: t, n: n }; solving = null; fillAll(); return proof; }); });
		}
		return Promise.all([solving, wait()]).then(function (a) { return a[0]; });
	}
	function set(form, name, value) {
		var f = form.querySelector('input[type=hidden][name="' + name + '"]');
		if (!f) { f = document.createElement('input'); f.type = 'hidden'; f.name = name; form.appendChild(f); }
		f.value = value;
	}
	function posts(form) { return form instanceof HTMLFormElement && (form.getAttribute('method') || 'get').toLowerCase() === 'post' && ours(form.getAttribute('action') || location.href); }
	function honeypot(form) {
		if (form.querySelector('[name="' + HP + '"]')) { return; }
		var d = document.createElement('div');
		d.setAttribute('aria-hidden', 'true');
		d.style.cssText = 'position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden';
		d.innerHTML = '<label>Leave this empty<input type="text" name="' + HP + '" value="" tabindex="-1" autocomplete="off"></label>';
		form.appendChild(d);
	}
	function fill(form) {
		if (!posts(form)) { return; }
		honeypot(form);
		if (proof) { set(form, '_bt', proof.t); set(form, '_bp', proof.n); form.setAttribute('data-bs-ready', '1'); }
	}
	function fillAll() { Array.prototype.forEach.call(document.forms, fill); }

	// Turnstile (when switched on): one invisible check for each form post.
	function turnstile(form) {
		if (!tsKey || !window.turnstile) { return Promise.resolve(); }
		var box = form.querySelector('[data-bs-ts]');
		if (!box) { box = document.createElement('div'); box.setAttribute('data-bs-ts', ''); form.appendChild(box); }
		return new Promise(function (done) {
			var id = window.turnstile.render(box, { sitekey: tsKey, size: 'flexible', appearance: 'interaction-only', callback: function (t) { set(form, 'cf-turnstile-response', t); done(); }, 'error-callback': function () { done(); }, 'timeout-callback': function () { done(); } });
			box.setAttribute('data-bs-ts', id);
		});
	}
	function needsTurnstile(form) { return tsKey && window.turnstile && !(form.querySelector('[name="cf-turnstile-response"]') || {}).value; }

	// Forms sent by the browser: if the answer isn't in yet (or Turnstile is still to do), finish it, then send.
	var nativeSubmit = HTMLFormElement.prototype.submit;
	function finishThenSubmit(form, submitter) {
		return getProof().then(function () { fill(form); return needsTurnstile(form) ? turnstile(form) : null; }).then(function () {
			if (submitter && submitter.name) { set(form, submitter.name, submitter.value); }
			form.setAttribute('data-bs-ready', '1');
			nativeSubmit.call(form);
		});
	}
	window.addEventListener('submit', function (e) {
		var form = e.target;
		if (e.defaultPrevented || !posts(form)) { return; }      // the page sends it itself (fetch() gets the answer below)
		if (form.getAttribute('data-bs-ready') === '1' && !needsTurnstile(form)) { return; }
		e.preventDefault();
		finishThenSubmit(form, e.submitter);
	});
	// Forms sent from script (an "on change, submit" select): the same.
	HTMLFormElement.prototype.submit = function () {
		if (posts(this) && (this.getAttribute('data-bs-ready') !== '1' || needsTurnstile(this))) { finishThenSubmit(this, null); return; }
		return nativeSubmit.call(this);
	};

	// fetch() posts to BookSuite (baskets, the booking widget, account actions): the answer goes with them.
	if (window.fetch) {
		var nativeFetch = window.fetch;
		window.fetch = function (input, init) {
			var url = typeof input === 'string' ? input : (input && input.url) || '';
			var method = ((init && init.method) || (input && input.method) || 'GET').toUpperCase();
			if (method === 'GET' || method === 'HEAD' || !ours(url)) { return nativeFetch.apply(this, arguments); }
			var self = this, args = arguments;
			return getProof().then(function (p) {
				init = init || {};
				var body = init.body;
				if (window.FormData && body instanceof FormData) { body.set('_bt', p.t); body.set('_bp', p.n); }
				else if (window.URLSearchParams && body instanceof URLSearchParams) { body.set('_bt', p.t); body.set('_bp', p.n); }
				var sameOrigin = false;
				try { sameOrigin = new URL(url, location.href).origin === location.origin; } catch (e) {}
				if (sameOrigin) {
					var h = new Headers(init.headers || (input && input.headers) || {});
					h.set('X-BS-BT', p.t); h.set('X-BS-BP', p.n);
					init.headers = h;
				}
				return nativeFetch.call(self, typeof input === 'string' ? input : input, init);
			});
		};
	}
	// Old-style XMLHttpRequest posts to this site: the answer in headers.
	if (window.XMLHttpRequest) {
		var xo = XMLHttpRequest.prototype.open, xs = XMLHttpRequest.prototype.send;
		XMLHttpRequest.prototype.open = function (m, u) { this.__bs = (m || '').toUpperCase() !== 'GET' && ours(u) && new URL(u, location.href).origin === location.origin; return xo.apply(this, arguments); };
		XMLHttpRequest.prototype.send = function () {
			var x = this, a = arguments;
			if (!x.__bs) { return xs.apply(x, a); }
			getProof().then(function (p) { x.setRequestHeader('X-BS-BT', p.t); x.setRequestHeader('X-BS-BP', p.n); xs.apply(x, a); });
		};
	}

	// Work the answer out as soon as the page is ready, and add it to forms as they appear.
	function start() {
		fillAll();
		getProof();
		if (window.MutationObserver) {
			new MutationObserver(function (ms) {
				ms.forEach(function (m) {
					Array.prototype.forEach.call(m.addedNodes, function (n) {
						if (n.nodeType !== 1) { return; }
						if (n.tagName === 'FORM') { fill(n); } else if (n.querySelectorAll) { Array.prototype.forEach.call(n.querySelectorAll('form'), fill); }
					});
				});
			}).observe(document.documentElement, { childList: true, subtree: true });
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
