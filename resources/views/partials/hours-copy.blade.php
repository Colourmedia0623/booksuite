<script>
    /* Copy one day's services and times to every day below it, so a week can be set up from one day. Nothing is saved until Save hours. */
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-copy-down]');
      if (!b) { return; }
      var day = b.closest('.hours-day'), days = Array.prototype.slice.call(document.querySelectorAll('.hours-day'));
      var src = Array.prototype.map.call(day.querySelectorAll('.period'), function (row) { return Array.prototype.map.call(row.querySelectorAll('input'), function (i) { return i.value; }); });
      var n = 0;
      days.slice(days.indexOf(day) + 1).forEach(function (d) {
        d.querySelectorAll('.period').forEach(function (row, i) {
          var v = src[i] || ['', '', ''];
          row.querySelectorAll('input').forEach(function (inp, k) { inp.value = v[k] || ''; });
        });
        d.classList.remove('hours-copied'); void d.offsetWidth; d.classList.add('hours-copied');
        n++;
      });
      b.textContent = 'Copied to ' + n + (n === 1 ? ' day' : ' days') + '. Save to keep it';
      setTimeout(function () { b.textContent = 'Copy to the days below'; }, 4000);
    });
</script>
