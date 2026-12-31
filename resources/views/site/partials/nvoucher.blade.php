{{--
  Buying a gift voucher on the website's own page: the voucher picked on the cards, who it's for, then the secure
  payment page. BookSuite makes the voucher, through this page's address, exactly as on its voucher page.
--}}
@php
  $vcChoice = (string) request('choice');
  $vcExp = $r->voucherExperiences();
  $vcTitle = null; $vcPence = null;
  if (preg_match('/^e(\d+)$/', $vcChoice, $vm) && isset($vcExp[(int) $vm[1]])) { [$vcTitle, $vcPence] = $vcExp[(int) $vm[1]]; }
  elseif (ctype_digit($vcChoice) && in_array((int) $vcChoice, $r->voucherAmounts(), true)) { $vcPence = (int) $vcChoice; }
  $vcCustom = $vcChoice === 'custom' && $r->setting('voucher_custom');
  $vcBack = $bookingUrl('vouchers') ?? '#';
  $vcFake = $demo || $preview;
@endphp
@if (! $r->sellsVouchers())
  <p class="mform-ok">{{ __('Gift vouchers aren’t on sale online just now.') }}@if ($r->phone) {{ __('Please call us on :v1.', ['v1' => $r->phone]) }}@endif</p>
@elseif (! $vcPence && ! $vcCustom)
  <p class="mform-ok">{{ __('Choose a voucher first.') }} <a href="{{ $vcBack }}">{{ __('See the vouchers') }}</a></p>
@else
<div class="nstep">
  <div class="nstep-sum">
    <div><span class="nb-lbl">{{ __('Your voucher') }}</span><b>{{ $vcCustom ? __('Your own amount') : ($vcTitle ? $vcTitle . ' · ' : '') . \App\Models\Booking::money($vcPence) . ($vcTitle ? '' : ' ' . __('to spend')) }}</b></div>
    <a class="btn line" href="{{ $vcBack }}">{{ __('Change') }}</a>
  </div>
  <form class="mform" method="post" action="{{ $vcFake ? '#' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}" data-vform @if ($vcFake) onsubmit="event.preventDefault();this.querySelector('.mform-demo').hidden=false" @endif>
    @unless ($vcFake)@csrf @endunless
    <input type="hidden" name="choice" value="{{ $vcChoice }}">
    @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif
    @if ($vcCustom)<label><span>{{ __('Amount (:v1 to :v2)', ['v1' => \App\Models\Booking::money(1000), 'v2' => \App\Models\Booking::money(50000)]) }}</span><input name="custom" type="number" min="10" max="500" step="1" required value="{{ old('custom') }}"></label>@endif
    <div class="co-seg" role="radiogroup">
      <label><input type="radio" name="for" value="them" @checked(old('for', 'them') === 'them')> <span>{{ __('Send it to someone') }}</span></label>
      <label><input type="radio" name="for" value="me" @checked(old('for') === 'me')> <span>{{ __('Send it to me') }}</span></label>
    </div>
    <div class="mform-row">
      <label><span>{{ __('Your name') }}</span><input name="buyer_name" required maxlength="120" autocomplete="name" value="{{ old('buyer_name') }}"></label>
      <label><span>{{ __('Your email') }}</span><input name="buyer_email" type="email" required maxlength="190" autocomplete="email" value="{{ old('buyer_email') }}"></label>
    </div>
    <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
    @include('site.partials.naddress', ['baStyle' => 'site'])
    <div data-them class="mform" style="max-width:none">
      <div class="mform-row">
        <label><span>{{ __('Their name') }}</span><input name="recipient_name" maxlength="120" value="{{ old('recipient_name') }}"></label>
        <label><span>{{ __('Their email') }}</span><input name="recipient_email" type="email" maxlength="190" value="{{ old('recipient_email') }}"></label>
      </div>
      <label><span>{{ __('A message for them (optional)') }}</span><textarea name="message" rows="3" maxlength="500">{{ old('message') }}</textarea></label>
      <label><span>{{ __('Send it on (optional, or leave empty to send now)') }}</span><input name="send_on" type="date" min="{{ now()->format('Y-m-d') }}" value="{{ old('send_on') }}"></label>
    </div>
    <p class="nstep-small">{{ __('Vouchers are valid for :v1 months and can be used over more than one visit. You’ll pay securely on the next page.', ['v1' => max(6, (int) $r->setting('voucher_months'))]) }}</p>
    <button class="btn" type="submit">{{ __('Continue to payment') }}</button>
    @if ($vcFake)<p class="mform-demo" hidden>{{ __('This is a demo, so nothing was bought.') }}</p>@endif
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var f = document.querySelector('[data-vform]'); if (!f) { return; }
  var them = f.querySelector('[data-them]');
  function sync() { var on = (f.querySelector('input[name=for]:checked') || {}).value !== 'me'; them.hidden = !on; them.querySelectorAll('input[name=recipient_name], input[name=recipient_email]').forEach(function (i) { i.required = on; }); }
  f.addEventListener('change', sync); sync();
});
</script>
@endif
@include('site.partials.nstep')
