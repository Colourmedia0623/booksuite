{{-- Google Analytics (GA4), only after the visitor says yes. Consent is kept per Analytics property, for six months. --}}
@php $gaKey = 'bs_ga_' . strtolower(preg_replace('/[^A-Za-z0-9]/', '', $gaId)); @endphp
<div id="bs-consent" class="bs-consent" role="dialog" aria-live="polite" aria-label="{{ __('Cookies') }}" hidden>
  <p><b>{{ __('Can we use analytics cookies?') }}</b> {{ __(':who uses Google Analytics to see how people use these pages and make them better. Nothing is set unless you say yes.', ['who' => $gaWho]) }} <a href="{{ $gaPolicy }}" target="_blank" rel="noopener">{{ __('More about cookies') }}</a></p>
  <div class="bs-consent-btns"><button type="button" data-no>{{ __('No thanks') }}</button><button type="button" data-yes>{{ __('Yes, that’s fine') }}</button></div>
</div>
@if ($gaPill ?? false)<button type="button" class="bs-cookie-pill" id="bs-cookie-pill" hidden>{{ __('Cookies') }}</button>@endif
<style>
.bs-consent{position:fixed;left:16px;bottom:16px;z-index:2147483000;max-width:380px;background:#fff;color:#1f2420;border:1px solid #d9d4c7;border-radius:14px;padding:16px 16px 14px;box-shadow:0 8px 30px rgba(0,0,0,.16);font:14px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif}
.bs-consent[hidden]{display:none}.bs-consent p{margin:0 0 12px}.bs-consent a{color:inherit;text-decoration:underline}
.bs-consent-btns{display:flex;gap:8px}.bs-consent-btns button{flex:1;min-height:42px;border-radius:10px;border:1px solid #1f2420;background:#fff;color:#1f2420;font:inherit;font-weight:700;cursor:pointer}
.bs-consent-btns button[data-yes]{background:#1f2420;color:#fff}
.bs-cookie-pill{position:fixed;left:10px;bottom:10px;z-index:5;border:1px solid #d9d4c7;background:#fff;color:#4a4e47;border-radius:999px;padding:4px 10px;font:12px system-ui,-apple-system,"Segoe UI",sans-serif;cursor:pointer;opacity:.85}
.bs-cookie-pill[hidden]{display:none}
@media (max-width:520px){.bs-consent{left:10px;right:10px;bottom:10px;max-width:none}}
</style>
<script>
(function () {
  var id = @json($gaId), key = @json($gaKey), box = document.getElementById('bs-consent');
  function get() { var m = document.cookie.match(new RegExp('(?:^|; )' + key + '=([^;]*)')); return m ? m[1] : null; }
  function set(v) { document.cookie = key + '=' + v + '; path=/; max-age=' + (182 * 86400) + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); }
  function load() {
    if (window.__bsGa) return; window.__bsGa = 1;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { dataLayer.push(arguments); };
    gtag('js', new Date());
    gtag('config', id);
    var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id); document.head.appendChild(s);
  }
  function wipe() {
    // Saying no after saying yes: remove Google's cookies too.
    document.cookie.split('; ').forEach(function (c) {
      var n = c.split('=')[0]; if (!/^_ga/.test(n)) return;
      var host = location.hostname.split('.');
      for (var i = 0; i < host.length - 1; i++) document.cookie = n + '=; path=/; max-age=0; domain=.' + host.slice(i).join('.');
      document.cookie = n + '=; path=/; max-age=0';
    });
  }
  box.querySelector('[data-yes]').onclick = function () { set('1'); box.hidden = true; load(); };
  box.querySelector('[data-no]').onclick = function () { var was = get() === '1'; set('0'); box.hidden = true; if (was) { wipe(); location.reload(); } };
  window.bsCookieSettings = function () { box.hidden = false; return false; };
  var pill = document.getElementById('bs-cookie-pill');
  if (pill) pill.onclick = window.bsCookieSettings;
  var c = get(); if (c === '1') load(); if (c === null) box.hidden = false; else if (pill) pill.hidden = false;
})();
</script>
