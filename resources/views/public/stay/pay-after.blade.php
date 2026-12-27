{{-- The payment part of checkout. Needs $r, $payMode, $nonref (any non-refundable rate), $freeUntil, $terms. --}}
<div class="rp-pay">
  <p data-duetext>@if ($nonref && $payMode !== 'arrival')<b>{{ __('Pay now to confirm.') }}</b> {{ __('Non-refundable rates are paid in full.') }}
  @elseif ($payMode === 'deposit')<b>{{ __('Pay a deposit now') }}</b>{{ __(', the rest before you arrive or on arrival.') }}
  @elseif ($payMode === 'full')<b>{{ __('Pay now') }}</b> {{ __('to confirm.') }}
  @elseif ($payMode === 'guarantee')<b>{{ __('Nothing to pay now.') }}</b> {{ __('We’ll ask for a card to guarantee your stay; it’s only charged if you don’t arrive or cancel late.') }}
  @else<b>{{ __('Nothing to pay now.') }}</b> {{ __('You pay when you stay.') }}@endif</p>
  @if ($payMode !== 'arrival')<p class="muted" style="font-size:13.5px">{{ __('Card payments are taken on Stripe’s secure page. We never see your card number.') }}</p>@endif
  @if ($terms)<p class="muted" style="font-size:13.5px">{{ $terms }}</p>@elseif ($freeUntil && ! $nonref)<p class="muted" style="font-size:13.5px">{{ __('Free cancellation until :v1.', ['v1' => ($freeUntil)]) }}</p>@endif
  @if ($r->setting('stays_policy'))<p class="muted" style="font-size:13.5px">{{ $r->setting('stays_policy') }}</p>@endif
</div>
<input type="hidden" name="terms" value="1">
<button class="rp-reserve rp-paynow">{{ in_array($payMode, ['arrival', 'guarantee'], true) && ! $nonref ? ($payMode === 'guarantee' ? __('Book and add card') : __('Confirm booking')) : __('Pay now') }}</button>
<p class="rp-agree">{{ __('By completing your booking, you agree to the booking terms above and the') }} <a href="{{ route('public.legal', [$r, 'privacy']) }}" target="_blank" rel="noopener">{{ __('privacy notice') }}</a>.</p>
