@extends('layouts.bare')
@section('title', 'Gift voucher · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} } @media print { .no-print, .powered { display: none !important; } .bookpage { background: #fff; padding: 0; } .bookcard { box-shadow: none; } }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Gift voucher') }}</p></div>
    <div class="bookcard-body">
      @if (! empty($sample))<div class="notice no-print">{{ __('Sample voucher, to show your design.') }}</div>@endif
      @if (request('paid') && $v->status === 'active')<div class="notice notice-ok no-print">{{ __('Payment received, thank you. :v1', ['v1' => ($v->recipient_email ? ($v->send_on && $v->send_on->isFuture() ? 'We’ll email it on ' . $v->send_on->format(\App\Support\Region::fmt('j F')) . '.' : 'We’ve emailed it to ' . ($v->recipient_name ?: $v->recipient_email) . '.') : 'We’ve emailed you a copy too.')]) }}</div>@endif
      @if ($v->status === 'pending_payment')
        <div class="notice notice-warn">{{ __('This voucher hasn’t been paid for yet. If you’ve just paid, refresh in a minute.') }}</div>
      @else
        @include('public.partials.voucher-design')
        <div class="row no-print" style="gap:10px;flex-wrap:wrap"><a class="btn btn-primary btn-lg" href="{{ $r->publicUrl() }}">{{ __('Book a table') }}</a><button class="btn btn-ghost btn-lg" type="button" onclick="window.print()">{{ __('Print') }}</button></div>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Vouchers by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
@endsection
