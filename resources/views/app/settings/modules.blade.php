@extends('layouts.app')
@section('title', __('Modules'))
@section('heading', __('Modules'))
@php $r = $restaurant; $M = \App\Support\Modules::class;
  $links = ['catering' => route('app.diary', $r), 'fulfilment' => $r->allows('ordering') ? route('app.orders', $r) : null, 'accommodation' => $r->hasAccommodation() ? route('app.stays.desk', $r) : null, 'lets' => $r->allows('lets') ? route('app.lets.index', $r) : null,
    'conferencing' => $r->allows('functions') ? route('app.functions', $r) : null, 'memberships' => $r->allows('members') ? route('app.members', $r) : null, 'weddings' => $r->allows('weddings') ? route('app.weddings', $r) : null, 'loyalty' => $r->allows('loyalty') ? route('app.loyalty', $r) : null, 'shop' => $r->allows('shop') ? route('app.products', $r) : null];
  $links['website'] = $r->allows('website') ? route('app.website', $r) : null;
  foreach (['spa' => 'spa', 'golf' => 'golf', 'facilities' => 'tennis', 'activities' => 'activities'] as $mk => $area) { $links[$mk] = $r->allows($mk) ? route('app.spa.setup', [$r, 'area' => $area]) : null; }
  $guides = \App\Support\ModuleSetup::all($r);
  $demo = \App\Support\DemoReset::has($r);
  $AD = \App\Support\Addons::class;
  $each = (int) config('booksuite.addons.month'); $allP = (int) config('booksuite.addons.all_month');
  $paidN = count($AD::paid($r));
  $allIn = $AD::coversAll($r->subscribedPlan()); $proP = (int) config('booksuite.plans.pro.month');
  $owner = auth()->user()->is_admin || auth()->user()->can_($r, 'owner');
@endphp
@section('content')
@if ($demo)<div class="notice notice-info">{{ __('Demo business: switch any module on or off here to show it.') }} <b>{{ __('Reset demo') }}</b> {{ __('puts them back as they were.') }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:760px">{{ __('BookSuite is made of modules. Switch on the ones that fit :v1: they all share one guest list, one till, one set of staff and one set of reports.', ['v1' => ($r->name)]) }}</p>
@unless ($demo)
  @if ($allIn)
    <div class="notice notice-ok" style="max-width:760px">{{ __('Your') }} <b>{{ __('Pro') }}</b> {{ __('plan includes every module. Switch on whichever you need; your bill stays the same.') }}</div>
  @else
    <div class="notice" style="max-width:760px">{{ __('Tables and the Fulfilment and takeaway module come with every plan. Other modules are') }} <b>{{ __('£:v1 a month each', ['v1' => ($each)]) }}</b> {{ __('(excluding VAT), or') }} <b>{{ __('all of them come with Pro') }}</b> {{ __('at £:v1 a month.', ['v1' => ($proP)]) }} @if ($paidN) {{ __('You have :v1 add-on :v2:', ['v1' => ($paidN), 'v2' => ($paidN === 1 ? 'module' : 'modules')]) }} <b>{{ __('£:v1 a month', ['v1' => ($AD::cost($paidN))]) }}</b>.@endif {{ __('Add or remove one any time; your next bill changes to match.') }}</div>
    @include('partials.pro-cheaper')
  @endif
@endunless
<div class="mod-grid">
  @foreach ($M::LIST as $k => [$name, $desc, $icon])
    @php $on = $M::on($r, $k); @endphp
    <div class="mod-card {{ $on ? 'on' : '' }}">
      <div class="mod-top"><span class="mod-ic">@include('partials.icon', ['name' => $icon])</span><span class="mod-st">{{ $on ? __('On') : __('Not switched on') }}</span></div>
      <h2>{{ $name }}</h2>
      <p>{{ $desc }}</p>
      @if ($on && isset($guides[$k]))<p class="mod-guide">@if ($guides[$k]['done'] === $guides[$k]['total'])<b style="color:#4f7a4a">{{ __('✓ Set up') }}</b>@else<a href="{{ route('app.setup', [$r, 'm' => $k]) }}">{{ __('Set-up guide: :v1 of :v2 done →', ['v1' => ($guides[$k]['done']), 'v2' => ($guides[$k]['total'])]) }}</a>@endif</p>@endif
      @if ($demo)
        <div class="row" style="gap:8px;flex-wrap:wrap">
          @if ($on && ($links[$k] ?? null))<a class="btn btn-ghost btn-sm" href="{{ $links[$k] }}">{{ __('Open :v1', ['v1' => ($name)]) }}</a>@endif
          <form method="post" action="{{ route('app.settings.modules.toggle', $r) }}">@csrf<input type="hidden" name="module" value="{{ $k }}"><input type="hidden" name="on" value="{{ $on ? 0 : 1 }}"><button class="btn btn-sm {{ $on ? 'btn-ghost' : 'btn-primary' }}">{{ $on ? __('Switch off') : __('Switch on') }}</button></form>
        </div>
      @else
        @php $included = in_array($k, $AD::included(), true); @endphp
        <p class="mod-price">{{ $included ? __('Included in every plan') : ($allIn ? __('Included in Pro') : '£' . $AD::each($k) . ' a month') }}</p>
        <div class="row" style="gap:8px;flex-wrap:wrap">
          @if ($on && ($links[$k] ?? null))<a class="btn btn-ghost btn-sm" href="{{ $links[$k] }}">{{ __('Open :v1', ['v1' => ($name)]) }}</a>@endif
          @if ($owner)
            <form method="post" action="{{ route('app.settings.modules.toggle', $r) }}" @if ($on && ! $included && ! $allIn) onsubmit="return confirm('Remove {{ $name }}? Its pages stop working for customers and staff, and it comes off your next bill. Nothing you set up is deleted.')" @endif>@csrf<input type="hidden" name="module" value="{{ $k }}"><input type="hidden" name="on" value="{{ $on ? 0 : 1 }}">
              <button class="btn btn-sm {{ $on ? 'btn-ghost' : 'btn-primary' }}">{{ $on ? ($included || $allIn ? __('Switch off') : __('Remove')) : ($included || $allIn ? __('Switch on') : 'Add for £' . $AD::each($k) . ' a month') }}</button></form>
          @elseif (! $on)<span class="muted" style="font-size:13px">{{ __('Ask the owner to add it.') }}</span>@endif
        </div>
      @endif
    </div>
  @endforeach
</div>
@endsection
