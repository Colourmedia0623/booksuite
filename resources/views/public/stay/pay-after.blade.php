{{-- The payment part of checkout. Needs $r, $payMode, $nonref (any non-refundable rate), $freeUntil, $terms. --}}
<div class="rp-pay">
  <p data-duetext>@if ($nonref && $payMode !== 'arrival')<b>Pay now to confirm.</b> Non-refundable rates are paid in full.
  @elseif ($payMode === 'deposit')<b>Pay a deposit now</b>, the rest before you arrive or on arrival.
  @elseif ($payMode === 'full')<b>Pay now</b> to confirm.
  @elseif ($payMode === 'guarantee')<b>Nothing to pay now.</b> We’ll ask for a card to guarantee your stay; it’s only charged if you don’t arrive or cancel late.
  @else<b>Nothing to pay now.</b> You pay when you stay.@endif</p>
  @if ($payMode !== 'arrival')<p class="muted" style="font-size:13.5px">Card payments are taken on Stripe’s secure page. We never see your card number.</p>@endif
  @if ($terms)<p class="muted" style="font-size:13.5px">{{ $terms }}</p>@elseif ($freeUntil && ! $nonref)<p class="muted" style="font-size:13.5px">Free cancellation until {{ $freeUntil }}.</p>@endif
  @if ($r->setting('stays_policy'))<p class="muted" style="font-size:13.5px">{{ $r->setting('stays_policy') }}</p>@endif
</div>
<input type="hidden" name="terms" value="1">
<button class="rp-reserve rp-paynow">{{ in_array($payMode, ['arrival', 'guarantee'], true) && ! $nonref ? ($payMode === 'guarantee' ? 'Book and add card' : 'Confirm booking') : 'Pay now' }}</button>
<p class="rp-agree">By completing your booking, you agree to the booking terms above and the <a href="{{ route('public.legal', [$r, 'privacy']) }}" target="_blank" rel="noopener">privacy notice</a>.</p>
