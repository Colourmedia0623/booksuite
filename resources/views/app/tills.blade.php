@extends('layouts.app')
@section('title', __('Tills & cash-up'))
@section('heading', __('Tills & cash-up'))
@php use App\Models\Booking; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.till', $r) }}">{{ __('Open the till') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:760px">{{ __('Each till is a device you take payments on: the counter, the bar, a terrace. Each one cashes up on its own. On the device, open the till and tap the till name at the top to choose which one it is.') }}</p>

<div class="tillcards">
  @foreach ($tills as $t)
    @php $f = $now[$t->id]; @endphp
    <div class="card tillcard{{ $t->active ? '' : ' off' }}">
      <div class="row" style="justify-content:space-between;align-items:flex-start;gap:10px">
        <div><h2 style="margin:0">{{ $t->name }}</h2><small class="muted">{{ $t->active ? ($f ? 'Since ' . \Carbon\Carbon::parse($f['from'])->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M, H:i')) : '') : __('Not in use') }}</small></div>
        @if ($t->active)<a class="btn btn-primary btn-sm" href="{{ route('app.tills.cashup', [$r, $t]) }}">{{ __('Cash up') }}</a>@endif
      </div>
      @if ($f)
        <div class="tillnums">
          <div><b>{{ $m($f['taken']) }}</b><span>{{ __('Taken') }}</span></div>
          <div><b>{{ $m($f['methods']['card']['amount']) }}</b><span>{{ __('Card') }}</span></div>
          <div><b>{{ $m($f['methods']['cash']['amount']) }}</b><span>{{ __('Cash') }}</span></div>
          <div><b>{{ $f['sales']['bills'] }}</b><span>{{ __('Bills') }}</span></div>
        </div>
        @if ($f['open'])<p class="muted" style="font-size:13px;margin:6px 0 0">{{ __(':v1 :v2 still open.', ['v1' => ($f['open']), 'v2' => ($f['open'] === 1 ? 'bill' : 'bills')]) }}</p>@endif
      @endif
      <details style="margin-top:10px"><summary class="muted" style="cursor:pointer">{{ __('Change') }}</summary>
        <form method="post" action="{{ route('app.tills.update', [$r, $t]) }}" style="margin-top:10px">@csrf
          <div class="grid-2">
            <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ $t->name }}" maxlength="60" required></label>
            <label class="field"><span>{{ __('Cash float (') }}@cur)</span><input name="float" type="number" step="0.01" min="0" max="5000" value="{{ number_format($t->float_pence / 100, 2, '.', '') }}"></label>
          </div>
          <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="active" value="1" @checked($t->active)> {{ __('In use') }}</label>
          <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
        </form>
        @php $ps = (array) ($t->settings ?? []); @endphp
        <form method="post" action="{{ route('app.tills.printing', [$r, $t]) }}" style="margin-top:14px;border-top:1px solid var(--line);padding-top:12px">@csrf
          <p style="margin:0 0 8px;font-weight:700;font-size:13.5px">{{ __('This till’s screen') }}</p>
          <div class="grid-2">
            <label class="field"><span>{{ __('When the till opens') }}</span><select name="start">
              <option value="sale" @selected(($ps['start'] ?? 'sale') === 'sale')>{{ __('Start a new sale straight away') }}</option>
              <option value="tables" @selected(($ps['start'] ?? '') === 'tables')>{{ __('Show the tables') }}</option>
            </select></label>
            <label class="field"><span>{{ __('Menu') }}</span><select name="layout">
              <option value="buttons" @selected(($ps['layout'] ?? 'buttons') === 'buttons')>{{ __('A grid of tiles: menu, then category, then items') }}</option>
              <option value="side" @selected(($ps['layout'] ?? '') === 'side')>{{ __('Square category buttons down the left') }}</option>
              <option value="tabs" @selected(($ps['layout'] ?? '') === 'tabs')>{{ __('Categories as tabs along the top') }}</option>
            </select></label>
          </div>
          <label class="switch" style="margin-bottom:6px"><input type="checkbox" name="images" value="1" @checked($ps['images'] ?? true)> {{ __('Show pictures on the category tiles (from the dishes’ photos)') }}</label>
          <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="item_images" value="1" @checked($ps['item_images'] ?? true)> {{ __('Show each dish’s photo on its tile') }}</label>
          @php $sell = $ps['sells'] ?? null; @endphp
          <p style="margin:0 0 4px;font-weight:700;font-size:13.5px">{{ __('What this till sells') }}</p>
          <p class="muted" style="font-size:12.5px;margin:0 0 8px">{{ __('e.g. a spa till with just treatments and beauty products, and a bar till with just drinks.') }}</p>
          <input type="hidden" name="sells_set" value="1">
          <div class="spa-picks" style="margin-bottom:12px">
            @foreach ($menus as $mn)<label class="switch"><input type="checkbox" name="sells_menus[]" value="{{ $mn->id }}" @checked(! $sell || in_array($mn->id, $sell['menus'] ?? [], true))> {{ $mn->name }} <small class="muted">{{ __('menu') }}</small></label>@endforeach
            @foreach ($cats as $k => $label)<label class="switch"><input type="checkbox" name="sells_cats[]" value="{{ $k }}" @checked(! $sell || in_array($k, $sell['cats'] ?? [], true))> {{ $label }} <small class="muted">{{ __('products') }}</small></label>@endforeach
            @if ($r->allows('leisure'))<label class="switch"><input type="checkbox" name="sells_spa" value="1" @checked(! $sell || ($sell['spa'] ?? false))> {{ __('Spa treatments and bookings') }}</label>@endif
          </div>
          <p style="margin:0 0 8px;font-weight:700;font-size:13.5px">{{ __('Printing on this till') }}</p>
          <div class="grid-2">
            <label class="field"><span>{{ __('Receipts') }}</span><select name="receipt">
              <option value="ask" @selected(($ps['receipt'] ?? 'ask') === 'ask')>{{ __('Offer a receipt after payment') }}</option>
              <option value="auto" @selected(($ps['receipt'] ?? '') === 'auto')>{{ __('Print one every time') }}</option>
              <option value="off" @selected(($ps['receipt'] ?? '') === 'off')>{{ __('Don’t print receipts') }}</option>
            </select></label>
            <label class="field"><span>{{ __('Paper') }}</span><select name="width"><option value="80" @selected(($ps['width'] ?? 80) == 80)>{{ __('80 mm receipt roll') }}</option><option value="58" @selected(($ps['width'] ?? 80) == 58)>{{ __('58 mm receipt roll') }}</option></select></label>
          </div>
          <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="kitchen" value="1" @checked($ps['kitchen'] ?? false)> {{ __('Print a kitchen ticket when orders are sent from this till') }}</label>
          <button class="btn btn-ghost btn-sm">{{ __('Save screen, what it sells and printing') }}</button>
        </form>
      </details>
    </div>
  @endforeach
</div>

<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
<form class="card" method="post" action="{{ route('app.tills.store', $r) }}">@csrf
  <h2>{{ __('Add a till') }}</h2>
  @if ($max !== null)<p class="muted" style="margin-top:-4px;font-size:13.5px">{{ __('Your plan includes :v1 :v2.', ['v1' => ($max), 'v2' => ($max === 1 ? 'till' : 'tills')]) }}</p>@endif
  <div class="grid-2">
    <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="60" required placeholder="{{ __('e.g. Bar, Terrace, Front counter') }}"></label>
    <label class="field"><span>{{ __('Cash float (') }}@cur) <small>{{ __('(left in the drawer)') }}</small></span><input name="float" type="number" step="0.01" min="0" max="5000" placeholder="100.00"></label>
  </div>
  <button class="btn btn-primary">{{ __('Add till') }}</button>
</form>
<div>
  <form class="card" method="post" action="{{ route('app.tills.receipt', $r) }}">@csrf
    <h2>{{ __('On every receipt') }}</h2>
    <p class="muted" style="margin-top:-4px;font-size:13.5px">{{ __('Receipts print from the till through the tablet’s or PC’s normal printing, so any printer works, including receipt printers. Set the receipt printer as the device’s default printer.') }}</p>
    <div class="grid-2">
      <label class="field"><span>{{ __('VAT number') }} <small>{{ __('(if registered)') }}</small></span><input name="vat_number" maxlength="20" value="{{ $r->setting('vat_number') }}" placeholder="{{ __('GB123456789') }}"></label>
      <label class="field"><span>{{ __('Line at the bottom') }}</span><input name="receipt_footer" maxlength="200" value="{{ $r->setting('receipt_footer') }}" placeholder="{{ __('Thank you! Book again at …') }}"></label>
    </div>
    <button class="btn btn-ghost">{{ __('Save') }}</button>
  </form>
  <div class="card" style="margin-top:18px">
    <h2>{{ __('Card machines, printers and cash drawers') }}</h2>
    <p class="muted" style="margin-top:-4px;font-size:13.5px">{{ __('Link a card machine so the till sends the amount to it, add receipt, kitchen and bar printers, and open the cash drawer from the till.') }}</p>
    <a class="btn btn-ghost" href="{{ route('app.settings.devices', $r) }}">{{ __('Devices') }}</a>
  </div>
</div>
</div>

<div class="card" style="margin-top:18px">
  <h2>{{ __('Past cash-ups') }}</h2>
  @forelse ($reports as $z)
    <a class="row zrow" href="{{ route('app.zreport', [$r, $z]) }}">
      <span><b>Z{{ $z->number }}</b> · {{ $z->till?->name ?? __('Till') }} · {{ $z->to_at->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M, H:i')) }}</span>
      <span>{{ $m($z->data['taken'] ?? 0) }}@php $os = (int) ($z->data['over_short'] ?? 0); @endphp @if ($os !== 0)<small class="{{ $os < 0 ? 'neg' : 'pos' }}"> {{ __('· cash :v1 :v2', ['v1' => ($os < 0 ? 'short' : 'over'), 'v2' => ($m(abs($os)))]) }}</small>@endif</span>
    </a>
  @empty
    <p class="muted">{{ __('None yet. Cash up each till at the end of the day: count the drawer, and BookSuite checks it against what it expects.') }}</p>
  @endforelse
</div>
@endsection
