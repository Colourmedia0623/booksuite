@extends('layouts.app')
@section('title', __('Emails & texts'))
@section('heading', __('Emails & texts'))
@php use App\Support\Wording; $r = $restaurant; @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.design.edit', [$r, 'email']) }}">@include('partials.icon', ['name' => 'palette']) {{ __('Email look') }}</a>
@endsection
@section('content')
<p class="muted" style="margin-top:0">{{ __('Change the words guests get. Click a grey fill-in to add it where your cursor is; it’s swapped for the real details when the message goes. Leave a box as it is to keep our wording. Buttons, times, deposits and links are added for you.') }}</p>
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('app.design.messages.save', $r) }}" data-wording>@csrf
  <h2>{{ __('Emails') }}</h2>
  @foreach (Wording::EMAILS as $key => $def)
    @php $mine = $wording[$key] ?? []; $fills = Wording::fillsFor($def); @endphp
    <details class="card wd" @if ($loop->first) open @endif>
      <summary><b>{{ $def['label'] }}</b> <small class="muted">{{ $def['when'] }}</small>@if ($mine)<span class="pill">{{ __('Changed') }}</span>@endif</summary>
      <div class="wd-fills">@foreach ($fills as $fk => $fl)<button type="button" class="chip wd-fill" data-fill="{{ '{' . $fk . '}' }}" title="{{ $fl }}">{{ '{' . $fk . '}' }}</button>@endforeach</div>
      <label class="field"><span>{{ __('Subject') }}</span><input name="email[{{ $key }}][subject]" value="{{ old("email.$key.subject", $mine['subject'] ?? $def['subject']) }}" maxlength="150" data-default="{{ $def['subject'] }}"></label>
      <label class="field"><span>{{ __('Big heading') }}</span><input name="email[{{ $key }}][heading]" value="{{ old("email.$key.heading", $mine['heading'] ?? $def['heading']) }}" maxlength="200" data-default="{{ $def['heading'] }}"></label>
      <label class="field"><span>{{ __('Message under it') }} <small>{{ __('(optional)') }}</small></span><textarea name="email[{{ $key }}][text]" rows="2" maxlength="1500" data-default="{{ $def['text'] }}">{{ old("email.$key.text", array_key_exists('text', $mine) ? $mine['text'] : $def['text']) }}</textarea></label>
      <div class="row" style="gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-ghost btn-sm" data-reset>{{ __('Back to our wording') }}</button>
        <button type="submit" class="btn btn-ghost btn-sm" formaction="{{ route('app.design.messages.test', $r) }}" name="key" value="{{ $key }}" title="{{ __('Saved wording only: save first') }}">{{ __('Email me a test') }}</button>
      </div>
    </details>
  @endforeach

  <h2 style="margin-top:26px">{{ __('Text messages') }}</h2>
  <p class="muted" style="margin-top:0">{{ __('Each text is up to 160 characters; longer ones are sent as 2 or more texts, and each counts towards your plan. Curly quotes and emoji make a text cost more, so we send plain quotes.') }}</p>
  @foreach (Wording::SMS as $key => $def)
    @php $val = old("sms.$key", $smsWording[$key] ?? $def['text']); @endphp
    <div class="card wd">
      <div><b>{{ $def['label'] }}</b> <small class="muted">{{ $def['when'] }}</small>@if (isset($smsWording[$key]))<span class="pill">{{ __('Changed') }}</span>@endif</div>
      <div class="wd-fills">@foreach ($def['fills'] as $fk => $fl)<button type="button" class="chip wd-fill" data-fill="{{ '{' . $fk . '}' }}" title="{{ $fl }}">{{ '{' . $fk . '}' }}@if (in_array($fk, $def['need'], true)) *@endif</button>@endforeach</div>
      <textarea name="sms[{{ $key }}]" rows="2" maxlength="480" data-sms data-default="{{ $def['text'] }}">{{ $val }}</textarea>
      <div class="wd-count muted" data-count></div>
      @if ($def['need'])<small class="muted">{{ __('* must stay in, so guests can :v1.', ['v1' => (in_array('link', $def['need'], true) ? 'open the link' : 'reply')]) }}</small>@endif
      <div><button type="button" class="btn btn-ghost btn-sm" data-reset>{{ __('Back to our wording') }}</button></div>
    </div>
  @endforeach
  <div class="wd-save"><button class="btn btn-primary btn-lg">{{ __('Save emails and texts') }}</button></div>
</form>
<script>
(function () {
  var sample = @json($sample), form = document.querySelector('[data-wording]'), lastBox = null;
  var GSM = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€";
  function plain(s) { return s.replace(/[’‘]/g, "'").replace(/[“”]/g, '"').replace(/[–—]/g, '-').replace(/…/g, '...'); }
  function count(box) {
    var t = plain(box.value.replace(/\{(\w+)\}/g, function (m, k) { return sample[k] !== undefined ? String(sample[k]) : m; })).replace(/\s+/g, ' ').trim();
    var uni = false, extra = 0;
    for (var i = 0; i < t.length; i++) { var ch = t[i]; if (GSM.indexOf(ch) < 0) { uni = true; break; } if ('^{}\\[~]|€'.indexOf(ch) > -1) { extra++; } }
    var len = uni ? t.length : t.length + extra, parts = uni ? (len <= 70 ? 1 : Math.ceil(len / 67)) : (len <= 160 ? 1 : Math.ceil(len / 153));
    var out = box.parentNode.querySelector('[data-count]');
    out.textContent = 'About ' + len + ' characters with real details · ' + parts + (parts === 1 ? ' text' : ' texts') + (uni ? ' · contains special characters (emoji or symbols), so fewer fit in each text' : '');
    out.classList.toggle('wd-warn', parts > 1 || uni);
  }
  form.addEventListener('focusin', function (e) { if (e.target.matches('input, textarea')) { lastBox = e.target; } });
  form.addEventListener('click', function (e) {
    var f = e.target.closest('[data-fill]');
    if (f) {
      var wrap = f.closest('.wd'), box = lastBox && wrap.contains(lastBox) ? lastBox : wrap.querySelector('textarea, input[name$="[heading]"]');
      var v = f.getAttribute('data-fill'), st = box.selectionStart ?? box.value.length, en = box.selectionEnd ?? box.value.length;
      box.value = box.value.slice(0, st) + v + box.value.slice(en); box.focus(); box.selectionStart = box.selectionEnd = st + v.length;
      if (box.hasAttribute('data-sms')) { count(box); }
      return;
    }
    var rs = e.target.closest('[data-reset]');
    if (rs) { rs.closest('.wd').querySelectorAll('[data-default]').forEach(function (b) { b.value = b.getAttribute('data-default'); if (b.hasAttribute('data-sms')) { count(b); } }); }
  });
  form.querySelectorAll('[data-sms]').forEach(function (b) { count(b); b.addEventListener('input', function () { count(b); }); });
})();
</script>
@endsection
