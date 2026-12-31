@extends('layouts.bare')
@section('title', 'Your basket · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php
  $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $url = fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p);
  $grand = collect($items)->sum(fn ($i) => $i['quote']['total']);
  $last = end($items);
  $more = route('public.stay.search', [$r, 'arrival' => $last['arrival']->format('Y-m-d'), 'nights' => $last['d']['nights'], 'adults' => $last['d']['adults'], 'children' => $last['d']['children'] ?? 0] + ($embed ? ['embed' => 1] : []));
  $nonref = collect($items)->contains(fn ($i) => $i['package']?->nonrefundable);
  $kind = $nonref && $payMode !== 'arrival' ? 'mixed' : ($payMode === 'deposit' ? 'deposit' : ($payMode === 'full' ? 'full' : 'none'));
  $cancelDays = (int) $r->setting('stays_cancel_days');
  $freeUntil = $cancelDays >= 0 ? collect($items)->min(fn ($i) => $i['arrival'])->subDays($cancelDays)->format(\App\Support\Region::fmt('D j M Y')) : null;
@endphp
@unless ($embed ?? false)@include('public.partials.venue-head')@endunless
<style>.rp-rname { display: grid; gap: 4px; margin-top: 10px; font-size: 14px; } .rp-rname input { padding: 10px 12px; border: 1px solid #e0dbd3; border-radius: 10px; font: inherit; } .rp-bitem > div { min-width: 0; flex: 1; } .rp-bitem .rc-tlbl small, .rp-rname small { display: inline; } .rp-bitem .rc-guest .rc-name span { font-size: 14px; }</style>
<div class="rp{{ $embed ? ' embed' : '' }}">
  @if ($r->setting('stays_notice'))<div class="rp-notice">{{ $r->setting('stays_notice') }}</div>@endif
  <div class="rp-wide">
    <h1 class="rp-big" style="margin-bottom:18px">{{ __('Your basket total is') }} <span data-grand style="color:inherit">{{ $m($grand) }}</span></h1>
    <div class="rp-basketbtns"><a class="rp-ghostbtn" href="{{ $more }}">{{ __('Continue shopping') }}</a><a class="rp-reserve" href="#checkout">{{ __('Checkout') }}</a></div>
    @if (session('basket_gone'))<p class="notice notice-warn">{{ session('basket_gone') }}</p>@endif
    @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('public.stay.checkout.post', $r) }}" @if ($embed) target="_top" @endif id="checkout" data-pay data-spa="{{ app(\App\Http\Controllers\Public\LeisureController::class)->basketPayNow($r)[1] }}" data-paykind="none"
      data-items="{{ json_encode(collect($items)->map(fn ($i) => ['total' => $i['quote']['total'], 'due' => $i['due']])->values()) }}"
      @if ($express) data-pk="{{ app(\App\Services\Payments::class)->publishable($r) }}" data-acct="{{ app(\App\Services\Payments::class)->direct($r) ? $r->connect_id : '' }}" data-currency="{{ strtolower(\App\Support\Region::stripeCurrency($r)) }}" @endif>@csrf
      <div class="rp-check">
        <div class="rp-checkform">
          <h2 class="rp-num" style="margin-top:0">{{ __('Your basket') }}</h2>
          @foreach ($items as $bi => $it)
            <div class="rp-bitem">
              @if ($it['type']->photos)<img src="{{ $url($it['type']->photos[0]) }}" alt="">@else<span class="rp-xnoimg"></span>@endif
              <div><b>{{ $it['type']->name }}{{ $it['unit'] ? ' · ' . $it['unit']->name : '' }}</b>
                <small>{{ $it['package']?->name ?? __('Room only') }}{{ $it['package']?->nonrefundable ? ' (non-refundable)' : '' }}</small>
                <small>{{ $it['arrival']->format(\App\Support\Region::fmt('D j M')) }} – {{ $it['departure']->format(\App\Support\Region::fmt('D j M')) }}</small>
                <small>{{ $it['d']['adults'] }} {{ (int) $it['d']['adults'] === 1 ? 'adult' : 'adults' }}{{ ! empty($it['d']['children']) ? ', ' . $it['d']['children'] . ' children' : '' }}</small>
                @foreach ($it['quote']['extras'] as $x)<small>{{ $x['name'] }}</small>@endforeach
                @php $rcPk = $it['package'] ?? null; $rcCh = $rcPk && $rcPk->treatments_each > 0 ? $rcPk->treatmentChoices() : collect(); $g = (int) $it['d']['adults'] + (int) ($it['d']['children'] ?? 0); @endphp
                <label class="rc-name rp-rname"><span>{{ $rcCh->isNotEmpty() ? __('Main guest') : __('Name of the guest staying in this room') }} <small>{{ __('(optional)') }}</small></span><input name="room_names[{{ $bi }}]" maxlength="120" value="{{ old('room_names.' . $bi, $it['d']['staying_name'] ?? '') }}"></label>
                @include('partials.stay-guests', ['i' => $bi, 'rcPk' => $rcPk, 'rcCh' => $rcCh, 'g' => $g])
              </div>
              <span class="rp-bprice">{{ $m($it['quote']['total']) }}<button type="submit" class="rp-ghostlink" formaction="{{ route('public.stay.basket.remove', [$r, $bi]) }}" formnovalidate>{{ __('Remove') }}</button></span>
            </div>
          @endforeach
          @include('partials.stay-more', ['part' => 'tiles', 'items' => $items])
          <h2 class="rp-big" style="text-align:left;font-size:32px;margin:34px 0 0">{{ __('Checkout.') }} <span>{{ __('Confirm & pay') }}</span></h2>
          @include('public.stay.pay-fields')
          <h2 class="rp-num"><i>2.</i> {{ __('Payment') }}</h2>
          @include('public.stay.pay-after', ['terms' => null])
        </div>
        <aside class="rp-sum">
          @foreach ($items as $it)
            @php $own = collect($it['quote']['extras'] ?? [])->filter(fn ($x) => is_numeric($x['id'] ?? null) && ($x['pence'] ?? 0) > 0); @endphp
            <p class="rp-sumline"><span>{{ $it['type']->name }} · {{ $it['arrival']->format(\App\Support\Region::fmt('j M')) }}</span><span>{{ $m($it['quote']['total'] - $own->sum('pence')) }}</span></p>
            @foreach ($own as $x)<p class="rp-sumline" style="font-size:14px"><span>+ {{ ($x['qty'] ?? 1) > 1 ? $x['qty'] . ' × ' : '' }}{{ $x['name'] }}</span><span>{{ $m($x['pence']) }}</span></p>@endforeach
          @endforeach
          @include('public.stay.voucher-box')
          <p class="rp-vline" data-vline hidden>{{ __('Gift voucher') }} <span data-vamount></span></p>
          <p class="rp-total">{{ __('Total') }} <b data-grand>{{ $m($grand) }}</b></p>
          <p class="rp-due" data-dueline @if (! collect($items)->sum('due')) hidden @endif>{{ __('Due now') }} <b data-due>{{ $m(collect($items)->sum('due')) }}</b></p>
        </aside>
      </div>
    </form>
    @include('partials.stay-more', ['part' => 'forms', 'items' => $items, 'moreAction' => route('public.stay.basket.extra', $r), 'moreHidden' => null, 'formId' => 'checkout'])
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
@if ($express)<script src="https://js.stripe.com/v3/"></script>@endif
<script src="{{ asset('assets/staypay.js') }}?v={{ @filemtime(public_path('assets/staypay.js')) }}"></script>
@endsection
