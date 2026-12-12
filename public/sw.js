/*
 * BookSuite offline helper. Keeps a copy of the pages a restaurant needs during service
 * (till, kiosk, diary, menu screens) so they still open when the internet drops.
 * Everything else always comes from the server.
 */
var VERSION = 'bs-offline-1';
var PAGES = VERSION + '-pages', FILES = VERSION + '-files';

// Pages kept for offline use. Only GET requests on this site.
var KEEP = [
	/^\/app\/[^/]+\/till\/?$/,
	/^\/app\/[^/]+\/diary\/?$/,
	/^\/app\/[^/]+\/diary\/feed$/,
	/^\/k\/[^/]+\/?$/,
	/^\/s\/[^/]+\/(\d+|wall)\/?$/,
	/^\/offline$/,
];

self.addEventListener('install', function (e) {
	e.waitUntil(caches.open(PAGES).then(function (c) { return c.add('/offline').catch(function () {}); }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
	e.waitUntil(caches.keys().then(function (keys) {
		return Promise.all(keys.filter(function (k) { return k.indexOf(VERSION) !== 0; }).map(function (k) { return caches.delete(k); }));
	}).then(function () { return self.clients.claim(); }));
});

self.addEventListener('message', function (e) {
	// Sent on log out: forget every saved page.
	if (e.data === 'forget') { e.waitUntil(caches.keys().then(function (keys) { return Promise.all(keys.map(function (k) { return caches.delete(k); })); })); }
});

function isFile(url) {
	if (url.origin === self.location.origin) { return /^\/(assets|storage|build)\//.test(url.pathname) || /\.(css|js|woff2?|png|jpe?g|webp|svg|ico)$/.test(url.pathname); }
	return /^(fonts\.googleapis\.com|fonts\.gstatic\.com|cdnjs\.cloudflare\.com)$/.test(url.hostname);
}

self.addEventListener('fetch', function (e) {
	var req = e.request;
	if (req.method !== 'GET') { return; }
	var url = new URL(req.url);

	// Styles, scripts, fonts and photos: use the saved copy, refresh it in the background.
	if (isFile(url)) {
		e.respondWith(caches.open(FILES).then(function (c) {
			return c.match(req).then(function (hit) {
				var net = fetch(req).then(function (res) { if (res && (res.ok || res.type === 'opaque')) { c.put(req, res.clone()); } return res; });
				if (hit) { net.catch(function () {}); return hit; }
				return net;
			});
		}));
		return;
	}
	if (url.origin !== self.location.origin) { return; }
	var keep = KEEP.some(function (re) { return re.test(url.pathname); });
	if (!keep) { return; }

	// Pages: the server first (so it's always up to date), the saved copy if the internet is down.
	e.respondWith(caches.open(PAGES).then(function (c) {
		return fetch(req).then(function (res) {
			if (res && res.ok && !res.redirected) { c.put(req, res.clone()); }
			return res;
		}).catch(function () {
			return c.match(req).then(function (hit) {
				if (hit) { return hit; }
				// The diary for another day: fall back to the last diary seen.
				return c.match(req, { ignoreSearch: true }).then(function (any) {
					if (any) { return any; }
					if (req.mode === 'navigate') { return c.match('/offline'); }
					return new Response(JSON.stringify({ offline: true, message: 'You’re offline.' }), { status: 503, headers: { 'Content-Type': 'application/json' } });
				});
			});
		});
	}));
});
