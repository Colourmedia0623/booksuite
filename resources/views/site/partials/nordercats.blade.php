{{-- Each part of the order menu as an icon, opening the order page at that part. --}}
@php
  $ocSecs = app(\App\Services\Orders::class)->menus($r, true)->flatMap(fn ($m) => $m->sections)->filter(fn ($x) => $x->items->isNotEmpty())->take(10)->values();
  $ocUrl = $bookingUrl('order');
@endphp
@if ($ocSecs->isNotEmpty() && $ocUrl)
<nav class="ocats" aria-label="{{ __('Menu') }}"><div class="wrap">
  @foreach ($ocSecs as $x)<a href="{{ $ocUrl }}#osec-{{ $x->id }}">{!! \App\Support\SiteBuilder::icon(\App\Support\SiteBuilder::menuIcon($x->name), 30) !!}<span>{{ $x->name }}</span></a>@endforeach
</div></nav>
@endif
