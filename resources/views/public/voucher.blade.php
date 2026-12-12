@extends('layouts.bare')
@section('title', 'Gift voucher · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} } @media print { .no-print, .powered { display: none !important; } .bookpage { background: #fff; padding: 0; } .bookcard { box-shadow: none; } }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Gift voucher</p></div>
    <div class="bookcard-body">
      @if (request('paid') && $v->status === 'active')<div class="notice notice-ok no-print">Payment received, thank you. {{ $v->recipient_email ? ($v->send_on && $v->send_on->isFuture() ? 'We’ll email it on ' . $v->send_on->format('j F') . '.' : 'We’ve emailed it to ' . ($v->recipient_name ?: $v->recipient_email) . '.') : 'We’ve emailed you a copy too.' }}</div>@endif
      @if ($v->status === 'pending_payment')
        <div class="notice notice-warn">This voucher hasn’t been paid for yet. If you’ve just paid, refresh in a minute.</div>
      @else
        <div class="voucher-card">
          <small>Gift voucher</small>
          <div class="vc-title">{{ $v->label() }}</div>
          @if ($v->title)<div class="muted">Worth {{ $v->value() }}</div>@endif
          @if ($v->recipient_name)<div style="margin-top:6px">For {{ $v->recipient_name }}@if ($v->buyer_name), from {{ $v->buyer_name }}@endif</div>@endif
          @if ($v->message)<p class="vc-msg">“{{ $v->message }}”</p>@endif
          <div class="vc-code">{{ $v->code }}</div>
          <div class="muted">Valid until {{ $v->expires_on->format('j F Y') }}</div>
          @if ($v->status !== 'active' || $v->balance_pence !== $v->value_pence)<div class="vc-status">{{ $v->statusLabel() }}@if ($v->status === 'active') · {{ $v->balance() }} left @endif</div>@endif
        </div>
        <p>Book a table, then show this code when you pay. It can be used over more than one visit until the value runs out. It can’t be exchanged for cash.</p>
        <p class="muted">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone) · {{ $r->phone }}@endif</p>
        <div class="row no-print" style="gap:10px;flex-wrap:wrap"><a class="btn btn-primary btn-lg" href="{{ $r->publicUrl() }}">Book a table</a><button class="btn btn-ghost btn-lg" type="button" onclick="window.print()">Print</button></div>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Vouchers by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@endsection
