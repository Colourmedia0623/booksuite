<!doctype html>
<html lang="en-GB" @isset($restaurant) data-weekstart="{{ \App\Support\Region::weekStart($restaurant) }}" data-dates="{{ \App\Support\Region::of($restaurant)['dates'] ?? 'dmy' }}" @endisset>
<head>
@include('layouts.head')
<title>@yield('title', 'Calendar') · {{ $restaurant->name ?? __('BookSuite') }}</title>
@isset($r)<link rel="manifest" href="{{ route('offline.manifest', [$r->slug, 'start' => 'diary']) }}">
<link rel="apple-touch-icon" href="{{ asset('icons/app-192.png') }}">
<meta name="theme-color" content="#2b2f27">@endisset
</head>
<body>
@php
  $r = $restaurant ?? null;
  $pendingCount = $r ? \App\Models\Booking::where('restaurant_id', $r->id)->where('status', 'pending')->where('starts_at', '>=', $r->wallNow())->count() : 0;
  $is = fn ($p) => request()->routeIs($p) ? 'on' : '';
  $mgr = $r && auth()->user()->can_($r, 'manager');
  $own = $r && auth()->user()->can_($r, 'owner');
@endphp
<div class="shell" id="shell">
  <script>try { if (localStorage.getItem('bs-rail') !== '0') { document.getElementById('shell').classList.add('rail'); } } catch (e) { document.getElementById('shell').classList.add('rail'); }</script>
  <aside class="side">
    <div class="side-top"><a class="brand" href="{{ route('app') }}">@include('partials.logo') <span>{{ __('BookSuite') }}</span></a>
      <button type="button" class="railbtn" aria-label="{{ __('Keep the menu open or narrow') }}" title="{{ __('Keep the menu open / narrow') }}" onclick="var s=document.getElementById('shell');s.classList.toggle('rail');try{localStorage.setItem('bs-rail',s.classList.contains('rail')?'1':'0')}catch(e){}">@include('partials.icon', ['name' => 'menu'])</button></div>
    @if ($r)
      <a class="venue" href="{{ route('app', ['all' => 1]) }}" title="{{ __('Switch restaurant') }}">{{ $r->name }}<small>{{ $r->town ?: __('Switch restaurant') }}</small></a>
      @if ($r->group_id && $r->group && auth()->user()->groupRole($r->group))<a class="venue-group" href="{{ route('group.show', $r->group) }}">@include('partials.icon', ['name' => 'chart']) {{ $r->group->name }}</a>@endif
      <nav class="nav">
        @php $hubCount = count((array) (session('hub.' . $r->id)['items'] ?? [])); @endphp
        <a class="{{ $is('app.hub') }}" href="{{ route('app.hub', $r) }}">@include('partials.icon', ['name' => 'bag']) {{ __('Booking hub') }} @if ($hubCount)<span class="navcount" title="{{ __('In the basket') }}">{{ $hubCount }}</span>@endif</a>
        @php $inboxCount = \App\Models\Conversation::where('restaurant_id', $r->id)->where('status', 'open')->where('needs_staff', true)->count(); @endphp
        <a class="{{ $is('app.inbox') }}" href="{{ route('app.inbox', $r) }}">@include('partials.icon', ['name' => 'msg']) {{ __('Inbox') }} @if ($inboxCount)<span class="navcount" title="{{ __('Need a reply') }}">{{ $inboxCount }}</span>@endif</a>
        <a class="{{ $is('app.pages') }}" href="{{ route('app.pages', $r) }}">@include('partials.icon', ['name' => 'globe']) {{ __('Your pages') }}</a>
        @if ($r->allows('website') && $mgr)<a class="{{ request()->routeIs('app.website*') ? 'on' : '' }}" href="{{ route('app.website', $r) }}">@include('partials.icon', ['name' => 'browser']) {{ __('Website') }}</a>@endif
        <div class="nav-sec">{{ $r->takesTables() ? __('Dining') : __('Menu') }}</div>
        @if ($r->takesTables())
        <a class="{{ $is('app.diary') }}" href="{{ route('app.diary', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Calendar') }} @if ($pendingCount)<span class="count" title="{{ __('To confirm') }}">{{ $pendingCount }}</span>@endif</a>
        <a class="{{ $is('app.floor') }}" href="{{ route('app.floor', $r) }}">@include('partials.icon', ['name' => 'floor']) {{ __('Floor plan') }}</a>
        <a class="{{ $is('app.waitlist') }}" href="{{ route('app.waitlist', $r) }}">@include('partials.icon', ['name' => 'hourglass']) {{ __('Waitlist') }}</a>
        @php $newEnq = $r->enquiries()->where('status', 'new')->count(); @endphp
        <a class="{{ $is('app.groups*') }}" href="{{ route('app.groups', $r) }}">@include('partials.icon', ['name' => 'cake']) {{ __('Groups') }} @if ($newEnq)<span class="navcount">{{ $newEnq }}</span>@endif</a>
        <a class="{{ $is('app.events*') }}" href="{{ route('app.events', $r) }}">@include('partials.icon', ['name' => 'sparkle']) {{ __('Events') }}</a>
        @endif
        <a class="{{ $is('app.menu*') }}" href="{{ route('app.menu', $r) }}">@include('partials.icon', ['name' => 'utensils']) {{ __('Menu') }}</a>
        @if (! $r->allows('shop') && $r->allows('pos'))<a class="{{ $is('app.products*') }}" href="{{ route('app.products', $r) }}">@include('partials.icon', ['name' => 'gift']) {{ __('Products') }}</a>@endif
        @if ($mgr && $r->allows('boards'))<a class="{{ $is('app.boards*') }}" href="{{ route('app.boards', $r) }}">@include('partials.icon', ['name' => 'grid']) {{ __('Menu screens') }}</a>@endif
        @if ($r->takesTables())
        <a href="{{ $r->publicUrl() }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Table booking page') }}</a>
        @if ($mgr)<a class="{{ request()->routeIs('app.settings.widget') ? 'on' : '' }}" href="{{ route('app.settings.widget', $r) }}">@include('partials.icon', ['name' => 'code']) {{ __('On your website') }}</a>@endif
        @endif
        <div class="nav-sec">{{ __('Guests') }}</div>
        <a class="{{ $is('app.guests*') }}" href="{{ route('app.guests', $r) }}">@include('partials.icon', ['name' => 'users']) {{ __('Guests') }}</a>
        @if ($mgr)<a class="{{ $is('app.campaigns*') }}" href="{{ route('app.campaigns', $r) }}">@include('partials.icon', ['name' => 'mail']) {{ __('Guest emails') }}</a>@endif
        <a class="{{ $is('app.vouchers*') }}" href="{{ route('app.vouchers', $r) }}">@include('partials.icon', ['name' => 'gift']) {{ __('Gift vouchers') }}</a>
        @if ($r->allows('vouchers'))<a href="{{ route('public.vouchers', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Gift voucher page') }}</a>@endif
        @if ($r->allows('loyalty'))<a class="{{ $is('app.loyalty*') }}" href="{{ route('app.loyalty', $r) }}">@include('partials.icon', ['name' => 'heart']) {{ __('Loyalty') }}</a>@endif
        @if ($r->allows('members'))@php $overdue = \App\Models\Membership::where('restaurant_id', $r->id)->where('status', 'past_due')->count(); @endphp<a class="{{ $is('app.members*') }}" href="{{ route('app.members', $r) }}">@include('partials.icon', ['name' => 'users']) {{ __('Memberships') }} @if ($overdue)<span class="navcount" title="{{ __('Payments overdue') }}">{{ $overdue }}</span>@endif</a>@endif
        @if ($r->allows('lets'))
          <div class="nav-sec">{{ __('Holiday lets') }}</div>
          @if ($mgr)
            <a class="{{ request()->routeIs('app.lets.index') ? 'on' : '' }}" href="{{ route('app.lets.index', $r) }}">@include('partials.icon', ['name' => 'home']) {{ __('Properties') }}</a>
            <a class="{{ $is('app.lets.year') }}" href="{{ route('app.lets.year', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Year calendar') }}</a>
            <a class="{{ request()->routeIs('app.lets.rates', 'app.lets.ratecal') ? 'on' : '' }}" href="{{ route('app.lets.rates', $r) }}">@include('partials.icon', ['name' => 'pound']) {{ __('Rates calendar') }}</a>
            <a class="{{ request()->routeIs('app.lets.bulk', 'app.lets.bulk.run') ? 'on' : '' }}" href="{{ route('app.lets.bulk', $r) }}">@include('partials.icon', ['name' => 'list']) {{ __('Bulk rates') }}</a>
          @endif
          @unless ($r->hasAccommodation())
            <a class="{{ request()->routeIs('app.stays', 'app.stays.show', 'app.stays.folio') ? 'on' : '' }}" href="{{ route('app.stays', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Bookings calendar') }}</a>
            <a class="{{ $is('app.stays.new') }}" href="{{ route('app.stays.new', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New booking') }}</a>
            <a class="{{ $is('app.stays.housekeeping') }}" href="{{ route('app.stays.housekeeping', $r) }}">@include('partials.icon', ['name' => 'check']) {{ __('Changeovers') }}</a>
          @endunless
          @if ($mgr)
            <a class="{{ $is('app.lets.payments') }}" href="{{ route('app.lets.payments', $r) }}">@include('partials.icon', ['name' => 'card']) {{ __('Guest payments') }}</a>
            <a class="{{ request()->routeIs('app.lets.owners', 'app.lets.owner') ? 'on' : '' }}" href="{{ route('app.lets.owners', $r) }}">@include('partials.icon', ['name' => 'users']) {{ __('Owners') }}</a>
            <a class="{{ $is('app.lets.payouts') }}" href="{{ route('app.lets.payouts', $r) }}">@include('partials.icon', ['name' => 'pound']) {{ __('Owner payouts') }}</a>
            <a class="{{ $is('app.lets.reports') }}" href="{{ route('app.lets.reports', $r) }}">@include('partials.icon', ['name' => 'chart']) {{ __('Reports') }}</a>
            <a class="{{ $is('app.lets.widgets') }}" href="{{ route('app.lets.widgets', $r) }}">@include('partials.icon', ['name' => 'code']) {{ __('Website & widgets') }}</a>
            <a class="{{ $is('app.lets.settings') }}" href="{{ route('app.lets.settings', $r) }}">@include('partials.icon', ['name' => 'settings']) {{ __('Settings') }}</a>
          @endif
          <a href="{{ route('public.properties', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Property search page') }}</a>
        @endif
        @if ($r->hasAccommodation())
          @php $arrivingToday = \App\Models\Stay::where('restaurant_id', $r->id)->where('arrival', $r->wallNow()->format('Y-m-d'))->whereIn('status', ['confirmed', 'awaiting_payment'])->count(); @endphp
          <div class="nav-sec">{{ __('Accommodation') }}</div>
          <a class="{{ $is('app.stays.desk') }}" href="{{ route('app.stays.desk', $r) }}">@include('partials.icon', ['name' => 'grid']) {{ __('Front desk') }} @if ($arrivingToday)<span class="navcount" title="{{ __('Arriving today') }}">{{ $arrivingToday }}</span>@endif</a>
          <a class="{{ request()->routeIs('app.stays', 'app.stays.show', 'app.stays.folio') ? 'on' : '' }}" href="{{ route('app.stays', $r) }}">@include('partials.icon', ['name' => 'bed']) {{ __('Room calendar') }}</a>
          <a class="{{ $is('app.stays.new') }}" href="{{ route('app.stays.new', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New stay') }}</a>
          <a class="{{ $is('app.stays.housekeeping') }}" href="{{ route('app.stays.housekeeping', $r) }}">@include('partials.icon', ['name' => 'check']) {{ __('Housekeeping') }}</a>
          @if ($mgr)
            <a class="{{ $is('app.stays.reports') }}" href="{{ route('app.stays.reports', $r) }}">@include('partials.icon', ['name' => 'chart']) {{ __('Room reports') }}</a>
            <a class="{{ request()->routeIs('app.stays.setup', 'app.stays.type.*') ? 'on' : '' }}" href="{{ route('app.stays.setup', $r) }}">@include('partials.icon', ['name' => 'settings']) {{ __('Rooms & prices') }}</a>
            <a class="{{ $is('app.stays.extras') }}" href="{{ route('app.stays.extras', $r) }}">@include('partials.icon', ['name' => 'box']) {{ __('Extras') }}</a>
            <a class="{{ $is('app.stays.offers') }}" href="{{ route('app.stays.offers', $r) }}">@include('partials.icon', ['name' => 'gift']) {{ __('Offers & packages') }}</a>
          @endif
          <a href="{{ route('public.stay.search', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Room booking page') }}</a>
          @if ($r->allows('packages'))<a href="{{ route('public.packages', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'gift']) {{ __('Packages page') }}</a>@endif
          @if ($mgr)<a href="{{ route('app.settings.widget', $r) }}#rooms">@include('partials.icon', ['name' => 'code']) {{ __('On your website') }}</a>@endif
        @endif
        @if ($r->allows('functions'))
          @php $fnEnq = \App\Models\FunctionBooking::where('restaurant_id', $r->id)->where('status', 'enquiry')->count(); @endphp
          <div class="nav-sec">{{ __('Conferencing') }}</div>
          <a class="{{ request()->routeIs('app.functions', 'app.functions.show') && request('tab') !== 'enquiry' ? 'on' : '' }}" href="{{ route('app.functions', $r) }}">@include('partials.icon', ['name' => 'timeline']) {{ __('Bookings') }}</a>
          <a class="{{ $is('app.functions.calendar') }}" href="{{ route('app.functions.calendar', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Booking calendar') }}</a>
          <a class="{{ request()->routeIs('app.functions') && request('tab') === 'enquiry' ? 'on' : '' }}" href="{{ route('app.functions', [$r, 'tab' => 'enquiry']) }}">@include('partials.icon', ['name' => 'msg']) {{ __('Enquiries') }} @if ($fnEnq)<span class="navcount">{{ $fnEnq }}</span>@endif</a>
          <a href="{{ route('app.functions', [$r, 'new' => 1]) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New booking') }}</a>
          @if ($mgr)<a class="{{ $is('app.functions.setup') }}" href="{{ route('app.functions.setup', $r) }}">@include('partials.icon', ['name' => 'settings']) {{ __('Rooms & equipment') }}</a>@endif
          <a href="{{ route('public.groups', [$r, 'kind' => 'conference']) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Enquiry page') }}</a>
          @if ($mgr)<a href="{{ route('app.settings.widget', $r) }}#functions">@include('partials.icon', ['name' => 'code']) {{ __('On your website') }}</a>@endif
        @endif
        @if ($r->allows('weddings'))
          @php $wdEnq = \App\Models\FunctionBooking::where('restaurant_id', $r->id)->where('type', 'wedding')->where('status', 'enquiry')->count();
            $wdMsg = \App\Models\Conversation::where('restaurant_id', $r->id)->where('channel', 'portal')->where('needs_staff', true)->count(); @endphp
          <div class="nav-sec">{{ __('Weddings') }}</div>
          <a class="{{ request()->routeIs('app.weddings') && request('tab') !== 'enquiry' ? 'on' : '' }}" href="{{ route('app.weddings', $r) }}">@include('partials.icon', ['name' => 'heart']) {{ __('Weddings') }}</a>
          <a class="{{ $is('app.weddings.calendar') }}" href="{{ route('app.weddings.calendar', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Wedding calendar') }}</a>
          <a class="{{ request()->routeIs('app.weddings') && request('tab') === 'enquiry' ? 'on' : '' }}" href="{{ route('app.weddings', [$r, 'tab' => 'enquiry']) }}">@include('partials.icon', ['name' => 'mail']) {{ __('Enquiries') }} @if ($wdEnq)<span class="navcount">{{ $wdEnq }}</span>@endif</a>
          <a href="{{ route('app.weddings', [$r, 'new' => 1]) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New wedding') }}</a>
          @if ($wdMsg)<a href="{{ route('app.inbox', $r) }}">@include('partials.icon', ['name' => 'msg']) {{ __('Couples’ messages') }} <span class="navcount">{{ $wdMsg }}</span></a>@endif
          @if ($mgr)<a class="{{ request()->routeIs('app.functions.setup') && request('for') === 'wedding' ? 'on' : '' }}" href="{{ route('app.functions.setup', [$r, 'for' => 'wedding']) }}">@include('partials.icon', ['name' => 'settings']) {{ __('Packages, add-ons & payments') }}</a>@endif
          <a href="{{ route('public.groups', [$r, 'kind' => 'wedding']) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Wedding enquiry page ↗') }}</a>
          @if ($mgr)<a href="{{ route('app.settings.widget', $r) }}#weddings">@include('partials.icon', ['name' => 'code']) {{ __('On your website') }}</a>@endif
        @endif
        @if ($r->allows('leisure'))
          @php $lzOn = \App\Support\Leisure::enabled($r); $lzMany = count($lzOn) > 1;
            $lzToday = \App\Models\SpaAppointment::where('restaurant_id', $r->id)->whereDate('starts_at', $r->wallNow()->format('Y-m-d'))->whereIn('status', ['booked', 'arrived'])->selectRaw('area, count(*) as n')->groupBy('area')->pluck('n', 'area');
            $lzHere = request()->routeIs('app.spa*') ? session('leisure_area.' . $r->id, $lzOn[0]) : null; @endphp
          <div class="nav-sec">{{ $lzMany ? __('Spa, golf & leisure') : \App\Support\Leisure::AREAS[$lzOn[0]][0] . ($lzOn[0] === 'spa' ? __(' & treatments') : '') }}</div>
          <a class="{{ $is('app.spa.dashboard') }}" href="{{ route('app.spa.dashboard', $r) }}">@include('partials.icon', ['name' => 'chart']) {{ $lzMany ? __('Dashboard') : \App\Support\Leisure::AREAS[$lzOn[0]][0] . ' dashboard' }}</a>
          @foreach ($lzOn as $k)
            <a class="{{ request()->routeIs('app.spa') && $lzHere === $k ? 'on' : '' }}" href="{{ route('app.spa', [$r, 'area' => $k]) }}">@include('partials.icon', ['name' => $k === 'spa' ? 'leaf' : 'calendar']) {{ __(':v1 calendar', ['v1' => (\App\Support\Leisure::AREAS[$k][0])]) }} @if ($lzToday[$k] ?? 0)<span class="navcount" title="{{ __('Booked today') }}">{{ $lzToday[$k] }}</span>@endif</a>
          @endforeach
          @if ($mgr)<a class="{{ $is('app.spa.setup') }}" href="{{ route('app.spa.setup', $r) }}">@include('partials.icon', ['name' => 'settings']) {{ $lzMany ? __('Set-up & areas') : __('Treatments & set-up') }}</a>@endif
          <a href="{{ route('public.leisure', $lzMany ? [$r] : [$r, $lzOn[0]]) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Booking page') }}</a>
          @if ($mgr)<a href="{{ route('app.settings.widget', $r) }}#leisure">@include('partials.icon', ['name' => 'code']) {{ __('On your website') }}</a>@endif
        @endif
        <div class="nav-sec">{{ __('Food & orders') }}</div>
        @if ($r->allows('pos'))<a class="{{ request()->routeIs('app.tills*') ? '' : $is('app.till*') }}" href="{{ auth()->user()->can_($r, 'manager') && ! $r->posStaff()->exists() ? route('app.till.staff', $r) : route('app.till', $r) }}">@include('partials.icon', ['name' => 'register']) {{ __('Till') }}</a>@endif
        @if ($r->allows('pos'))<a class="{{ $is('app.kds*') }}" href="{{ route('app.kds', $r) }}">@include('partials.icon', ['name' => 'grid']) {{ __('Kitchen screen') }}</a>@endif
        @if ($r->allows('ordering'))@php $liveOrders = $r->orders()->where('status', 'new')->whereNull('shop_id')->where('type', '!=', 'post')->count(); @endphp
        <a class="{{ $is('app.orders*') }}" href="{{ route('app.orders', $r) }}">@include('partials.icon', ['name' => 'bag']) {{ __('Orders') }} @if ($liveOrders)<span class="navcount">{{ $liveOrders }}</span>@endif</a>
        @endif
        @if ($mgr && $r->allows('stock'))@php $lowStock = $r->stockItems()->where('active', true)->where('track', true)->whereNotNull('par')->whereColumn('on_hand', '<', 'par')->count(); @endphp
        <a class="{{ $is('app.stock*') }}" href="{{ route('app.stock', $r) }}">@include('partials.icon', ['name' => 'box']) {{ __('Stock') }} @if ($lowStock)<span class="navcount" title="{{ __('Running low') }}">{{ $lowStock }}</span>@endif</a>@endif
        @if ($r->allows('pos') && auth()->user()->can_($r, 'manager'))<a class="{{ $is('app.tills*') }}{{ $is('app.zreport') }}" href="{{ route('app.tills', $r) }}">@include('partials.icon', ['name' => 'pound']) {{ __('Tills & cash-up') }}</a>@endif
        @if ($r->allows('ordering'))<a href="{{ route('public.order', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Takeaway page') }}</a>@if ($mgr)<a class="{{ request()->routeIs('app.settings.takeaway') ? 'on' : '' }}" href="{{ route('app.settings.takeaway', $r) }}">@include('partials.icon', ['name' => 'code']) {{ __('On your website') }}</a>@endif @endif
        @if ($r->allows('shop'))
          @php
            $toPack = \App\Models\Order::where('restaurant_id', $r->id)->where(fn ($q) => $q->whereNotNull('shop_id')->orWhere('type', 'post'))->whereIn('status', ['new', 'preparing'])->whereNull('packed_at')->count();
            $ptab = request()->routeIs('app.products') ? (request('tab') ?: 'products') : null;
            $newReviews = \App\Models\ProductReview::where('restaurant_id', $r->id)->where('status', 'pending')->count();
            $lowShop = \App\Models\StockItem::where('restaurant_id', $r->id)->whereNotNull('menu_item_id')->where('active', true)->where('track', true)->whereColumn('on_hand', '<=', 'par')->count();
          @endphp
          <div class="nav-sec">{{ __('Shop') }}</div>
          <a class="{{ $is('app.shop-orders*') }}" href="{{ route('app.shop-orders', $r) }}">@include('partials.icon', ['name' => 'bag']) {{ __('Shop orders') }} @if ($toPack)<span class="navcount">{{ $toPack }}</span>@endif</a>
          <a class="{{ $ptab === 'products' || request()->routeIs('app.products.edit', 'app.products.create') ? 'on' : '' }}" href="{{ route('app.products', $r) }}">@include('partials.icon', ['name' => 'gift']) {{ __('Products') }}</a>
          <a class="{{ $ptab === 'collections' || request()->routeIs('app.products.collections*') ? 'on' : '' }}" href="{{ route('app.products', [$r, 'tab' => 'collections']) }}">@include('partials.icon', ['name' => 'grid']) {{ __('Collections') }}</a>
          <a class="{{ $is('app.myo*') }}" href="{{ route('app.myo', $r) }}">@include('partials.icon', ['name' => 'gift']) {{ __('Make your own') }}</a>
          @if ($mgr)<a class="{{ $ptab === 'shops' ? 'on' : '' }}" href="{{ route('app.products', [$r, 'tab' => 'shops']) }}">@include('partials.icon', ['name' => 'globe']) {{ __('Shops') }}</a>
          <a class="{{ $ptab === 'discounts' ? 'on' : '' }}" href="{{ route('app.products', [$r, 'tab' => 'discounts']) }}">@include('partials.icon', ['name' => 'pound']) {{ __('Discount codes') }}</a>@endif
          <a class="{{ $ptab === 'reviews' ? 'on' : '' }}" href="{{ route('app.products', [$r, 'tab' => 'reviews']) }}">@include('partials.icon', ['name' => 'msg']) {{ __('Reviews') }} @if ($newReviews)<span class="navcount">{{ $newReviews }}</span>@endif</a>
          <a class="{{ $is('app.shop.inventory*') }}" href="{{ route('app.shop.inventory', $r) }}">@include('partials.icon', ['name' => 'box']) {{ __('Inventory') }} @if ($lowShop)<span class="navcount" title="{{ __('Running low') }}">{{ $lowShop }}</span>@endif</a>
          @if ($mgr)<a class="{{ $is('app.shop.shipping*') }}" href="{{ route('app.shop.shipping', $r) }}">@include('partials.icon', ['name' => 'truck']) {{ __('Shipping') }}</a>@endif
          @if ($mgr)<a class="{{ $is('app.shop.settings*') }}" href="{{ route('app.shop.settings', $r) }}">@include('partials.icon', ['name' => 'settings']) {{ __('Shop settings') }}</a>@endif
        @endif
        @if ($mgr && $r->allows('tips'))
        <div class="nav-sec">{{ __('Team') }}</div>
        <a class="{{ $is('app.rota*') }}" href="{{ route('app.rota', $r) }}">@include('partials.icon', ['name' => 'calendar']) {{ __('Rota') }}</a><a class="{{ $is('app.staff*') }}" href="{{ route('app.staff', $r) }}">@include('partials.icon', ['name' => 'team']) {{ __('Staff') }}</a><a class="{{ $is('app.tips*') }}" href="{{ route('app.tips', $r) }}">@include('partials.icon', ['name' => 'pound']) {{ __('Tips & service') }}</a>
        @endif
        <div class="nav-sec">{{ __('Business') }}</div>
        <a class="{{ $is('app.reports*') }}" href="{{ route($mgr ? 'app.reports.money' : 'app.reports', $r) }}">@include('partials.icon', ['name' => 'chart']) {{ __('Reports') }}</a>
        @if ($own)
          <a class="{{ $is('app.billing') }}" href="{{ route('app.billing', $r) }}">@include('partials.icon', ['name' => 'pound']) {{ __('Plan & billing') }}</a>
        @endif
        @if ($mgr)
          <div class="nav-sec">{{ __('Set up') }}</div>
          @php $sgLeft = \App\Support\ModuleSetup::open($r); @endphp
          <a class="{{ $is('app.setup') }}" href="{{ route('app.setup', $r) }}">@include('partials.icon', ['name' => 'check']) {{ __('Set-up guide') }} @if ($sgLeft)<span class="navcount">{{ count($sgLeft) }}</span>@endif</a>
          <a class="{{ request()->routeIs('app.settings', 'app.settings.rules', 'app.settings.deposits', 'app.settings.google', 'app.settings.hours', 'app.settings.legal', 'app.team') ? 'on' : '' }}" href="{{ route('app.settings', $r) }}">@include('partials.icon', ['name' => 'settings']) {{ __('Settings') }}</a>
          <a class="{{ $is('app.floor.edit') }}" href="{{ route('app.floor.edit', $r) }}">@include('partials.icon', ['name' => 'grid']) {{ __('Tables & dining areas') }}</a>
          <a class="{{ $is('app.settings.modules') }}" href="{{ route('app.settings.modules', $r) }}">@include('partials.icon', ['name' => 'grid']) {{ __('Modules') }}</a>
          @if ($r->allows('pos'))<a class="{{ $is('app.settings.devices') }}" href="{{ route('app.settings.devices', $r) }}">@include('partials.icon', ['name' => 'card']) {{ __('Devices') }}</a>@endif
          <a class="{{ $is('app.settings.languages') }}" href="{{ route('app.settings.languages', $r) }}">@include('partials.icon', ['name' => 'globe']) {{ __('Languages & words') }}</a>
          <a class="{{ request()->routeIs('app.design*') ? 'on' : '' }}" href="{{ route('app.design', $r) }}">@include('partials.icon', ['name' => 'palette']) {{ __('Design studio') }}</a>
        @endif
      </nav>
      <script>
      /* Fold menu sections away by tapping their heading; remembered in this browser. The section with the open page always shows. */
      (function () {
        var nav = document.currentScript.previousElementSibling, KEY = 'bsNavShut', shut = [];
        try { shut = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { shut = []; }
        nav.querySelectorAll('.nav-sec').forEach(function (h) {
          var name = h.textContent.trim(), items = [], n = h.nextElementSibling;
          while (n && !n.classList.contains('nav-sec')) { if (n.tagName === 'A') { items.push(n); } n = n.nextElementSibling; }
          if (!items.length) { return; }
          h.setAttribute('role', 'button'); h.tabIndex = 0;
          function set(off) { items.forEach(function (a) { a.hidden = off; }); h.classList.toggle('shut', off); h.setAttribute('aria-expanded', off ? 'false' : 'true'); }
          set(shut.indexOf(name) > -1 && !items.some(function (a) { return a.classList.contains('on'); }));
          function flip() {
            var off = !h.classList.contains('shut'); set(off);
            shut = shut.filter(function (x) { return x !== name; }); if (off) { shut.push(name); }
            try { localStorage.setItem(KEY, JSON.stringify(shut)); } catch (e) { /* private mode */ }
          }
          h.addEventListener('click', flip);
          h.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); flip(); } });
        });
      })();
      </script>
    @endif
    <div class="side-foot">
      <div style="font-weight:700">{{ auth()->user()->name }}</div>
      <div class="muted" style="margin-bottom:8px">{{ ucfirst($role ?? '') }}</div>
      @if (auth()->user()->is_admin)<a href="{{ route('admin.dashboard') }}">{{ __('Admin') }}</a> · @endif
      @php $myLangs = \App\Http\Middleware\GuestLanguage::allowed(request()); @endphp
      @if (count($myLangs) > 1)
        <form method="post" action="{{ route('my-language') }}" style="margin:4px 0 2px">@csrf
          <select name="locale" aria-label="{{ __('Language') }}" onchange="this.form.submit()" style="font-size:12px;padding:3px 6px;width:auto">
            @foreach ($myLangs as $c)<option value="{{ $c }}" @selected(app()->getLocale() === $c)>{{ \App\Support\Langs::ALL[$c][1] }}</option>@endforeach
          </select></form>
      @endif
      <form method="post" action="{{ route('logout') }}" style="display:inline">@csrf<button class="btn btn-sm btn-ghost" style="margin-top:6px">@include('partials.icon', ['name' => 'logout']) {{ __('Log out') }}</button></form>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="btn btn-ghost btn-sm burger" type="button" onclick="document.getElementById('shell').classList.toggle('open')" aria-label="{{ __('Menu') }}">@include('partials.icon', ['name' => 'menu'])</button>
      <h1>@yield('heading')</h1>
      <div class="sp"></div>
      @yield('actions')
    </header>
    <div class="page">
      @if ($r && $r->trial_ends_at && $r->trial_ends_at->isFuture() && ! $r->subscribed('default') && ! $r->comped && $own)
        <div class="notice notice-info">@include('partials.icon', ['name' => 'sparkle']) <span>{{ __('Free trial: :v1.', ['v1' => (now()->diffInDays($r->trial_ends_at) < 1 ? 'ends today' : (int) ceil(now()->diffInDays($r->trial_ends_at)) . ' days left')]) }} <a href="{{ route('app.billing', $r) }}">{{ __('Choose a plan') }}</a></span></div>
      @endif
      @if ($r && $mgr && \App\Support\DemoReset::has($r))
        <form class="notice notice-info demo-bar" method="post" action="{{ route('app.demo.reset', $r) }}" data-confirm="Put the demo back to its starting point? Anything changed or added since then is removed.">@csrf
          @include('partials.icon', ['name' => 'sparkle']) <span><b>{{ __('Demo business.') }}</b> {{ __('Show anything you like, then put it back as it was.') }}</span>
          <button class="btn btn-sm">@include('partials.icon', ['name' => 'refresh']) {{ __('Reset demo') }}</button>
        </form>
      @endif
      @include('partials.flash')
      @yield('content')
    </div>
  </div>
</div>
<script src="{{ asset('assets/scan.js') }}?v={{ @filemtime(public_path('assets/scan.js')) }}" defer></script>
<script src="{{ asset('assets/offline.js') }}?v={{ @filemtime(public_path('assets/offline.js')) }}"></script>
<script src="{{ asset('assets/app.js') }}?v={{ @filemtime(public_path('assets/app.js')) }}"></script>
<script>
// Narrow menu: each link's name as a tooltip.
document.querySelectorAll('.side .nav a').forEach(function (a) { if (!a.title) { a.title = a.textContent.replace(/\s+\d+\s*$/, '').trim(); } });
</script>
<script src="{{ asset('assets/bsdate.js') }}?v={{ @filemtime(public_path('assets/bsdate.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
