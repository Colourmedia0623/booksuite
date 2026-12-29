{{--
  Checking out on the website's own page: every room in the booking (each checked and priced again), a name for who's
  staying in each, then the booking guest's details underneath. BookSuite books them all in one go.
--}}
@php
  $rcItems = app(\App\Http\Controllers\Public\StayController::class)->siteBasket($r);
  $rcBack = $bookingUrl('stay') ?? '#';
  $rcRemove = $demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('stay')]) : \App\Support\SiteBuilder::pageUrl($r, \App\Support\SiteBuilder::bookingSlug('stay'), $onHost);
  $rcFake = $demo || $preview;
  $rcMoney = fn (int $p) => preg_replace('/\.00$/', '', \App\Models\Booking::money($p));
  $rcTotal = array_sum(array_map(fn ($it) => (int) $it['quote']['total'], $rcItems));
@endphp
@if (session('basket_gone'))<p class="mform-err" role="alert">{{ session('basket_gone') }}</p>@endif
@if (! $rcItems)
  <p class="mform-ok">{{ __('Nothing in your booking yet.') }} <a href="{{ $rcBack }}">{{ __('Choose a room') }}</a></p>
@else
<div class="nstep rc-page"><div class="rc-layout">
  <form id="rc-form" class="mform" method="post" action="{{ $rcFake ? '#' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}" @if ($rcFake) onsubmit="event.preventDefault();this.querySelector('.mform-demo').hidden=false" @endif>
    @unless ($rcFake)@csrf @endunless
    <input type="hidden" name="checkout_basket" value="1">
    @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif

    <h3 class="rc-h">{{ count($rcItems) === 1 ? __('Your room') : __('Your :v1 rooms', ['v1' => count($rcItems)]) }}</h3>
    <div class="rc-rooms">
      @foreach ($rcItems as $i => $it)
        @php $t = $it['type']; $pic = collect((array) $t->photos)->first(); $g = (int) $it['d']['adults'] + (int) ($it['d']['children'] ?? 0); @endphp
        <div class="rc-room">
          @if ($pic)<img src="{{ \App\Support\SiteBuilder::photoUrl($pic) }}" alt="">@endif
          <div class="rc-in">
            <span class="nb-lbl">{{ __('Room :v1', ['v1' => $i + 1]) }}</span>
            <b>{{ $t->name }}</b>@if ($it['package'] ?? null)<span class="nstep-small">{{ __('Package: :v1', ['v1' => $it['package']->name]) }}</span>@endif
            <span class="nstep-small">{{ $it['arrival']->translatedFormat('D j M') }} – {{ $it['departure']->translatedFormat('D j M Y') }} · {{ (int) $it['d']['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => (int) $it['d']['nights']]) }} · {{ $g }} {{ $g === 1 ? __('guest') : __('guests') }}</span>
            @php $xs = collect($it['quote']['extras'] ?? [])->filter(fn ($x) => ($x['pence'] ?? 0) != 0); @endphp
            @if ($xs->isNotEmpty())<span class="nstep-small">{{ $xs->map(fn ($x) => ($x['qty'] ?? 1) > 1 ? $x['qty'] . ' × ' . $x['name'] : $x['name'])->implode(' · ') }}</span>@endif
            @php $rcPk = $it['package'] ?? null; $rcCh = $rcPk && $rcPk->treatments_each > 0 ? $rcPk->treatmentChoices() : collect(); @endphp
            <label class="rc-name"><span>{{ $rcCh->isNotEmpty() ? __('Main guest') : __('Name of the guest staying in this room') }}</span><input name="room_names[{{ $i }}]" maxlength="120" value="{{ old('room_names.' . $i, $it['d']['staying_name'] ?? '') }}" placeholder="{{ $i === 0 ? __('e.g. you, or the lead guest') : __('e.g. the lead guest in this room') }}"></label>
            @if ($rcCh->isNotEmpty())
              @for ($gi = 0; $gi < $g; $gi++)
                <div class="rc-guest">
                  @if ($gi > 0)<label class="rc-name"><span>{{ __('Guest :v1', ['v1' => $gi + 1]) }}</span><input name="guests[{{ $i }}][{{ $gi }}][name]" maxlength="80" value="{{ old('guests.' . $i . '.' . $gi . '.name') }}" placeholder="{{ __('Their name') }}"></label>@endif
                  <span class="rc-tlbl">{{ $rcPk->treatments_each === 1 ? __('Choose a treatment') : __('Choose :v1 treatments', ['v1' => $rcPk->treatments_each]) }}@if ($gi === 0) <small>{{ __('(main guest)') }}</small>@endif</span>
                  @if ($rcPk->treatments_each === 1)
                    <div class="rc-treats">@foreach ($rcCh as $sv)<label><input type="radio" name="guests[{{ $i }}][{{ $gi }}][treat][]" value="{{ $sv->id }}" required @checked(in_array($sv->id, (array) old('guests.' . $i . '.' . $gi . '.treat', [])))> <em>{{ $sv->duration_min }} min</em> {{ $sv->name }}</label>@endforeach</div>
                  @else
                    <div class="rc-treats">@for ($ti = 0; $ti < $rcPk->treatments_each; $ti++)<select name="guests[{{ $i }}][{{ $gi }}][treat][]" required><option value="">{{ __('Treatment :v1', ['v1' => $ti + 1]) }}</option>@foreach ($rcCh as $sv)<option value="{{ $sv->id }}" @selected((int) old('guests.' . $i . '.' . $gi . '.treat.' . $ti) === $sv->id)>{{ $sv->name }} ({{ $sv->duration_min }} min)</option>@endforeach</select>@endfor</div>
                  @endif
                </div>
              @endfor
              <p class="nstep-small" style="margin:0">{{ __('Treatments are booked for a time during your stay; we’ll confirm it with you.') }}</p>
            @endif
          </div>
          <div class="rc-side">
            <b>{{ $rcMoney((int) $it['quote']['total']) }}</b>
            <a class="rc-remove" href="{{ $rcBack }}?{{ http_build_query(['type' => $t->id, 'arrival' => $it['arrival']->format('Y-m-d'), 'nights' => (int) $it['d']['nights'], 'adults' => (int) $it['d']['adults'], 'children' => (int) ($it['d']['children'] ?? 0), 'edit' => $i] + (! empty($it['d']['package']) ? ['package' => (int) $it['d']['package']] : [])) }}">{{ __('Edit') }}</a>
            <button class="rc-remove" type="submit" form="rc-rm-{{ $i }}">{{ __('Remove') }}</button>
          </div>
        </div>
      @endforeach
    </div>
    <div class="rc-foot">
      <a class="btn line" href="{{ $rcBack }}?{{ http_build_query(['arrival' => $rcItems[0]['arrival']->format('Y-m-d'), 'nights' => (int) $rcItems[0]['d']['nights'], 'adults' => (int) $rcItems[0]['d']['adults'], 'children' => (int) ($rcItems[0]['d']['children'] ?? 0)]) }}">{{ __('+ Add another room') }}</a>
      <p class="rc-total">{{ __('Total') }} <b>{{ $rcMoney($rcTotal) }}</b></p>
    </div>

    <h3 class="rc-h">{{ __('Your details') }}</h3>
    <div class="mform-row">
      <label><span>{{ __('First name') }}</span><input name="first_name" required maxlength="60" autocomplete="given-name" value="{{ old('first_name') }}"></label>
      <label><span>{{ __('Last name') }}</span><input name="last_name" required maxlength="60" autocomplete="family-name" value="{{ old('last_name') }}"></label>
    </div>
    <div class="mform-row">
      <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
      <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
    </div>
    <label><span>{{ __('Address (optional)') }}</span><input name="address" maxlength="300" autocomplete="street-address" value="{{ old('address') }}"></label>
    <label><span>{{ __('Gift voucher code (optional)') }}</span><input name="voucher" maxlength="40" value="{{ old('voucher') }}"></label>
    <label class="mform-check"><input type="checkbox" name="news" value="1" @checked(old('news'))> <span>{{ __('Send me news and offers by email. I can unsubscribe at any time.') }}</span></label>
    <label class="mform-check"><input type="checkbox" name="terms" value="1" required> <span>{{ __('I agree to the booking terms.') }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Read them') }}</a>@endif</span></label>
    <p class="nstep-small">{{ __('If there’s anything to pay now, you’ll pay securely on the next page.') }}</p>
    <button class="btn" type="submit">{{ count($rcItems) === 1 ? __('Book this room') : __('Book these rooms') }}</button>
    @if ($rcFake)<p class="mform-demo" hidden>{{ __('This is a demo, so nothing was booked.') }}</p>@endif
  </form>
  @php
    $rcFirst = collect($rcItems)->min(fn ($it) => $it['arrival']->format('Y-m-d'));
    $rcLast = collect($rcItems)->max(fn ($it) => $it['departure']->format('Y-m-d'));
    $rcGuests = collect($rcItems)->sum(fn ($it) => (int) $it['d']['adults'] + (int) ($it['d']['children'] ?? 0));
    $rcPkgs = collect($rcItems)->pluck('package')->filter()->unique('id');
    $rcPic = $rcPkgs->first()?->photo ?? collect((array) $rcItems[0]['type']->photos)->first();
    $rcDate = fn ($ymd) => \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $ymd)->translatedFormat('j F Y');
  @endphp
  <aside class="rc-sum">
    <div class="rc-box">
      @if ($rcPic)<img src="{{ $rcPkgs->first()?->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($rcPic) : \App\Support\SiteBuilder::photoUrl($rcPic) }}" alt="">@endif
      <b class="rc-title">{{ $rcPkgs->isNotEmpty() ? $rcPkgs->pluck('name')->implode(', ') : (count($rcItems) === 1 ? $rcItems[0]['type']->name : __('Your stay')) }}</b>
      <span class="nstep-small">{{ $r->name }}</span>
      @if ($rcPkgs->count() === 1)
        <details class="rc-pk"><summary>{{ __('Show package details') }}</summary><ul>@foreach ($rcPkgs->first()->included() as [, $txt])<li>{{ $txt }}</li>@endforeach</ul></details>
      @endif
      <div class="rc-grid">
        <div><span>{{ __('Check-in') }}</span><b>{{ $rcDate($rcFirst) }}</b><small>{{ __('From :v1', ['v1' => $r->setting('stays_checkin') ?: '15:00']) }}</small></div>
        <div><span>{{ __('Check-out') }}</span><b>{{ $rcDate($rcLast) }}</b><small>{{ __('Until :v1', ['v1' => $r->setting('stays_checkout') ?: '11:00']) }}</small></div>
        <div><span>{{ __('Guests') }}</span><b>{{ $rcGuests }} {{ $rcGuests === 1 ? __('person') : __('people') }}</b></div>
        <div><span>{{ count($rcItems) === 1 ? __('Room') : __('Rooms') }}</span>@foreach (collect($rcItems)->groupBy(fn ($it) => $it['type']->name) as $nm => $grp)<b>{{ $grp->count() > 1 ? $grp->count() . ' × ' : '' }}{{ $nm }}</b>@endforeach</div>
      </div>
      <a class="rc-change" href="{{ $rcBack }}">{{ __('Change your booking') }}</a>
    </div>
    <div class="rc-box">
      <b class="rc-title">{{ __('Price summary') }}</b>
      @foreach ($rcItems as $it)
        @php $gg = (int) $it['d']['adults'] + (int) ($it['d']['children'] ?? 0); $nn = (int) $it['d']['nights']; @endphp
        <div class="rc-line"><span>{{ ($it['package'] ?? null)?->name ?? $it['type']->name }}<small>{{ $it['type']->name }} · {{ $gg }} {{ $gg === 1 ? __('person') : __('people') }}, {{ $nn === 1 ? __('1 night') : __(':v1 nights', ['v1' => $nn]) }}</small></span><b>{{ $rcMoney((int) $it['quote']['total']) }}</b></div>
      @endforeach
      <div class="rc-line rc-tot"><span>{{ __('Total') }}</span><b>{{ $rcMoney($rcTotal) }}</b></div>
    </div>
  </aside>
  </div>
  @foreach ($rcItems as $i => $it)
    <form id="rc-rm-{{ $i }}" method="post" action="{{ $rcRemove }}" hidden>@csrf<input type="hidden" name="basket_remove" value="{{ $i }}"><input type="hidden" name="then" value="basket"></form>
  @endforeach
</div>
<style>
.rc-page, .rc-page .mform { max-width: none; }
.rc-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 28px; align-items: start; }
.rc-sum { position: sticky; top: 90px; display: grid; gap: 16px; }
.rc-box { display: grid; gap: 8px; padding: 18px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); }
.rc-box img { width: 100%; height: 120px; object-fit: cover; border-radius: min(var(--r), 10px); }
.rc-title { font-size: 18px; }
.rc-pk summary { cursor: pointer; } .rc-pk ul { margin: 8px 0 0; padding-left: 18px; font-size: 14px; }
.rc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; border-top: 1px solid var(--line); padding-top: 12px; margin-top: 4px; }
.rc-grid span { display: block; font-size: 13px; opacity: .7; } .rc-grid b { display: block; font-size: 15px; } .rc-grid small { display: block; font-size: 13px; opacity: .7; }
.rc-change { font-size: 14px; color: inherit; }
.rc-line { display: flex; justify-content: space-between; gap: 10px; } .rc-line small { display: block; font-size: 13px; opacity: .7; }
.rc-tot { border-top: 1px solid var(--line); padding-top: 10px; margin-top: 4px; font-size: 20px; }
.rc-guest { display: grid; gap: 6px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--line); }
.rc-tlbl { font-size: 14px; font-weight: 600; } .rc-tlbl small { font-weight: 400; opacity: .7; }
.rc-treats { display: grid; gap: 6px; }
.rc-page .rc-treats label { display: flex !important; flex-direction: row; justify-content: flex-start; gap: 10px; align-items: center; font-size: 14.5px; margin: 0; }
.rc-page .rc-treats input[type=radio] { width: 18px; height: 18px; min-height: 0; padding: 0; margin: 0; flex: none; }
.rc-treats em { white-space: nowrap; font-style: normal; font-size: 12px; padding: 2px 8px; border-radius: 999px; background: var(--bg, #fff); border: 1px solid var(--line); }
.rc-treats select { padding: 9px 10px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); font: inherit; background: var(--bg, #fff); }
@media (max-width: 900px) { .rc-layout { grid-template-columns: 1fr; } .rc-sum { position: static; order: -1; } }
.rc-h { margin: 8px 0 0; font-size: 22px; font-weight: 500; }
.rc-rooms { display: grid; gap: 14px; }
.rc-room { display: grid; grid-template-columns: 130px 1fr auto; gap: 18px; padding: 16px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); align-items: start; }
.rc-room > img { width: 130px; height: 100px; object-fit: cover; border-radius: min(var(--r), 10px); }
.rc-in { display: grid; gap: 4px; min-width: 0; }
.rc-name { margin-top: 10px; }
.rc-side { display: grid; gap: 8px; justify-items: end; }
.rc-side b { font-size: 18px; }
.rc-remove { background: none; border: 0; padding: 0; color: inherit; opacity: .7; text-decoration: underline; cursor: pointer; font: inherit; font-size: 14px; }
.rc-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.rc-total { margin: 0; font-size: 18px; } .rc-total b { font-size: 22px; margin-left: 8px; }
@media (max-width: 640px) { .rc-room { grid-template-columns: 1fr auto; } .rc-room > img { display: none; } }
</style>
@endif
@include('site.partials.nstep')
