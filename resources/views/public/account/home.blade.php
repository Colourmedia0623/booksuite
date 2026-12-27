@extends('public.account.layout', ['title' => 'My bookings'])
@php $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d->format(\App\Support\Region::fmt($x)); @endphp
@section('acc')
<h1 class="acc-h">{{ __('Hello :v1', ['v1' => (\App\Support\Wording::greetName($g->name))]) }}</h1>
@if ($m)
  <div class="acc-member">
    <div><small>{{ __(':v1 member', ['v1' => ($m->plan->name)]) }}</small><b>{{ $g->name }}</b><span>{{ __('No. :v1', ['v1' => ($m->number)]) }}</span></div>
    <div class="acc-member-r">@if ($m->status === 'past_due')<em class="warn">{{ __('Payment overdue') }}</em>@else<em>{{ __('Active') }}</em>@endif<small>{{ $m->auto_renew ? __('Renews') : __('Ends') }} {{ $f($m->renews_on, 'j M Y') }}</small></div>
  </div>
@elseif ($pending)
  <p class="acc-note">{{ __('Your :v1 membership is waiting for its first payment.', ['v1' => ($pending->plan->name)]) }} <a href="{{ route('public.account.membership', $r) }}">{{ __('Finish joining') }}</a></p>
@endif
<section class="acc-card">
  <h2>{{ __('Coming up') }}</h2>
  @forelse ($up as $x)
    <div class="acc-row">
      <span class="acc-date"><b>{{ $f($x['when'], 'j') }}</b><small>{{ $f($x['when'], 'M') }}</small></span>
      <span class="acc-what"><small>{{ $x['kind'] }}</small><b>{{ $x['title'] }}</b><span>{{ $f($x['when'], 'l') }}{{ $x['sub'] ? ' · ' . $x['sub'] : '' }}{{ ! empty($x['free']) ? __(' · included in your membership') : '' }}</span></span>
      <span class="acc-act">
        @if ($x['url'])<a class="acc-btn ghost" href="{{ $x['url'] }}">{{ __('View or change') }}</a>@endif
        @if (! empty($x['id']))<form method="post" action="{{ route('public.account.booking.cancel', [$r, $x['id']]) }}" onsubmit="return confirm('Cancel this booking?')">@csrf<button class="acc-btn ghost">{{ __('Cancel') }}</button></form>@endif
      </span>
    </div>
  @empty
    <p class="acc-muted">{{ __('Nothing booked yet.') }} @if ($r->allows('leisure'))<a href="{{ route('public.account.book', $r) }}">{{ __('Book something') }}</a>@endif</p>
  @endforelse
</section>
@if ($vouchers->count())
<section class="acc-card">
  <h2>{{ __('Gift vouchers') }}</h2>
  @foreach ($vouchers as $v)
    <div class="acc-row"><span class="acc-what"><b>{{ $v->label() }}</b><span>{{ __(':v1 · :v2 left · code :v3', ['v1' => (ucfirst($v->status)), 'v2' => ($money($v->balance_pence)), 'v3' => ($v->code)]) }}</span></span><span class="acc-act"><a class="acc-btn ghost" href="{{ $v->url() }}">{{ __('Open') }}</a></span></div>
  @endforeach
</section>
@endif
@if ($past->count())
<section class="acc-card">
  <h2>{{ __('Before') }}</h2>
  @foreach ($past->take(30) as $x)
    <div class="acc-row past"><span class="acc-date"><b>{{ $f($x['when'], 'j') }}</b><small>{{ $f($x['when'], 'M y') }}</small></span><span class="acc-what"><small>{{ $x['kind'] }}</small><b>{{ $x['title'] }}</b><span>{{ ucfirst(str_replace('_', ' ', $x['status'])) }}</span></span></div>
  @endforeach
</section>
@endif
@endsection
