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
<div class="nstep rc-page">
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
            <label class="rc-name"><span>{{ __('Name of the guest staying in this room') }}</span><input name="room_names[{{ $i }}]" maxlength="120" value="{{ old('room_names.' . $i, $it['d']['staying_name'] ?? '') }}" placeholder="{{ $i === 0 ? __('e.g. you, or the lead guest') : __('e.g. the lead guest in this room') }}"></label>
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
  @foreach ($rcItems as $i => $it)
    <form id="rc-rm-{{ $i }}" method="post" action="{{ $rcRemove }}" hidden>@csrf<input type="hidden" name="basket_remove" value="{{ $i }}"><input type="hidden" name="then" value="basket"></form>
  @endforeach
</div>
<style>
.rc-page, .rc-page > .mform { max-width: none; }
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
