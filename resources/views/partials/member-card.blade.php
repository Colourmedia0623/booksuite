@php
  // One membership as a card: on the member page (with actions) and on the guest profile.
  $r ??= $restaurant;
  $mo ??= fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $f ??= fn ($d, $x) => $d ? \Carbon\Carbon::parse($d)->format(\App\Support\Region::fmt($x)) : null;
  $payShort ??= ['card' => __('Card, taken automatically'), 'link' => __('Pays online by link'), 'staff' => __('Pays at reception')];
  $length ??= fn ($x) => $x->plan?->period === 'year' ? __('12 months') : __('Monthly, rolling');
  $live = in_array($m->status, ['active', 'past_due', 'pending'], true);
  $online ??= false;
@endphp
  <div class="mp-card">
    <div class="mp-card-top"><b>@include('partials.icon', ['name' => 'card']) {{ $m->plan->name }}</b>
      <span class="row" style="gap:8px"><span class="mem-st st-{{ $m->status }}">{{ \App\Models\Membership::STATUSES[$m->status] }}</span>@if ($manage)<button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('mp-edit').showModal()">Change</button>@else<a class="btn btn-ghost btn-sm" href="{{ route('app.members.show', [$r, $m]) }}">View</a>@endif</span></div>
    <div class="mp-grid">
      <div><small>Membership type</small><span>{{ $m->plan->name }}</span></div>
      <div><small>Contract length</small><span>{{ $length($m) }}</span></div>
      <div><small>Start date</small><span>{{ $f($m->starts_on, 'd/m/Y') ?? '–' }}</span></div>
      <div><small>{{ $m->auto_renew ? 'Paid up until' : 'Expiry date' }}</small><span>{{ $f($m->renews_on, 'd/m/Y') ?? '–' }}</span></div>
      <div><small>Auto-renewal</small><span class="mp-dot {{ $m->auto_renew && $live ? 'on' : '' }}">{{ $m->auto_renew && $live ? 'On' : 'Off' }}</span></div>
      <div><small>Next payment date</small><span>{{ $m->auto_renew && $live ? ($f($m->status === 'pending' ? now() : $m->renews_on, 'd/m/Y')) : 'None' }}</span></div>
      <div><small>Payment method</small><span>{{ $payShort[$m->pay_method] ?? $m->pay_method }}</span></div>
      <div><small>Next payment value</small><span>{{ $m->auto_renew && $live ? $mo($m->price_pence + ($m->status === 'pending' ? $m->plan->joining_pence : 0)) : '–' }}</span></div>
    </div>
    @if ($manage)
    <div class="mp-actions">
      @if ($online && $m->pay_method !== 'staff' && $live)<form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf<input type="hidden" name="do" value="link"><button class="btn btn-ghost btn-sm">Email a link to pay</button></form>@endif
      @if ($m->auto_renew && $live)
        <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" onsubmit="return confirm('Stop this membership renewing? They keep their benefits until it ends.')">@csrf<input type="hidden" name="do" value="cancel"><button class="btn btn-ghost btn-sm">Stop it renewing</button></form>
        <form method="post" action="{{ route('app.members.update', [$r, $m]) }}" onsubmit="return confirm('End this membership today?')">@csrf<input type="hidden" name="do" value="cancel"><input type="hidden" name="now" value="1"><button class="btn btn-ghost btn-sm danger">End it now</button></form>
      @else
        <form method="post" action="{{ route('app.members.update', [$r, $m]) }}">@csrf<input type="hidden" name="do" value="restart"><button class="btn btn-ghost btn-sm">Renew again</button></form>
      @endif
    </div>
    @endif
  </div>
