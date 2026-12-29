@extends('layouts.bare')
@section('title', $pk->name . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} } body { background: #faf8f4; } .pkp { max-width: 1200px; margin: 0 auto; padding: 30px 20px 60px; }</style>@endpush
@section('content')
<main class="pkp">
  @error('rooms')<p style="background:#f8e6e7;color:#8e2b2b;padding:10px 14px;border-radius:10px">{{ $message }}</p>@enderror
  @include('partials.package-detail', ['pk' => $pk, 'backUrl' => route('public.packages', [$r] + ($embed ? ['embed' => 1] : [])),
    'calUrl' => route('public.packages.calendar', [$r, $pk]), 'roomsUrl' => route('public.packages.rooms', [$r, $pk]), 'addUrl' => route('public.packages.add', [$r, $pk]),
    'giftUrl' => $pk->gift && $r->showsVouchers() ? route('public.vouchers', $r) : null])
</main>
@endsection
