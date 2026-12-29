{{--
  Package cards (Packages module): a ribbon, the name, chips for nights, meals and treatments, what's included line by line,
  more details, the price a person (with the usual price crossed out), "Buy as a gift voucher" and "Choose dates & book".
  Used on BookSuite's packages page and as a section on the venue's website.
  Needs: $packages (StayPackage collection), $urls(fn $pk => ['show' => its own page, 'cal', 'rooms', 'add' => for choosing dates]),
  $giftHref(fn $pk, $pence => url|null). "More details" opens a panel with everything grouped under headings.
--}}
@php
  $pkMoney = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
  $pkIcon = [
    'night' => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>',
    'meal' => '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10M17 3c-2 1.5-3 4-3 7h3v11"/>',
    'spa' => '<path d="M12 20c-4 0-8-3-8-7 3 0 6 1.5 8 4 2-2.5 5-4 8-4 0 4-4 7-8 7z"/><path d="M12 17c-2-2-3-5-2-9 1 1 2 1.5 2 1.5s1-.5 2-1.5c1 4 0 7-2 9z"/>',
    'drink' => '<path d="M8 3h8l-1 7a3 3 0 0 1-6 0zM12 13v7M8.5 21h7"/>',
    'leisure' => '<path d="M3 16c2 0 2-1.5 4.5-1.5S9.5 16 12 16s2.5-1.5 4.5-1.5S19 16 21 16M3 20c2 0 2-1.5 4.5-1.5S9.5 20 12 20s2.5-1.5 4.5-1.5S19 20 21 20"/><circle cx="12" cy="8" r="3"/>',
    'gift' => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8c-2-4-6-4-6-1s4 1 6 1zM12 8c2-4 6-4 6-1s-4 1-6 1z"/>',
    'tick' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
  ];
  $pkSvg = fn ($k) => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($pkIcon[$k] ?? $pkIcon['tick']) . '</svg>';
@endphp
@error('rooms')<p class="pk-err" role="alert">{{ $message }}</p>@enderror
<div class="pk-grid">
  @foreach ($packages as $pk)
    @php $from = $pk->fromPence(); $was = $pk->was_pence && $from && $pk->was_pence > $from ? (int) $pk->was_pence : null; $gift = $pk->gift ? $giftHref($pk, $from) : null; @endphp
    <article class="pk-card {{ $pk->badge ? 'pk-has-badge' : '' }}">
      @if ($pk->badge && isset(\App\Models\StayPackage::BADGES[$pk->badge]))<div class="pk-badge pk-b-{{ $pk->badge }}">{{ __(\App\Models\StayPackage::BADGES[$pk->badge]) }}</div>@endif
      <a class="pk-imglink" href="{{ $urls($pk)['show'] }}" aria-label="{{ $pk->name }}">@if ($pk->photo)<img class="pk-img" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($pk->photo) }}" alt="" loading="lazy">
      @else
        {{-- No picture yet: a plain panel with the package's main thing (a treatment, a meal, a drink or a night), so every card lines up. --}}
        @php $lead = collect($pk->included())->pluck(0); $lead = $lead->contains('spa') ? 'spa' : ($lead->contains('meal') ? 'meal' : ($lead->contains('drink') ? 'drink' : 'night')); @endphp
        <div class="pk-img pk-art pk-art-{{ $lead }}" aria-hidden="true">{!! str_replace(['width="17"', 'height="17"', 'stroke-width="1.7"'], ['width="64"', 'height="64"', 'stroke-width="1.2"'], $pkSvg($lead)) !!}</div>
      @endif</a>
      <div class="pk-in">
        <h3><a href="{{ $urls($pk)['show'] }}">{{ $pk->name }}</a></h3>
        <div class="pk-chips">@foreach ($pk->chips() as [$ic, $txt])<span>{!! $pkSvg($ic) !!}{{ $txt }}</span>@endforeach</div>
        <p class="pk-lbl">{{ __('What’s included') }}</p>
        <ul class="pk-list">@foreach ($pk->included() as [$ic, $txt])<li>{!! $pkSvg($ic) !!}<span>{{ $txt }}</span></li>@endforeach</ul>
        @if ($pk->discount > 0)<span class="pk-save-tag">{{ __('Save :v1%', ['v1' => rtrim(rtrim(number_format($pk->discount, 1), '0'), '.')]) }}</span>@endif
        <button type="button" class="pk-morebtn" data-pkopen="pkd-{{ $pk->id }}">{{ __('More details') }} <span aria-hidden="true">↗</span></button>
        <div class="pk-foot">
          <div class="pk-price">
            @if ($from)
              <small>{{ __('From') }} @if ($was)<s>{{ $pkMoney($was) }}</s>@endif</small>
              <b>{{ $pkMoney($from) }}</b>
              <small>{{ __('a person, sharing') }}</small>
              @if ($was)<span class="pk-saving">{{ __('Save :v1', ['v1' => $pkMoney($was - $from)]) }}</span>@endif
            @endif
          </div>
          <div class="pk-acts">
            @if ($gift)<a class="pk-gift" href="{{ $gift }}">{!! $pkSvg('gift') !!}{{ __('Buy as a gift voucher') }}</a>@endif
            <button type="button" class="pk-book" data-pkopen="pkb-{{ $pk->id }}">{{ __('Choose dates & book') }}</button>
          </div>
        </div>
      </div>
      <dialog class="pk-drawer" id="pkd-{{ $pk->id }}" aria-label="{{ $pk->name }}">
        <header><button type="button" data-pkclose aria-label="{{ __('Close') }}">✕</button><div><small>{{ __('Package') }}</small><b>{{ $pk->name }}</b></div></header>
        <div class="pk-dbody">
          @if ($pk->photo)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($pk->photo) }}" alt="">@endif
          <h3>{{ $pk->name }}</h3>
          <div class="pk-chips">@foreach ($pk->chips() as [$ic, $txt])<span>{!! $pkSvg($ic) !!}{{ $txt }}</span>@endforeach</div>
          @if ($pk->description)<p>{{ $pk->description }}</p>@endif
          @foreach ($pk->grouped() as $head => $lines)
            <p class="pk-lbl">{{ $head }}</p>
            <ul class="pk-list">@foreach ($lines as [$ic, $txt])<li>{!! $pkSvg($ic) !!}<span>{{ $txt }}</span></li>@endforeach</ul>
          @endforeach
          @if ($pk->discount > 0 || $pk->min_nights > 1 || $pk->stay_from || $pk->stay_to || $pk->terms || $pk->nonrefundable)
            <p class="pk-lbl">{{ __('Good to know') }}</p>
            <div class="pk-know">
              @if ($pk->discount > 0)<p>{{ __('You save :v1% on the room and everything in the package.', ['v1' => rtrim(rtrim(number_format($pk->discount, 1), '0'), '.')]) }}</p>@endif
              @if ($pk->min_nights > 1)<p>{{ __('Stays of :v1 nights or more.', ['v1' => $pk->min_nights]) }}</p>@endif
              @if ($pk->stay_from || $pk->stay_to)<p>{{ __('For stays') }} {{ $pk->stay_from ? __('from :v1', ['v1' => $pk->stay_from->translatedFormat('j M Y')]) : '' }} {{ $pk->stay_to ? __('until :v1', ['v1' => $pk->stay_to->translatedFormat('j M Y')]) : '' }}</p>@endif
              @if ($pk->terms)<p>{{ $pk->terms }}</p>@endif
              @if ($pk->nonrefundable)<p>{{ __('Non-refundable: paid in full when you book.') }}</p>@endif
            </div>
          @endif
          @if ($from)<div class="pk-price pk-dprice"><small>{{ __('From') }} @if ($was)<s>{{ $pkMoney($was) }}</s>@endif</small><b>{{ $pkMoney($from) }}</b><small>{{ __('a person, sharing') }}</small></div>@endif
        </div>
        <footer>
          @if ($gift)<a class="pk-gift" href="{{ $gift }}">{!! $pkSvg('gift') !!}{{ __('Buy as a gift voucher') }}</a>@else<span></span>@endif
          <button type="button" class="pk-book" data-pkswap="pkb-{{ $pk->id }}">{{ __('Choose dates & book') }}</button>
        </footer>
      </dialog>
      <dialog class="pk-drawer" id="pkb-{{ $pk->id }}" aria-label="{{ __('Choose dates') }}">
        <header><button type="button" data-pkclose aria-label="{{ __('Close') }}">✕</button><div><small>{{ __('Choose your dates') }}</small><b>{{ $pk->name }}</b></div></header>
        <div class="pk-dbody">@include('partials.package-booker', ['pk' => $pk, 'calUrl' => $urls($pk)['cal'], 'roomsUrl' => $urls($pk)['rooms'], 'addUrl' => $urls($pk)['add'], 'lazy' => true])</div>
      </dialog>
    </article>
  @endforeach
</div>
<script>
document.addEventListener('click', function (e) {
  var sw = e.target.closest('[data-pkswap]'); if (sw) { sw.closest('dialog').close(); }
  var o = sw || e.target.closest('[data-pkopen]');
  if (o) { var d = document.getElementById(o.dataset.pkswap || o.dataset.pkopen); if (d && d.showModal) { d.showModal(); var b = d.querySelector('[data-pdbook]'); if (b && window.pdBookerInit) { window.pdBookerInit(b); } } return; }
  if (e.target.closest('[data-pkclose]')) { e.target.closest('dialog').close(); return; }
  if (e.target.matches && e.target.matches('dialog.pk-drawer')) { e.target.close(); } // a click on the dimmed page
});
</script>
<style>
.pk-grid { --pk-accent: var(--accent, var(--brand, #1f5f5b)); --pk-on: var(--on-accent, var(--brand-ink, #fff)); --pk-ink: var(--ink, var(--w-text, #2b2f27)); --pk-muted: var(--muted, var(--w-muted, #6f7468)); --pk-line: var(--line, #e6e1d9);
  display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px; align-items: stretch; color: var(--pk-ink); }
.pk-card { display: flex; flex-direction: column; background: #fff; border: 1px solid var(--pk-line); border-radius: min(var(--r, 14px), 16px); overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
.pk-badge { text-align: center; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; padding: 7px 10px; }
.pk-b-best_seller { background: #f1d08f; color: #3b2a07; }
.pk-b-special_offer { background: #5e1f4a; color: #fff; }
.pk-b-new { background: #1f5f5b; color: #fff; }
.pk-b-limited { background: #8e2b2b; color: #fff; }
.pk-img { width: 100%; height: 190px; object-fit: cover; display: block; }
.pk-art { display: grid; place-items: center; background: #2f3a44; color: #efe6d8; border-bottom: 34px solid #6b4a33; height: 156px; }
.pk-art-spa { background: #3d4f4a; } .pk-art-meal { background: #2f3a44; } .pk-art-drink { background: #4a2f3d; } .pk-art-night { background: #2b3550; }
.pk-in { display: flex; flex-direction: column; gap: 10px; padding: 20px 22px 22px; flex: 1; }
.pk-in h3 { margin: 0; font-size: 22px; line-height: 1.2; font-weight: 500; color: var(--pk-ink); }
.pk-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.pk-chips span { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #f4f1ec; font-size: 13.5px; }
.pk-lbl { margin: 6px 0 0; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; color: var(--pk-muted); font-weight: 600; }
.pk-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; font-size: 14.5px; line-height: 1.4; }
.pk-list li { display: flex; gap: 9px; align-items: flex-start; } .pk-list svg { flex: none; margin-top: 1px; color: var(--pk-accent); }
.pk-save-tag { align-self: flex-start; background: #5e1f4a; color: #fff; font-size: 12px; font-weight: 700; padding: 4px 9px; border-radius: 6px; letter-spacing: .03em; }
.pk-err { background: #f8e6e7; color: #8e2b2b; padding: 10px 14px; border-radius: 10px; margin: 0 0 14px; }
.pk-imglink { display: block; } .pk-in h3 a { color: inherit; text-decoration: none; } .pk-in h3 a:hover { text-decoration: underline; }
.pk-morebtn { align-self: flex-start; background: none; border: 0; padding: 0; font: inherit; font-size: 14.5px; text-decoration: underline; cursor: pointer; color: inherit; }
.pk-drawer { position: fixed; inset: 0 0 0 auto; margin: 0; height: 100%; max-height: 100%; width: min(460px, 100%); max-width: 100%; padding: 0; border: 0; background: #faf8f4; color: var(--pk-ink, #2b2f27); display: none; flex-direction: column; box-shadow: -10px 0 30px rgba(0,0,0,.15); }
.pk-drawer[open] { display: flex; } .pk-drawer::backdrop { background: rgba(20,20,20,.45); }
.pk-drawer header { display: flex; gap: 14px; align-items: center; padding: 16px 20px; border-bottom: 1px solid var(--pk-line, #e6e1d9); background: #fff; }
.pk-drawer header button { background: none; border: 0; font-size: 20px; cursor: pointer; color: inherit; padding: 4px 6px; }
.pk-drawer header small { display: block; font-size: 12.5px; color: var(--pk-muted, #6f7468); } .pk-drawer header b { font-size: 17px; }
.pk-dbody { flex: 1; overflow: auto; padding: 20px 24px; display: grid; gap: 10px; align-content: start; }
.pk-dbody img { width: 100%; height: 200px; object-fit: cover; border-radius: 12px; }
.pk-dbody h3 { margin: 4px 0 0; font-size: 24px; font-weight: 500; } .pk-dbody > p { margin: 0; line-height: 1.5; }
.pk-dbody .pk-lbl { margin-top: 12px; }
.pk-know p { margin: 0 0 6px; font-size: 14px; color: var(--pk-muted, #6f7468); }
.pk-dprice { margin-top: 10px; }
.pk-drawer footer { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 20px; border-top: 1px solid var(--pk-line, #e6e1d9); background: #fff; }
.pk-more summary { cursor: pointer; text-decoration: underline; font-size: 14.5px; list-style: none; } .pk-more summary::-webkit-details-marker { display: none; }
.pk-more p { margin: 8px 0 0; font-size: 14px; color: var(--pk-muted); }
.pk-foot { margin-top: auto; padding-top: 14px; display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; flex-wrap: wrap; }
.pk-price { display: grid; gap: 1px; } .pk-price small { font-size: 13px; color: var(--pk-muted); } .pk-price s { margin-left: 4px; }
.pk-price b { font-size: 30px; line-height: 1.1; font-weight: 600; color: var(--pk-ink); }
.pk-saving { justify-self: start; margin-top: 6px; background: #f3e6ef; color: #5e1f4a; font-size: 12.5px; padding: 3px 8px; border-radius: 6px; }
.pk-acts { display: grid; gap: 10px; justify-items: end; }
.pk-gift { display: inline-flex; gap: 6px; align-items: center; color: var(--pk-ink); text-decoration: underline; font-size: 14.5px; }
.pk-book { display: inline-block; border: 0; cursor: pointer; font-family: inherit; background: var(--pk-accent); color: var(--pk-on); padding: 11px 20px; border-radius: var(--btn-r, 999px); font-weight: 600; text-decoration: none; font-size: 15px; }
.pk-book:hover { filter: brightness(.94); }
</style>
