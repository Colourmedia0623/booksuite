{{--
  The order checkout, on the website's own page: the basket (kept in this browser by the order section), how and when,
  the guest's details, then send (or pay by card on the secure payment page). The order is made by BookSuite, through
  this page's address, exactly as on the order page.
--}}
@php
  $coModes = [];
  if ($r->ordersOpen('collection') && ($cd = $r->orderDays('collection'))) { $coModes['collection'] = $cd; }
  if ($r->ordersOpen('delivery') && ($dd = $r->orderDays('delivery'))) { $coModes['delivery'] = $dd; }
  $coPay = $r->setting('order_pay');
  if (! $r->takesOrderPayments()) { $coPay = 'later'; }
  $coSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
  $coBack = $bookingUrl('order') ?? '#';
@endphp
<div class="nstep" data-ncheckout data-key="bs-site-cart-{{ $r->id }}" data-sym="{{ $coSym }}" data-fake="{{ ($demo || $preview) ? 1 : 0 }}" data-post="{{ $demo || $preview ? '' : SB::pageUrl($r, $page['slug'], $onHost) }}" data-days="{{ json_encode($coModes) }}">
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
      @if ($coPay === 'either')
        <div class="co-seg"><label><input type="radio" name="pay" value="online" checked> <span>{{ __('Pay now by card') }}</span></label><label><input type="radio" name="pay" value="later"> <span>{{ __('Pay when you collect') }}</span></label></div>
      @else<input type="hidden" name="pay" value="{{ $coPay === 'online' ? 'online' : 'later' }}">@endif
      <p class="mform-err" data-err role="alert" hidden></p>
      <button class="btn" type="submit" data-go @disabled(! $coModes)>{{ $coPay === 'later' ? __('Send order') : __('Pay and send order') }}</button>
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
  <div class="nstep-done" data-done hidden><h3>{{ __('Thank you, your order is in') }}</h3><p>{{ __('We’ve emailed your confirmation.') }}</p><a class="btn line" data-dmanage href="#">{{ __('Follow your order') }}</a></div>
</div>
@include('site.partials.nstep')
