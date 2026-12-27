@extends('layouts.app')
@section('title', 'Modules')
@section('heading', 'Modules')
@php $r = $restaurant; $M = \App\Support\Modules::class;
  $links = ['catering' => route('app.diary', $r), 'fulfilment' => $r->allows('ordering') ? route('app.orders', $r) : null, 'accommodation' => $r->hasAccommodation() ? route('app.stays.desk', $r) : null, 'lets' => $r->allows('lets') ? route('app.lets.index', $r) : null,
    'conferencing' => $r->allows('functions') ? route('app.functions', $r) : null, 'memberships' => $r->allows('members') ? route('app.members', $r) : null, 'weddings' => $r->allows('weddings') ? route('app.weddings', $r) : null, 'loyalty' => $r->allows('loyalty') ? route('app.loyalty', $r) : null, 'shop' => $r->allows('shop') ? route('app.products', $r) : null];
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
@if ($demo)<div class="notice notice-info">Demo business: switch any module on or off here to show it. <b>Reset demo</b> puts them back as they were.</div>@endif
<p class="muted" style="margin-top:-6px;max-width:760px">BookSuite is made of modules. Switch on the ones that fit {{ $r->name }}: they all share one guest list, one till, one set of staff and one set of reports.</p>
@unless ($demo)
  @if ($allIn)
    <div class="notice notice-ok" style="max-width:760px">Your <b>Pro</b> plan includes every module. Switch on whichever you need; your bill stays the same.</div>
  @else
    <div class="notice" style="max-width:760px">Tables and the Fulfilment and takeaway module come with every plan. Other modules are <b>£{{ $each }} a month each</b> (excluding VAT), or <b>all of them come with Pro</b> at £{{ $proP }} a month. @if ($paidN) You have {{ $paidN }} add-on {{ $paidN === 1 ? 'module' : 'modules' }}: <b>£{{ $AD::cost($paidN) }} a month</b>.@endif Add or remove one any time; your next bill changes to match.</div>
    @include('partials.pro-cheaper')
  @endif
@endunless
<div class="mod-grid">
  @foreach ($M::LIST as $k => [$name, $desc, $icon])
    @php $on = $M::on($r, $k); @endphp
    <div class="mod-card {{ $on ? 'on' : '' }}">
      <div class="mod-top"><span class="mod-ic">@include('partials.icon', ['name' => $icon])</span><span class="mod-st">{{ $on ? 'On' : 'Not switched on' }}</span></div>
      <h2>{{ $name }}</h2>
      <p>{{ $desc }}</p>
      @if ($on && isset($guides[$k]))<p class="mod-guide">@if ($guides[$k]['done'] === $guides[$k]['total'])<b style="color:#4f7a4a">✓ Set up</b>@else<a href="{{ route('app.setup', [$r, 'm' => $k]) }}">Set-up guide: {{ $guides[$k]['done'] }} of {{ $guides[$k]['total'] }} done →</a>@endif</p>@endif
      @if ($demo)
        <div class="row" style="gap:8px;flex-wrap:wrap">
          @if ($on && ($links[$k] ?? null))<a class="btn btn-ghost btn-sm" href="{{ $links[$k] }}">Open {{ $name }}</a>@endif
          <form method="post" action="{{ route('app.settings.modules.toggle', $r) }}">@csrf<input type="hidden" name="module" value="{{ $k }}"><input type="hidden" name="on" value="{{ $on ? 0 : 1 }}"><button class="btn btn-sm {{ $on ? 'btn-ghost' : 'btn-primary' }}">{{ $on ? 'Switch off' : 'Switch on' }}</button></form>
        </div>
      @else
        @php $included = in_array($k, $AD::included(), true); @endphp
        <p class="mod-price">{{ $included ? 'Included in every plan' : ($allIn ? 'Included in Pro' : '£' . $each . ' a month') }}</p>
        <div class="row" style="gap:8px;flex-wrap:wrap">
          @if ($on && ($links[$k] ?? null))<a class="btn btn-ghost btn-sm" href="{{ $links[$k] }}">Open {{ $name }}</a>@endif
          @if ($owner)
            <form method="post" action="{{ route('app.settings.modules.toggle', $r) }}" @if ($on && ! $included && ! $allIn) onsubmit="return confirm('Remove {{ $name }}? Its pages stop working for customers and staff, and it comes off your next bill. Nothing you set up is deleted.')" @endif>@csrf<input type="hidden" name="module" value="{{ $k }}"><input type="hidden" name="on" value="{{ $on ? 0 : 1 }}">
              <button class="btn btn-sm {{ $on ? 'btn-ghost' : 'btn-primary' }}">{{ $on ? ($included || $allIn ? 'Switch off' : 'Remove') : ($included || $allIn ? 'Switch on' : 'Add for £' . $each . ' a month') }}</button></form>
          @elseif (! $on)<span class="muted" style="font-size:13px">Ask the owner to add it.</span>@endif
        </div>
      @endif
    </div>
  @endforeach
</div>
@endsection
