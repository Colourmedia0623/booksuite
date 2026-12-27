@php
  // Gift voucher emails to guests: the voucher itself (gift / bought for yourself) and receipts for the buyer.
  $S = \App\Support\MailStyle::for($r);
  $fmt = fn ($d, $f) => $d->format(\App\Support\Region::fmt($f));
  $vTitle = (collect(\App\Support\DesignKit::resolve($r, 'voucher')['blocks'])->firstWhere('type', 'title')['text'] ?? '') ?: 'Gift voucher';
  if ($kind === 'gift') {
      $w ??= \App\Support\Wording::email($r, 'voucher_gift', ['name' => $v->recipient_name ?: 'there', 'from' => $v->buyer_name ?: __('Someone'), 'restaurant' => $r->name, 'value' => $v->value()]);
      $hi = $v->recipient_name ? \App\Support\Wording::greetName($v->recipient_name) : 'there';
      $heading = $w['heading']; $text = $w['text']; $kicker = __('A gift for you');
  } elseif ($kind === 'receipt_own') {
      $w ??= \App\Support\Wording::email($r, 'voucher_own', ['name' => $v->buyer_name, 'restaurant' => $r->name, 'value' => $v->value()]);
      $hi = \App\Support\Wording::greetName((string) $v->buyer_name); $heading = $w['heading']; $text = $w['text']; $kicker = __('Your gift voucher');
  } elseif ($kind === 'receipt_later') {
      $hi = \App\Support\Wording::greetName((string) $v->buyer_name); $kicker = __('Order confirmation');
      $heading = __('Thank you for your order'); $text = __('We’ll email the voucher to ') . ($v->recipient_name ?: $v->recipient_email) . __(' on ') . $fmt($v->send_on, 'l j F') . '.';
  } else {
      $hi = \App\Support\Wording::greetName((string) $v->buyer_name); $kicker = 'Order confirmation';
      $heading = __('Thank you for your order'); $text = __('We’ve emailed the voucher to ') . ($v->recipient_name ?: $v->recipient_email) . '.';
  }
  $show = in_array($kind, ['gift', 'receipt_own'], true) || ! $v->recipient_email;
@endphp
@extends('mail.pro', ['r' => $r, 'kicker' => $kicker, 'title' => $heading, 'preheader' => $v->label() . ' · ' . $v->value() . ' · code ' . $v->code])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ $heading }}</h1>
    <p style="{{ $S['p'] }}">{{ __('Dear :v1,', ['v1' => ($hi)]) }}</p>
    @if ($text)<p style="{{ $S['p'] }};white-space:pre-line">{{ $text }}</p>@endif
    @if ($kind === 'gift' && $v->message)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px"><tr><td style="border-left:3px solid {{ $S['accent'] }};background:{{ $S['soft'] }};padding:14px 18px;font-size:15px;line-height:1.6;font-style:italic;color:{{ $S['ink'] }}">“{{ $v->message }}”@if ($v->buyer_name)<div style="font-style:normal;font-size:13px;color:{{ $S['muted'] }};margin-top:6px">{{ __('From :v1', ['v1' => ($v->buyer_name)]) }}</div>@endif</td></tr></table>
    @endif
  </td></tr>

  {{-- The voucher --}}
  <tr><td style="padding:22px 40px 6px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:2px dashed {{ $S['accent'] }};border-radius:12px"><tr><td align="center" style="padding:26px 20px">
      <div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:{{ $S['accent'] }};font-weight:700">{{ $vTitle }}</div>
      <div style="font-size:28px;font-weight:800;margin:8px 0 2px;color:{{ $S['ink'] }}">{{ $v->label() }}</div>
      @if ($v->title)<div style="font-size:14px;color:{{ $S['muted'] }}">{{ __('Worth :v1', ['v1' => ($v->value())]) }}</div>@endif
      @if ($show)
        <div style="{{ $S['lbl'] }};margin-top:16px">{{ __('Voucher code') }}</div>
        <div style="font-size:22px;font-weight:800;letter-spacing:.14em;color:{{ $S['ink'] }}">{{ $v->code }}</div>
      @endif
      <div style="font-size:13px;color:{{ $S['muted'] }};margin-top:10px">{{ __('Valid until :v1', ['v1' => ($fmt($v->expires_on, 'j F Y'))]) }}</div>
    </td></tr></table>
  </td></tr>

  @if ($show)
  <tr><td style="padding:20px 40px 4px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $S['soft'] }};border-radius:10px"><tr><td style="padding:16px 20px;font-size:14px;line-height:1.6;color:{{ $S['ink'] }}">
      <div style="font-weight:700;margin-bottom:6px">{{ __('How to use it') }}</div>
      <div style="margin:3px 0">{{ __('• Book a table, then show this code when you pay.') }}</div>
      <div style="margin:3px 0">{{ __('• You can use it over more than one visit until the value runs out.') }}</div>
    </td></tr></table>
  </td></tr>
  @endif

  <tr><td align="center" style="padding:28px 40px 8px">
    @if ($show)<a href="{{ $v->url() }}" style="{{ $S['btn'] }}">{{ __('View or print the voucher') }}</a><div style="height:10px;line-height:10px">{{ __('') }}</div><a href="{{ $r->publicUrl() }}" style="{{ $S['btn2'] }}">{{ __('Book a table') }}</a>
    @else<a href="{{ $r->publicUrl() }}" style="{{ $S['btn'] }}">{{ __('Visit :v1', ['v1' => ($r->name)]) }}</a>@endif
  </td></tr>
  @include('mail.pro-contact', ['S' => $S])
@endsection
