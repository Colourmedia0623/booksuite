@extends('layouts.app')
@section('title', __('Shop settings'))
@section('heading', __('Shop settings'))
@php $r = $restaurant; @endphp
@section('content')
<form method="post" action="{{ route('app.shop.settings.save', $r) }}" style="max-width:820px">@csrf
  @php $tg = \App\Support\Region::of($r); @endphp
  <p class="notice" style="margin-bottom:14px">{{ $tg['tax'] }}: {{ $r->vatRegistered() ? 'registered' : __('not registered') }}{{ $r->vatRegistered() ? ' · prices shown ' . ['inc' => 'including ' . $tg['tax'], 'ex' => 'without ' . $tg['tax'], 'both' => 'with and without ' . $tg['tax']][$r->setting('tax_display') ?: 'inc'] . ' · new products at ' . ($r->setting('tax_default_product') ?? 0) . '%' : '' }}. <a href="{{ route('app.settings.tax', $r) }}">{{ __('Tax & VAT settings') }}</a></p>
  <div class="card">
    <h2>{{ __('Helping customers buy') }}</h2>
    <label class="switch" style="margin:0 0 10px"><input type="checkbox" name="shop_remind" value="1" @checked($s('shop_remind'))> {{ __('Remind customers who leave the checkout without paying (one email, an hour later)') }}</label>
    <label class="switch" style="margin:0 0 10px"><input type="checkbox" name="shop_alerts" value="1" @checked($s('shop_alerts'))> {{ __('“Email me when it’s back” on sold-out products') }}</label>
    <label class="switch" style="margin:0 0 10px"><input type="checkbox" name="shop_reviews" value="1" @checked($s('shop_reviews'))> {{ __('Let customers review what they bought (you approve each one)') }}</label>
    <label class="switch" style="margin:0"><input type="checkbox" name="shop_related" value="1" @checked($s('shop_related'))> {{ __('“You may also like” on product pages') }}</label>
  </div>
  <div class="card">
    <h2>{{ __('Orders') }}</h2>
    <label class="field" style="max-width:380px"><span>{{ __('Email new shop orders to') }} <small>{{ __('(optional)') }}</small></span><input type="email" name="shop_notify_email" value="{{ $r->setting('shop_notify_email') }}" placeholder="{{ $r->setting('notify_email') ?: $r->email }}"></label>
    <p class="muted" style="font-size:13px;margin:0">{{ __('Shop orders arrive under') }} <a href="{{ route('app.shop-orders', $r) }}">{{ __('Shop orders') }}</a>{{ __(', apart from the kitchen’s.') }}</p>
  </div>
  <div class="card">
    <h2>{{ __('Delivery and returns') }} <small class="muted">{{ __('(shown in your shops)') }}</small></h2>
    <label class="field"><span>{{ __('Delivery information') }}</span><textarea name="shop_terms" rows="3" maxlength="3000" placeholder="{{ __('e.g. We post Monday to Thursday so chilled goods don’t sit in a depot over the weekend.') }}">{{ $r->setting('shop_terms') }}</textarea></label>
    <label class="field" style="margin:0"><span>{{ __('Returns and refunds') }}</span><textarea name="shop_returns" rows="3" maxlength="3000" placeholder="{{ __('e.g. Food can’t be returned, but if anything arrives damaged, email us a photo within 48 hours and we’ll refund or replace it.') }}">{{ $r->setting('shop_returns') }}</textarea></label>
  </div>
  <button class="btn btn-primary">{{ __('Save shop settings') }}</button>
</form>
<div class="card" style="max-width:820px;margin-top:18px">
  <h2>{{ __('Also set up elsewhere') }}</h2>
  <ul style="line-height:1.9;margin:0;padding-left:18px">
    <li><a href="{{ route('app.products', [$r, 'tab' => 'shops']) }}">{{ __('Shops') }}</a>{{ __(': each shop’s collections, collection and postage prices.') }}</li>
    @if ($r->allows('deposits') || $r->connect_id)<li><a href="{{ route('app.settings.deposits', $r) }}">{{ __('Card payments (Stripe)') }}</a></li>@endif
    @if ($r->allows('loyalty'))<li><a href="{{ route('app.loyalty.settings', $r) }}">{{ __('Loyalty card') }}</a>{{ __(': points and the member discount at checkout.') }}</li>@endif
    @if ($r->allows('vouchers'))<li><a href="{{ route('app.vouchers', $r) }}">{{ __('Gift vouchers') }}</a>{{ __(': they work at the shop checkout too.') }}</li>@endif
    <li><a href="{{ route('app.design.messages', $r) }}">{{ __('Emails to customers') }}</a>{{ __(': order received, sent with tracking, refunded.') }}</li>
  </ul>
</div>
@endsection
