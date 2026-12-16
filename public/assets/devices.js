/*
 * BookSuite printers and cash drawers, straight from the browser to a network receipt printer on the
 * venue's own network: Epson (ePOS-Print) and Star (WebPRNT). The page sends to https://<printer address>,
 * so each tablet or PC must have opened that address once and accepted the printer's certificate.
 * Receipts and tickets are written as simple HTML (h1, hr, .r rows, .c centred, .b bold, .k kitchen) and
 * turned into printer lines here, so the same receipt prints on paper or through normal printing.
 */
(function () {
	'use strict';

	function cols(width) { return +width === 58 ? 32 : 48; }
	function pad(s, n) { s = String(s); while (s.length < n) { s += ' '; } return s; }
	function center(s, n) { s = String(s); if (s.length >= n) { return s; } var l = Math.floor((n - s.length) / 2); return pad(new Array(l + 1).join(' ') + s, n); }
	function wrap(s, n) { var out = [], line = ''; String(s).split(/\s+/).forEach(function (w) { if (!w) { return; } if ((line + ' ' + w).trim().length > n) { if (line) { out.push(line); } while (w.length > n) { out.push(w.slice(0, n)); w = w.slice(n); } line = w; } else { line = (line + ' ' + w).trim(); } }); if (line) { out.push(line); } return out.length ? out : ['']; }
	function txt(el) { return (el.textContent || '').replace(/\s+/g, ' ').trim(); }

	/** HTML receipt → [{text, align, bold, big}] lines for a printer that fits n characters a line. */
	function lines(html, width) {
		var n = cols(width), out = [], box = document.createElement('div');
		box.innerHTML = html;
		function walk(parent, big) {
			Array.prototype.forEach.call(parent.children, function (el) {
				var cl = el.classList, bold = cl.contains('b') || el.tagName === 'H1', isBig = big || cl.contains('big') || el.tagName === 'H1';
				if (el.tagName === 'HR') { out.push({ text: new Array(n + 1).join('-') }); return; }
				if (cl.contains('k')) { walk(el, true); return; }
				if (cl.contains('r') && el.children.length >= 2) {
					var w = isBig ? Math.floor(n / 2) : n, a = txt(el.children[0]), b = txt(el.children[el.children.length - 1]);
					var left = wrap(a, Math.max(8, w - b.length - 1));
					left.forEach(function (l, i) { out.push({ text: i === left.length - 1 ? pad(l, w - b.length) + b : l, bold: bold, big: isBig }); });
					return;
				}
				var t = txt(el); if (!t) { return; }
				var w2 = isBig ? Math.floor(n / 2) : n, ind = cl.contains('ind') ? '  ' : '';
				wrap(t, w2 - ind.length).forEach(function (l) { out.push({ text: cl.contains('c') || el.tagName === 'H1' ? center(l, w2) : ind + l, bold: bold, big: isBig, align: cl.contains('c') || el.tagName === 'H1' ? 'center' : 'left' }); });
			});
		}
		walk(box, false);
		return out;
	}

	function x(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
	function base(d) { var a = String(d.address || '').trim().replace(/^https?:\/\//, '').replace(/\/.*$/, ''); return 'https://' + a; }

	function epson(d, ls, o) {
		var b = '<text lang="en" smooth="true"/>';
		ls.forEach(function (l) { b += '<text dw="' + (l.big ? 'true' : 'false') + '" dh="' + (l.big ? 'true' : 'false') + '" em="' + (l.bold ? 'true' : 'false') + '"/><text>' + x(l.text) + '&#10;</text>'; });
		if (ls.length) { b += '<feed line="3"/><cut type="feed"/>'; }
		if (o.drawer) { b += '<pulse drawer="drawer_1" time="pulse_100"/>'; }
		var body = '<?xml version="1.0" encoding="utf-8"?><s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/"><s:Body><epos-print xmlns="http://www.epson-pos.com/schemas/2011/03/epos-print">' + b + '</epos-print></s:Body></s:Envelope>';
		return post(base(d) + '/cgi-bin/epos/service.cgi?devid=local_printer&timeout=10000', body, { 'Content-Type': 'text/xml; charset=utf-8', 'If-Modified-Since': 'Thu, 01 Jan 1970 00:00:00 GMT', 'SOAPAction': '""' })
			.then(function (r) { if (!/success="true"/.test(r)) { var m = /code="([^"]*)"/.exec(r); throw new Error('The printer said ' + (m && m[1] ? m[1] : 'no') + '.'); } return true; });
	}

	function star(d, ls, o) {
		var b = '<root><initialization/>';
		ls.forEach(function (l) { b += '<text emphasis="' + (l.bold ? 'true' : 'false') + '" width="' + (l.big ? 2 : 1) + '" height="' + (l.big ? 2 : 1) + '">' + x(l.text) + '\n</text>'; });
		if (ls.length) { b += '<cutpaper feed="true" type="partial"/>'; }
		if (o.drawer) { b += '<peripheral channel="1" on="200" off="200"/>'; }
		b += '</root>';
		var body = '<StarWebPrint xmlns="http://www.star-m.jp" xmlns:i="http://www.w3.org/2001/XMLSchema-instance"><Request>' + x(b) + '</Request></StarWebPrint>';
		return post(base(d) + '/StarWebPRNT/SendMessage', body, { 'Content-Type': 'text/xml; charset=UTF-8' })
			.then(function (r) { if (/<success>false<\/success>/i.test(r)) { throw new Error('The printer said no.'); } return true; });
	}

	function post(url, body, headers) {
		var ctl = typeof AbortController !== 'undefined' ? new AbortController() : null;
		var t = ctl ? setTimeout(function () { ctl.abort(); }, 12000) : null;
		return fetch(url, { method: 'POST', body: body, headers: headers, mode: 'cors', signal: ctl ? ctl.signal : undefined })
			.then(function (res) { clearTimeout(t); if (!res.ok) { throw new Error('The printer answered ' + res.status + '.'); } return res.text(); })
			.catch(function (e) { clearTimeout(t); throw new Error(/printer/.test(e.message) ? e.message : 'Can’t reach the printer at ' + d0(url) + '. Check it’s on, on the same Wi-Fi, and allowed on this device.'); });
	}
	function d0(url) { return url.replace(/^https:\/\//, '').replace(/\/.*$/, ''); }

	/** Normal printing through the device: any printer, with the print window. */
	function browserPrint(html, width) {
		var w = +width || 80;
		var f = document.createElement('iframe'); f.setAttribute('aria-hidden', 'true'); f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
		document.body.appendChild(f);
		var doc = f.contentWindow.document;
		doc.open();
		doc.write('<!doctype html><html><head><meta charset="utf-8"><title>&nbsp;</title><style>@page{size:' + w + 'mm auto;margin:0}html,body{margin:0}body{width:' + (w - 8) + 'mm;padding:3mm 4mm;font:12px/1.35 "Courier New",Courier,monospace;color:#000}h1{font-size:16px;margin:2px 0 4px;text-align:center}.c{text-align:center}.r{display:flex;justify-content:space-between;gap:6px}.r span:last-child{white-space:nowrap}.b{font-weight:700}.big{font-size:15px}hr{border:0;border-top:1px dashed #000;margin:6px 0}.s{font-size:10.5px}.k{font-size:17px;line-height:1.45}.k small{font-size:13px}.ind{padding-left:10px}</style></head><body>' + html + '</body></html>');
		doc.close();
		setTimeout(function () { try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) {} setTimeout(function () { f.remove(); }, 60000); }, 300);
		return Promise.resolve(true);
	}

	window.BSPrint = {
		lines: lines,
		browserPrint: browserPrint,
		/** Print HTML on a device. opts.drawer: open the cash drawer too. Resolves true, or rejects with a readable message. */
		send: function (d, html, opts) {
			opts = opts || {};
			if (!d || d.connection === 'browser' || !d.address) { return html ? browserPrint(html, d && d.width) : Promise.reject(new Error('This printer prints through the device, so BookSuite can’t open its drawer by itself. Set the printer to open the drawer when it prints.')); }
			var ls = html ? lines(html, d.width) : [];
			return d.connection === 'star' ? star(d, ls, opts) : epson(d, ls, opts);
		},
		drawer: function (d) { return this.send(d, '', { drawer: true }); },
		/** The page to open once on each device, to accept the printer's certificate. */
		allowUrl: function (d) { return base(d) + '/'; }
	};
})();
