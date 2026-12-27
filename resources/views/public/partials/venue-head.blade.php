@php
  // The venue's own header on its public pages: logo (or name), links to its other pages, phone.
  $vhLogo = \App\Support\DesignKit::logoUrl($r);
  $vhArea = request()->route('area');
  $vhLinks = [];
  $vhStay = $r->allows('lets') && $r->setting('stays_index') === 'properties' ? route('public.properties', $r) : route('public.stay.search', $r);
  if ($r->setting('stays_on')) $vhLinks[] = [__('Stay'), $vhStay, request()->routeIs('public.stay.*', 'public.properties')];
  // Dining: not for a cottage agency's pages, unless it has chosen restaurants to offer.
  if (($r->setting('stays_index') !== 'properties' || $r->setting('stays_outlets')) && $r->diningOutlets()->isNotEmpty()) $vhLinks[] = [__('Dine'), route('public.dine', $r), request()->routeIs('public.dine')];
  if ($r->allows('leisure')) {
      foreach (\App\Support\Leisure::enabled($r) as $k) {
          $vhLinks[] = [\App\Support\Leisure::AREAS[$k][0] ?? ucfirst($k), route('public.leisure', [$r, $k]), request()->routeIs('public.leisure') && $vhArea === $k];
      }
  }
  if ($r->allows('occasions')) $vhLinks[] = [__('Weddings & events'), route('public.groups', $r), request()->routeIs('public.groups')];
  $vhHome = $r->setting('stays_on') ? $vhStay : $r->publicUrl();
@endphp
<header class="vhead">
  <a class="vhead-brand" href="{{ $vhHome }}">@if ($vhLogo)<img src="{{ $vhLogo }}" alt="{{ $r->name }}">@else<span>{{ $r->name }}</span>@endif</a>
  @if (count($vhLinks) > 1)
  <nav class="vhead-nav" aria-label="{{ $r->name }}">
    @foreach ($vhLinks as [$label, $href, $on])<a href="{{ $href }}" @class(['on' => $on])>{{ $label }}</a>@endforeach
  </nav>
  @endif
  @if ($r->phone)<a class="vhead-tel" href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif
</header>
