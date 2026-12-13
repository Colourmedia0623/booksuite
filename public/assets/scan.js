/*
 * BookSuite barcode scanning with the device camera. Uses the browser's own barcode reader where
 * there is one (Chrome and Edge on Android, Windows and Mac), and ZXing otherwise (iPad and iPhone).
 * USB and Bluetooth scanners need none of this: they type the code like a keyboard.
 * BookSuiteScan.open() resolves with the code read, or null if closed.
 */
(function () {
	var FORMATS = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'];
	var ZXING = 'https://cdn.jsdelivr.net/npm/@zxing/browser@0.1.5/umd/zxing-browser.min.js';
	function loadZxing() {
		if (window.ZXingBrowser) { return Promise.resolve(window.ZXingBrowser); }
		return new Promise(function (ok, no) {
			var s = document.createElement('script'); s.src = ZXING; s.crossOrigin = 'anonymous';
			s.onload = function () { ok(window.ZXingBrowser); }; s.onerror = function () { no(new Error('Couldn’t load the barcode reader.')); };
			document.head.appendChild(s);
		});
	}
	function el(html) { var d = document.createElement('div'); d.innerHTML = html; return d.firstChild; }

	function open() {
		return new Promise(function (resolve) {
			var box = el('<div class="bsscan" role="dialog" aria-label="Scan a barcode"><div class="bsscan-in"><b>Point the camera at the barcode</b><div class="bsscan-cam"><video playsinline muted></video><i></i></div><p class="bsscan-msg" hidden></p><button type="button" class="bsscan-close">Close</button></div></div>');
			document.body.appendChild(box);
			var video = box.querySelector('video'), msg = box.querySelector('.bsscan-msg'), stream = null, stop = false, zx = null, done = false;
			function finish(code) {
				if (done) { return; } done = true; stop = true;
				if (zx && zx.stop) { try { zx.stop(); } catch (e) {} }
				if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); }
				box.remove(); resolve(code);
			}
			function say(t) { msg.hidden = false; msg.textContent = t; }
			box.querySelector('.bsscan-close').addEventListener('click', function () { finish(null); });
			box.addEventListener('click', function (e) { if (e.target === box) { finish(null); } });
			if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { say('This device can’t use its camera here. Use a USB or Bluetooth barcode scanner, or type the code.'); return; }

			if ('BarcodeDetector' in window) {
				navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false }).then(function (s) {
					stream = s; video.srcObject = s; return video.play();
				}).then(function () {
					return window.BarcodeDetector.getSupportedFormats ? window.BarcodeDetector.getSupportedFormats() : FORMATS;
				}).then(function (supported) {
					var det = new window.BarcodeDetector({ formats: FORMATS.filter(function (f) { return supported.indexOf(f) > -1; }) });
					(function tick() {
						if (stop) { return; }
						det.detect(video).then(function (r) { if (r && r[0] && r[0].rawValue) { finish(r[0].rawValue); } else { setTimeout(tick, 120); } }).catch(function () { setTimeout(tick, 250); });
					})();
				}).catch(function () { say('Allow the camera when your browser asks, then try again.'); });
				return;
			}
			loadZxing().then(function (Z) {
				var reader = new Z.BrowserMultiFormatReader();
				return reader.decodeFromVideoDevice(undefined, video, function (result) { if (result && !done) { finish(result.getText()); } }).then(function (controls) { zx = controls; if (done) { controls.stop(); } });
			}).catch(function (e) { say((e && e.message && /Permission|NotAllowed/i.test(e.message)) ? 'Allow the camera when your browser asks, then try again.' : 'The camera couldn’t start. Use a USB or Bluetooth scanner, or type the code.'); });
		});
	}
	window.BookSuiteScan = { open: open };

	// Any input with data-scan gets a camera button next to it.
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-scan-for]'); if (!b) { return; }
		var input = document.querySelector(b.getAttribute('data-scan-for')); if (!input) { return; }
		open().then(function (code) { if (code) { input.value = code; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); } });
	});
})();
