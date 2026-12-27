@extends('public.account.layout', ['title' => 'Membership'])
@php $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d->format(\App\Support\Region::fmt($x)); @endphp
@section('acc')
@if ($m && $m->status !== 'pending')
  <div class="acc-member big">
    <div><small>{{ $m->plan->name }}</small><b>{{ $g->name }}</b><span>{{ __('Member no. :v1 · since :v2', ['v1' => ($m->number), 'v2' => ($f($m->starts_on, 'F Y'))]) }}</span></div>
    <div class="acc-member-r">@if ($m->status === 'past_due')<em class="warn">{{ __('Payment overdue') }}</em>@else<em>{{ __('Active') }}</em>@endif<small>{{ $m->auto_renew ? __('Renews') : __('Ends') }} {{ $f($m->renews_on, 'j M Y') }}</small></div>
  </div>
  <div class="acc-two">
    <section class="acc-card">
      <h2>{{ __('What you get') }}</h2>
      <ul class="acc-list">@foreach ($m->plan->benefits() as $b)<li>{{ $b }}</li>@endforeach</ul>
      <h2 style="margin-top:18px">{{ __('Paying') }}</h2>
      <p>{{ $money($m->price_pence) }} {{ $m->plan->period === 'year' ? __('a year') : __('a month') }} · {{ \App\Models\Membership::PAY[$m->pay_method] }}</p>
      @if ($m->status === 'past_due')<p class="acc-err">{{ __('Your last payment didn’t go through. Please pay now to keep your membership.') }}</p>@endif
      <div class="acc-btns">
        @if ($online && ($m->pay_method === 'link' || $m->status === 'past_due') && $m->auto_renew && ! $m->stripe_subscription)<form method="post" action="{{ route('public.account.pay', $r) }}">@csrf<button class="acc-btn">{{ __('Pay :v1', ['v1' => ($m->status === 'past_due' ? 'now' : 'for the next ' . ($m->plan->period === 'year' ? 'year' : 'month'))]) }}</button></form>@endif
        @if ($m->stripe_customer)<form method="post" action="{{ route('public.account.card', $r) }}">@csrf<button class="acc-btn ghost">{{ __('Change my card') }}</button></form>@endif
        @if ($m->auto_renew)<form method="post" action="{{ route('public.account.cancel', $r) }}" onsubmit="return confirm('Stop your membership renewing? You keep your benefits until it ends.')">@csrf<button class="acc-btn ghost">{{ __('Cancel my membership') }}</button></form>@endif
      </div>
    </section>
    <section class="acc-card">
      <h2>{{ __('Payments') }}</h2>
      @forelse ($m->payments as $p)<div class="acc-kv"><span>{{ $f($p->created_at, 'j M Y') }} · {{ \App\Models\Membership::METHODS[$p->method] ?? $p->method }}<br><small class="acc-muted">{{ $p->covers_from ? $f($p->covers_from, 'j M') . ' – ' . $f($p->covers_to, 'j M Y') : '' }}</small></span><b>{{ $money($p->amount_pence) }}</b></div>@empty<p class="acc-muted">{{ __('None yet.') }}</p>@endforelse
    </section>
  </div>
@else
  <h1 class="acc-h">{{ __('Become a member') }}</h1>
  @if ($m)<p class="acc-note">{{ __('You started joining :v1.', ['v1' => ($m->plan->name)]) }} @if ($online)<form method="post" action="{{ route('public.account.pay', $r) }}" style="display:inline">@csrf<button class="acc-btn">{{ __('Pay and finish joining') }}</button></form>@else {{ __('Please pay at reception to finish joining.') }}@endif</p>@endif
  <div class="acc-plans">
    @forelse ($plans as $p)
      <section class="acc-card acc-plan acc-plan-row">
        <div class="ap-what">
          <h2>{{ $p->name }}</h2>
          @if ($p->description)<p>{{ $p->description }}</p>@endif
          <ul class="acc-list">@foreach ($p->benefits() as $bn)<li>{{ $bn }}</li>@endforeach</ul>
        </div>
        <div class="ap-buy">
        <p class="acc-price">{{ $p->priceText() }}</p>
        @if ($p->joining_pence)<p class="acc-muted">{{ __('Plus :v1 to join', ['v1' => ($money($p->joining_pence))]) }}</p>@endif
        @if ($p->isFull())<p class="acc-muted">{{ __('Full at the moment. Ask us to join the waiting list.') }}</p>
        @elseif ($online)
          <form method="post" action="{{ route('public.account.join', [$r, $p]) }}">@csrf
            <label class="acc-check"><input type="radio" name="pay" value="card" checked> {{ __('Pay :v1 by card, automatically', ['v1' => ($p->period === 'year' ? 'yearly' : 'monthly')]) }}</label>
            <label class="acc-check"><input type="radio" name="pay" value="link"> {{ __('Pay one :v1 at a time (we’ll email you before it renews)', ['v1' => ($p->period)]) }}</label>
            <button class="acc-btn">{{ __('Join :v1', ['v1' => ($p->name)]) }}</button>
          </form>
        @else<p class="acc-muted">{{ __('Ask at reception to join.') }}</p>@endif
        </div>
      </section>
    @empty
      <p class="acc-muted">{{ __('There are no memberships to join online at the moment.') }}</p>
    @endforelse
  </div>
@endif
@foreach ($history as $h)<p class="acc-muted" style="font-size:13px">{{ $h->plan->name }}: {{ strtolower(\App\Models\Membership::STATUSES[$h->status]) }}{{ $h->renews_on ? ', ended ' . $f($h->renews_on, 'j M Y') : '' }}.</p>@endforeach
@endsection
