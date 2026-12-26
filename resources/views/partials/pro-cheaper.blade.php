{{-- When a plan plus its add-on modules costs more than Pro, which includes them all. Needs $r. --}}
@php
  $pcAd = \App\Support\Addons::class; $pcPlan = $r->subscribedPlan(); $pcN = count($pcAd::paid($r));
  $pcBase = $pcPlan ?? 'growth'; $pcPro = (int) config('booksuite.plans.pro.month');
  $pcNow = (int) config('booksuite.plans.' . $pcBase . '.month') + $pcAd::cost($pcN);
@endphp
@if ($pcN && ! $pcAd::coversAll($pcPlan) && $pcBase !== 'pro' && $pcNow > $pcPro)
  <div class="notice notice-info" style="margin-top:12px;max-width:760px">
    <b>Pro would cost you less.</b> {{ $pcPlan ? 'Your' : 'On' }} {{ config('booksuite.plans.' . $pcBase . '.name') }} plan with {{ $pcN }} add-on {{ $pcN === 1 ? 'module' : 'modules' }} comes to £{{ $pcNow }} a month. Pro is £{{ $pcPro }} a month and includes every module.
    @if (auth()->user()->is_admin || auth()->user()->can_($r, 'owner'))<a href="{{ route('app.billing', $r) }}">{{ $pcPlan ? 'Switch to Pro →' : 'Choose Pro →' }}</a>@endif
  </div>
@endif
