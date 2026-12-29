@extends('layouts.bare')
@section('title', __('Packages') . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} } body { background: #faf8f4; } .pkp { max-width: 1200px; margin: 0 auto; padding: 36px 20px 60px; } .pkp h1 { margin: 0 0 6px; font-size: 34px; } .pkp > p { margin: 0 0 24px; color: var(--w-muted); }</style>@endpush
@section('content')
<main class="pkp">
  <h1>{{ __('Packages') }}</h1>
  <p>{{ __('Breaks at :v1 with everything in one price. Choose a package, then your dates.', ['v1' => $r->name]) }}</p>
  @if ($packages->isEmpty())
    <p>{{ __('No packages just now.') }} <a href="{{ route('public.stay.search', $r) }}">{{ __('See the rooms') }}</a></p>
  @else
    @include('partials.package-cards', ['packages' => $packages,
      'urls' => fn ($pk) => ['show' => route('public.packages.show', [$r, $pk] + ($embed ? ['embed' => 1] : [])), 'cal' => route('public.packages.calendar', [$r, $pk]), 'rooms' => route('public.packages.rooms', [$r, $pk]), 'add' => route('public.packages.add', [$r, $pk])],
      'giftHref' => fn ($pk, $from) => $giftOn ? route('public.vouchers', [$r] + ($from && $r->setting('voucher_custom') ? ['choice' => 'custom', 'amount' => (int) ceil($from * 2 / 100), 'for' => $pk->name] : [])) : null])
  @endif
</main>
@endsection
