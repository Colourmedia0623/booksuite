{{--
  The order checkout, on the website's own page: the basket (kept in this browser by the order section), how and when,
  the guest's details, then send (or pay by card on the secure payment page). The order is made by BookSuite, through
  this page's address, exactly as on the order page.
--}}
@php
  $coModes = [];
  if ($r->ordersOpen('collection') && ($cd = $r->orderDays('collection'))) { $coModes['collection'] = $cd; }
  if ($r->ordersOpen('delivery') && ($dd = $r->orderDays('delivery'))) { $coModes['delivery'] = $dd; }
  // Ways to pay: by card into the venue's Stripe account, with PayPal into its PayPal account, or when collecting.
  $coCard = $r->takesOrderPayments();
  $coPP = \App\Services\PayPal::ready($r);
  $coPay = ($coCard || $coPP) ? $r->setting('order_pay') : 'later';
  $coWays = [];
  if ($coPay !== 'later' && $coCard) { $coWays['online'] = __('Pay now by card'); }
  if ($coPay !== 'later' && $coPP) { $coWays['paypal'] = __('Pay with PayPal'); }
  if ($coPay !== 'online' || ! $coWays) { $coWays['later'] = __('Pay when you collect'); }
  $coSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
  $coBack = $bookingUrl('order') ?? '#';
  // A business with a shop and no food to order (a salon): "Add more" goes back to the shop.
  if ($bookingUrl('shop') && ! $r->menus()->where('visible', true)->where('kind', '!=', 'products')->exists()) { $coBack = $bookingUrl('shop'); }
@endphp
<div class="nstep" data-ncheckout data-key="bs-site-cart-{{ $r->id }}" data-sym="{{ $coSym }}" data-fake="{{ ($demo || $preview) ? 1 : 0 }}" data-post="{{ $demo || $preview ? '' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}" data-days="{{ json_encode($coModes) }}">
  <div class="co-empty" data-empty hidden><p>{{ __('Your basket is empty.') }}</p><a class="btn" href="{{ $coBack }}">{{ __('See what’s on the menu') }}</a></div>
  <div class="co-grid" data-full hidden>
    <form class="mform" data-coform>
      @if (! $coModes)<p class="mform-err">{{ __('Online ordering is closed just now.') }}</p>@endif
      @if (count($coModes) > 1)
        <div class="co-seg" role="radiogroup">@foreach ($coModes as $mk => $_)<label><input type="radio" name="type" value="{{ $mk }}" @checked($loop->first)> <span>{{ $mk === 'delivery' ? __('Delivery') : __('Collection') }}</span></label>@endforeach</div>
      @else<input type="hidden" name="type" value="{{ array_key_first($coModes) ?: 'collection' }}">@endif
      <div data-addr hidden>
        <div class="mform-row">
          <label><span>{{ __('Address') }}</span><input name="address" maxlength="200" autocomplete="street-address"></label>
          <label><span>{{ \App\Support\Region::of($r)['postcode'] }}</span><input name="postcode" maxlength="12" autocomplete="postal-code"></label>
        </div>
      </div>
      <label><span data-daylbl>{{ __('Day') }}</span><select name="date" data-day></select></label>
      <div><span class="nb-lbl" data-timelbl>{{ __('Time') }}</span><div class="nb-times co-times" data-times></div><input type="hidden" name="time"></div>
      <div class="mform-row">
        <label><span>{{ __('Your name') }}</span><input name="name" required maxlength="120" autocomplete="name"></label>
        <label><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel"></label>
      </div>
      <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email"></label>
      <label><span>{{ __('Notes for the kitchen (optional)') }}</span><textarea name="notes" rows="2" maxlength="500"></textarea></label>
      @if (count($coWays) > 1)
        <div><span class="nb-lbl">{{ __('How would you like to pay?') }}</span><div class="co-seg co-pay">@foreach ($coWays as $wk => $wl)<label><input type="radio" name="pay" value="{{ $wk }}" @checked($loop->first)> <span>{{ $wl }}</span></label>@endforeach</div></div>
      @else<input type="hidden" name="pay" value="{{ array_key_first($coWays) }}">@endif
      <p class="mform-err" data-err role="alert" hidden></p>
      <button class="btn" type="submit" data-go data-l-online="{{ __('Pay and send order') }}" data-l-paypal="{{ __('Continue to PayPal') }}" data-l-later="{{ __('Send order') }}" @disabled(! $coModes)>{{ __('Send order') }}</button>
      @if ($demo || $preview)<p class="mform-demo" data-demo hidden>{{ __('This is a demo, so no order was sent.') }}</p>@endif
    </form>
    <aside class="co-basket">
      <span class="nb-lbl">{{ __('Your basket') }}</span>
      <div data-lines></div>
      <div class="co-total"><span>{{ __('Total') }}</span><b data-total></b></div>
      <p class="nstep-small">{{ __('Any delivery charge, discount or tip is added at the next step.') }}</p>
      <a class="btn line" href="{{ $coBack }}">{{ __('Add more') }}</a>
    </aside>
  </div>
  @if (request('cancelled'))<p class="mform-err" role="alert" style="margin-bottom:16px">{{ __('The payment wasn’t finished, so your order hasn’t been sent. Your basket is still here.') }}</p>@endif
  <div class="nstep-done" data-done @if (! request('paid')) hidden @endif data-paid="{{ request('paid') ? 1 : 0 }}"><h3>{{ __('Thank you, your order is in') }}</h3><p>{{ __('We’ve emailed your confirmation.') }}</p><a class="btn line" data-dmanage href="#">{{ __('Follow your order') }}</a></div>
</div>
@include('site.partials.nstep')
