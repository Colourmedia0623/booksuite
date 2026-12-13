@extends('layouts.bare')
@section('title', 'Your stay · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); $st = $s->status; @endphp
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Your stay · {{ $s->ref }}</p></div>
    <div class="bookcard-body">
      @include('partials.flash')
      @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
      @if (request('paid') && $st === 'awaiting_payment')<p class="notice notice-info">Thank you. We’re just confirming your payment: this page will update in a moment.</p><script>setTimeout(function () { location.replace(location.pathname); }, 4000);</script>@endif
      <p class="staystatus st-{{ $st }}">{{ ['awaiting_payment' => 'Waiting for payment', 'confirmed' => 'Booked', 'checked_in' => 'Checked in', 'checked_out' => 'Thank you for staying', 'cancelled' => 'Cancelled', 'no_show' => 'Cancelled', 'expired' => 'Not completed'][$st] ?? $st }}</p>
      <h2 style="margin:6px 0">{{ $s->type->name }}</h2>
      <p>{{ $s->dates() }}<br>{{ $s->adults }} adult{{ $s->adults === 1 ? '' : 's' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }} · {{ $s->name }}</p>
      <p class="muted">Check-in from {{ $r->setting('stays_checkin') }} · check-out by {{ $r->setting('stays_checkout') }}</p>
      <table class="staysum">
        <tr><td>{{ $s->nightCount() }} night{{ $s->nightCount() === 1 ? '' : 's' }}</td><td>{{ $m($s->room_pence) }}</td></tr>
        @foreach ((array) $s->extras as $x)<tr><td>{{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
        @foreach ($s->charges->where('kind', 'charge') as $c)<tr><td>{{ $c->description }}</td><td>{{ $m($c->amount_pence) }}</td></tr>@endforeach
        <tr class="tot"><td>Total</td><td>{{ $m($s->totalDue()) }}</td></tr>
        @foreach ($s->charges->whereIn('kind', ['payment', 'refund']) as $c)<tr><td>{{ $c->description }}</td><td>{{ $c->kind === 'refund' ? '' : '−' }}{{ $m($c->amount_pence) }}</td></tr>@endforeach
        <tr class="tot"><td>To pay</td><td>{{ $m(max(0, $s->balance())) }}</td></tr>
      </table>
      @if ($st === 'awaiting_payment' || $st === 'expired')
        <form method="post">@csrf<input type="hidden" name="do" value="complete"><button class="btn btn-primary btn-lg btn-block">{{ $s->pay_mode === 'guarantee' ? 'Add your card to confirm' : 'Pay to confirm' }}</button></form>
        <p class="muted" style="font-size:13px">{{ $st === 'expired' ? 'Your booking wasn’t completed in time. You can try again if the dates are still free.' : 'We hold the dates for 30 minutes while you pay.' }}</p>
      @elseif ($canPay && $s->balance() > 0)
        <form method="post">@csrf<input type="hidden" name="do" value="pay"><button class="btn btn-primary btn-block">Pay {{ $m($s->balance()) }} now</button></form>
      @endif
      @if ($s->pay_mode === 'guarantee' && $s->stripe_pm && $st === 'confirmed')<p class="muted" style="font-size:13px">Your card is saved to guarantee this stay.</p>@endif
      @if ($s->requests)<p class="muted">Your note: “{{ $s->requests }}”</p>@endif
      @if (in_array($st, ['confirmed', 'awaiting_payment']) && $s->arrival->gte($r->wallNow()->startOfDay()))
        <form method="post" onsubmit="return confirm('{{ $s->canCancelFree() ? 'Cancel this stay? Anything you’ve paid online will be refunded.' : 'Cancel this stay? It’s after the free cancellation date, so payments already made aren’t refunded.' }}')" style="margin-top:16px">@csrf<input type="hidden" name="do" value="cancel">
          <button class="btn btn-ghost">Cancel stay</button>
          <small class="muted">{{ $s->canCancelFree() ? 'Free cancellation until ' . $s->freeCancelUntil()->format('D j M Y') . '.' : 'The free cancellation date has passed.' }}</small>
        </form>
      @endif
      <p class="muted" style="margin-top:16px">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
      @if ($r->online_enabled && in_array($st, ['confirmed', 'checked_in']))<p><a class="btn btn-ghost" href="{{ $r->publicUrl() }}">Book a table for dinner</a></p>@endif
    </div>
  </div>
  @include('public.partials.legal-links')
</div>
@endsection
