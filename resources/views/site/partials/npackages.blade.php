{{--
  Packages on the website's own pages (Packages module): the package cards. "Choose dates & book" goes to the site's
  rooms page with the package chosen; "Buy as a gift voucher" to the site's gift vouchers page.
--}}
@php
  $npToday = $r->wallNow()->startOfDay();
  $npList = $r->stayPackages()->where('active', true)->orderBy('sort')->orderBy('id')->get()
      ->filter(fn ($p) => ! $p->stay_to || $p->stay_to->gte($npToday))->values();
  if ($limit ?? null) { $npList = $npList->take((int) $limit); }
  $npRooms = $bookingUrl('stay');
  $npGift = $r->showsVouchers() ? $bookingUrl('vouchers') : null;
@endphp
@if ($npList->isEmpty())
  <p class="muted">{{ __('No packages just now.') }}</p>
@else
  @include('partials.package-cards', ['packages' => $npList,
    'urls' => fn ($pk) => ['show' => ($bookingUrl('packages') ?? '#') . '?pkg=' . $pk->id,
      'cal' => $bsUrl(route('public.packages.calendar', [$r, $pk])), 'rooms' => $bsUrl(route('public.packages.rooms', [$r, $pk])), 'add' => $npRooms ?? '#'],
    'giftHref' => fn ($pk, $from) => $npGift ? $npGift . ($from && $r->setting('voucher_custom') ? '?' . http_build_query(['choice' => 'custom', 'amount' => (int) ceil($from * 2 / 100), 'for' => $pk->name]) : '') : null])
  @if (($limit ?? null) && $r->stayPackages()->where('active', true)->count() > $npList->count() && $bookingUrl('packages'))
    <p style="margin-top:18px"><a class="btn line" href="{{ $bookingUrl('packages') }}">{{ __('See all packages') }}</a></p>
  @endif
@endif
