/* Design studio editor: templates, colours, drag-and-drop blocks and a live preview. */
(function () {
	'use strict';
	var C = window.BookSuiteDesign, form = document.querySelector('[data-de]');
	if (!C || !form) { return; }
	var list = form.querySelector('[data-block-list]'), json = form.querySelector('[data-blocks-json]'), tplInput = form.querySelector('[data-template]');
	var frame = document.querySelector('[data-frame]'), state = document.querySelector('[data-pv-state]');
	var blocks = JSON.parse(json.value || '[]'), timer = null, seq = 0, dragging = null;

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

	function render() {
		list.innerHTML = '';
		blocks.forEach(function (b, i) {
			var def = C.catalogue[b.type] || { label: b.type };
			var li = document.createElement('li');
			li.className = 'de-block' + (b.on ? '' : ' off');
			li.draggable = true;
			li.setAttribute('data-i', i);
			var long = C.long.indexOf(b.type) > -1;
			li.innerHTML =
				'<span class="de-handle" title="Drag to move" aria-hidden="true">⠿</span>' +
				'<label class="de-on"><input type="checkbox" ' + (b.on ? 'checked ' : '') + (def.fixed ? 'disabled ' : '') + 'data-on> <b>' + esc(def.label) + '</b></label>' +
				'<span class="de-tools">' +
				'<button type="button" class="btn btn-ghost btn-sm" data-up aria-label="Move up"' + (i === 0 ? ' disabled' : '') + '>↑</button>' +
				'<button type="button" class="btn btn-ghost btn-sm" data-down aria-label="Move down"' + (i === blocks.length - 1 ? ' disabled' : '') + '>↓</button>' +
				(def.multi ? '<button type="button" class="btn btn-ghost btn-sm" data-rm aria-label="Remove">✕</button>' : '') + '</span>' +
				(def.hint ? '<small class="muted de-hint">' + esc(def.hint) + '</small>' : '') +
				(def.text ? (long ? '<textarea rows="2" maxlength="600" data-text placeholder="Type your words…">' + esc(b.text) + '</textarea>' : '<input maxlength="200" data-text value="' + esc(b.text) + '" placeholder="Type your words…">') : '');
			list.appendChild(li);
		});
		sync();
	}

	function sync() {
		json.value = JSON.stringify(blocks);
		schedule();
	}

	function schedule() {
		clearTimeout(timer);
		timer = setTimeout(preview, 380);
		if (state) { state.textContent = 'Updating…'; }
	}

	function preview() {
		var my = ++seq, fd = new FormData(form);
		var sample = document.querySelector('[data-sample]'), embed = document.querySelector('[data-embed]');
		if (sample) { fd.append('sample', sample.value); }
		if (embed && embed.checked) { fd.append('embed', '1'); }
		fd.delete('reset');
		fetch(form.getAttribute('data-preview'), { method: 'POST', body: fd, headers: { Accept: 'text/html' }, credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
			.then(function (html) {
				if (my !== seq) { return; }
				var y = 0;
				try { y = frame.contentWindow.scrollY || 0; } catch (e) { y = 0; }
				frame.srcdoc = html;
				frame.onload = function () { try { frame.contentWindow.scrollTo(0, y); } catch (e) { /* ignore */ } };
				if (state) { state.textContent = ''; }
			})
			.catch(function () { if (state) { state.textContent = 'Preview couldn’t update. Check your connection.'; } });
	}

	list.addEventListener('change', function (e) {
		var li = e.target.closest('[data-i]'); if (!li) { return; }
		var b = blocks[+li.getAttribute('data-i')];
		if (e.target.hasAttribute('data-on')) { b.on = e.target.checked; li.classList.toggle('off', !b.on); sync(); }
	});
	list.addEventListener('input', function (e) {
		var li = e.target.closest('[data-i]'); if (!li || !e.target.hasAttribute('data-text')) { return; }
		blocks[+li.getAttribute('data-i')].text = e.target.value; json.value = JSON.stringify(blocks); schedule();
	});
	list.addEventListener('click', function (e) {
		var li = e.target.closest('[data-i]'); if (!li) { return; }
		var i = +li.getAttribute('data-i');
		if (e.target.closest('[data-up]') && i > 0) { blocks.splice(i - 1, 0, blocks.splice(i, 1)[0]); render(); }
		else if (e.target.closest('[data-down]') && i < blocks.length - 1) { blocks.splice(i + 1, 0, blocks.splice(i, 1)[0]); render(); }
		else if (e.target.closest('[data-rm]')) { blocks.splice(i, 1); render(); }
	});
	// Drag and drop
	list.addEventListener('dragstart', function (e) {
		var li = e.target.closest('[data-i]'); if (!li) { return; }
		if (e.target.matches('input, textarea')) { e.preventDefault(); return; }
		dragging = +li.getAttribute('data-i'); li.classList.add('dragging');
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', String(dragging)); } catch (x) { /* ignore */ }
	});
	list.addEventListener('dragover', function (e) {
		if (dragging === null) { return; }
		e.preventDefault();
		var li = e.target.closest('[data-i]'); if (!li) { return; }
		var to = +li.getAttribute('data-i'); if (to === dragging) { return; }
		var rect = li.getBoundingClientRect(), after = e.clientY > rect.top + rect.height / 2;
		var moved = blocks.splice(dragging, 1)[0];
		var at = to + (after && to < dragging ? 1 : 0) - (!after && to > dragging ? 1 : 0);
		blocks.splice(Math.max(0, Math.min(blocks.length, at)), 0, moved);
		dragging = Math.max(0, Math.min(blocks.length - 1, at));
		render();
		var nowLi = list.querySelector('[data-i="' + dragging + '"]'); if (nowLi) { nowLi.classList.add('dragging'); }
	});
	list.addEventListener('drop', function (e) { e.preventDefault(); });
	list.addEventListener('dragend', function () { dragging = null; render(); });

	form.querySelector('[data-add-note]').addEventListener('click', function () {
		var notes = blocks.filter(function (b) { return C.catalogue[b.type] && C.catalogue[b.type].multi; }).length;
		if (notes >= 6) { return; }
		blocks.push({ type: 'note', on: true, text: '' });
		render();
		var last = list.querySelector('li:last-child [data-text]'); if (last) { last.focus(); }
	});

	// Look
	function setStyle(st) {
		['layout', 'bg', 'panel', 'ink', 'accent', 'head', 'body', 'radius'].forEach(function (k) {
			var el = form.querySelector('[data-s="' + k + '"]'); if (el && st[k] !== undefined) { el.value = st[k]; }
		});
		var rv = form.querySelector('[data-radius-val]'); if (rv) { rv.textContent = form.querySelector('[data-s=radius]').value + 'px'; }
	}
	form.querySelectorAll('[data-tpl]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var key = btn.getAttribute('data-tpl'), start = C.starts[key]; if (!start) { return; }
			form.querySelectorAll('[data-tpl]').forEach(function (x) { x.classList.toggle('on', x === btn); });
			tplInput.value = key;
			setStyle(start.style);
			var texts = {};
			blocks.forEach(function (b) { if (b.text && !C.catalogue[b.type].multi) { texts[b.type] = b.text; } });
			var notes = blocks.filter(function (b) { return C.catalogue[b.type] && C.catalogue[b.type].multi && b.text; });
			blocks = start.blocks.map(function (b) { return { type: b.type, on: b.on, text: texts[b.type] !== undefined ? texts[b.type] : b.text }; });
			notes.forEach(function (n) { blocks.push(n); });
			render();
		});
	});
	form.addEventListener('input', function (e) {
		if (e.target.matches('[data-s], select[name^="style"]')) {
			if (e.target.getAttribute('data-s') === 'radius') { form.querySelector('[data-radius-val]').textContent = e.target.value + 'px'; }
			schedule();
		}
	});
	form.addEventListener('change', function (e) { if (e.target.matches('select[name^="style"]')) { schedule(); } });
	var purpose = form.querySelector('[data-purpose]'), lastPurpose = purpose ? purpose.value : null;
	if (purpose) {
		purpose.addEventListener('change', function () {
			var was = C.purposeWords[lastPurpose] || [], now = C.purposeWords[purpose.value] || [];
			var map = { cta: 0, headline: 1, text: 2 };
			blocks.forEach(function (b) { if (map[b.type] !== undefined && (!b.text || b.text === was[map[b.type]])) { b.text = now[map[b.type]] || b.text; } });
			lastPurpose = purpose.value;
			render();
		});
	}
	form.querySelector('[data-use-brand]').addEventListener('click', function () {
		setStyle({ accent: C.brand.accent, head: C.brand.head, body: C.brand.body });
		schedule();
	});
	var sample = document.querySelector('[data-sample]'); if (sample) { sample.addEventListener('change', preview); }
	var embed = document.querySelector('[data-embed]'); if (embed) { embed.addEventListener('change', preview); }
	window.addEventListener('beforeunload', function () { seq++; });
	render();
})();
document.addEventListener('submit', function (e) {
	var b = e.submitter;
	if (b && b.hasAttribute('data-confirm') && !window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); }
});
