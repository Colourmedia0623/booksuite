@extends('layouts.app')
@section('title', $s->name . ' · stay')
@section('heading', $s->name)
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $live = $s->holds(); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.stays.folio', [$r, $s]) }}" target="_blank">{{ __('Print bill') }}</a>
  <a class="btn btn-ghost" href="{{ route('app.stays.email', [$r, $s]) }}" target="_blank">{{ __('See guest email') }}</a>
  <a class="btn btn-ghost" href="{{ route('app.stays', [$r, 'from' => $s->arrival->subDay()->format('Y-m-d')]) }}">{{ __('Calendar') }}</a>
@endsection
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}
  @if (session('checkout_anyway'))<form method="post" action="{{ route('app.stays.status', [$r, $s]) }}" style="display:inline">@csrf<input type="hidden" name="do" value="check_out"><input type="hidden" name="anyway" value="1"><button class="btn btn-ghost btn-sm">{{ __('Check out anyway') }}</button></form>@endif
</div>@endif
@if ($clash)<div class="notice notice-warn">{{ __('This room is also booked elsewhere for these dates (:v1). Move one of the bookings.', ['v1' => ($clash->label())]) }}</div>@endif

<div class="grid-2" style="gap:16px;align-items:start">
<div>
  <div class="card">
    <div class="row" style="justify-content:space-between;gap:10px;align-items:flex-start">
      <div>
        <p style="margin:0;font-size:18px;font-weight:800">{{ $s->unit?->name ?? $s->type->name }}</p>
        <p class="muted" style="margin:2px 0 0">{{ $s->dates() }} · {{ $s->adults }} {{ $s->adults === 1 ? 'adult' : 'adults' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }}</p>
        @if ($s->staying_name)<p style="margin:4px 0 0;font-size:14px"><b>{{ __('Staying:') }}</b> {{ $s->staying_name }} <span class="muted">{{ __('(booked by :v1)', ['v1' => ($s->name)]) }}</span></p>@endif
        @if ($s->address || $s->country)<p class="muted" style="margin:2px 0 0;font-size:13px">{{ collect([$s->address, $s->country ? (\App\Support\Region::COUNTRIES[$s->country]['name'] ?? $s->country) : null])->filter()->implode(', ') }}</p>@endif
        @if ($s->package)<p class="muted" style="margin:2px 0 0;font-size:13px">{{ __('Rate: :v1:v2', ['v1' => ($s->package->name), 'v2' => ($s->package->nonrefundable ? ' (non-refundable)' : '')]) }}</p>@endif
        <p class="muted" style="margin:2px 0 0;font-size:13px">{{ __('Ref :v1 · :v2 · :v3:v4', ['v1' => ($s->ref), 'v2' => (ucfirst($s->source)), 'v3' => (\App\Models\Stay::PAY[$s->pay_mode] ?? ''), 'v4' => ($s->stripe_pm ? ' · card saved' : '')]) }}</p>
      </div>
      <span class="badge">{{ \App\Models\Stay::STATUSES[$s->status] ?? $s->status }}</span>
    </div>
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:14px">
      @if ($s->status === 'confirmed')<form method="post" action="{{ route('app.stays.status', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="check_in"><button class="btn btn-primary">{{ __('Check in') }}</button></form>@endif
      @if ($s->status === 'checked_in')
        <form method="post" action="{{ route('app.stays.status', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="check_out"><button class="btn btn-primary">{{ __('Check out') }}</button></form>
        <form method="post" action="{{ route('app.stays.status', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="undo_check_in"><button class="btn btn-ghost">{{ __('Undo check-in') }}</button></form>
      @endif
      @if ($s->email && $live)<form method="post" action="{{ route('app.stays.link', [$r, $s]) }}">@csrf<button class="btn btn-ghost">{{ __('Email booking:v1', ['v1' => ($s->balance() > 0 ? ' & pay link' : '')]) }}</button></form>@endif
      @if (in_array($s->status, ['cancelled', 'no_show', 'expired'], true))<form method="post" action="{{ route('app.stays.status', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="reinstate"><button class="btn btn-ghost">{{ __('Reinstate') }}</button></form>@endif
    </div>
    <div style="margin-top:12px">@include('app.stays.tags', ['s' => $s])</div>
    @if ($s->package || $s->promo)<p style="margin:8px 0 0">@if ($s->package)<span class="badge">{{ __('Package: :v1', ['v1' => ($s->package->name)]) }}</span>@endif @if ($s->promo)<span class="badge">{{ $s->promo->code ? 'Code ' . $s->promo->code : 'Offer: ' . $s->promo->name }}</span>@endif</p>@endif
    @if ($s->requests)<p style="margin:10px 0 0"><b>{{ __('Requests:') }}</b> {{ $s->requests }}</p>@endif
    @if ($s->notes)<p style="margin:6px 0 0"><b>{{ __('Team notes:') }}</b> {{ $s->notes }}</p>@endif
    @if ($s->cancel_reason)<p class="muted" style="margin:6px 0 0">{{ $s->cancel_reason }}</p>@endif
  </div>

  <details class="card"><summary style="cursor:pointer;font-weight:700">{{ __('Change the booking') }}</summary>
    <form method="post" action="{{ route('app.stays.update', [$r, $s]) }}" style="margin-top:10px">@csrf
      <div class="grid-2">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" value="{{ $s->name }}"></label>
        <label class="field"><span>{{ __('Room') }}</span><select name="stay_unit_id">@foreach ($free as $u)<option value="{{ $u->id }}" @selected($u->id === $s->stay_unit_id)>{{ $u->name }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190" value="{{ $s->email }}"></label>
        <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40" value="{{ $s->phone }}"></label>
        <label class="field"><span>{{ __('Arriving') }}</span><input type="date" name="arrival" required value="{{ $s->arrival->format('Y-m-d') }}"></label>
        <label class="field"><span>{{ __('Nights') }}</span><input type="number" name="nights" min="1" max="120" required value="{{ $s->nightCount() }}"></label>
        <label class="field"><span>{{ __('Adults') }}</span><input type="number" name="adults" min="1" max="40" value="{{ $s->adults }}"></label>
        <label class="field"><span>{{ __('Children') }}</span><input type="number" name="children" min="0" max="40" value="{{ $s->children }}"></label>
        <label class="field"><span>{{ __('Arriving at') }}</span><input name="eta" maxlength="20" value="{{ $s->eta }}"></label>
      </div>
      @include('app.stays.more-fields', ['t' => null, 'petFee' => 0, 'opts' => array_values(array_unique(array_merge($r->stayRequestOptions(), (array) $s->special))), 'old' => $s])
      <label class="field"><span>{{ __('Requests') }}</span><textarea name="requests" rows="2" maxlength="1000">{{ $s->requests }}</textarea></label>
      <label class="field"><span>{{ __('Team notes') }}</span><textarea name="notes" rows="2" maxlength="2000">{{ $s->notes }}</textarea></label>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="keep_price" value="1"> {{ __('Keep the price if the dates or room change') }}</label>
      <div><button class="btn btn-primary btn-sm">{{ __('Save') }}</button> <small class="muted">{{ __('The rooms listed are the ones free for these dates.') }}</small></div>
    </form>
  </details>

  <div class="card">
    <h2>{{ __('Eating with us') }}</h2>
    @php $tbs = $s->tableBookings->whereNotIn('status', ['cancelled']); @endphp
    @forelse ($tbs as $b)
      <a class="row stayrow" href="{{ route('app.bookings.show', [$r, $b]) }}"><span><b>{{ __(':v1 at :v2', ['v1' => ($b->starts_at->format(\App\Support\Region::fmt('D j M'))), 'v2' => ($b->starts_at->format('H:i'))]) }}</b> {{ __('· table for :v1:v2', ['v1' => ($b->party), 'v2' => ($b->table ? ' · ' . $b->table->name : '')]) }}</span><span class="badge">{{ \App\Models\Booking::STATUSES[$b->status] ?? $b->status }}</span></a>
    @empty
      <p class="muted" style="margin:0 0 8px">{{ __('No table booked in the restaurant.') }}</p>
    @endforelse
    @foreach ($s->orders->whereNotIn('status', ['pending_payment']) as $o)
      <div class="row stayrow"><span>{{ __('Room service #:v1 · :v2', ['v1' => ($o->number), 'v2' => ($o->placed_at?->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M H:i')))]) }}</span><span>{{ $o->total() }} · {{ $o->statusLabel() }}</span></div>
    @endforeach
    @if ($live)
      <form method="post" action="{{ route('app.stays.table', [$r, $s]) }}" class="row" style="gap:8px;flex-wrap:wrap;align-items:flex-end;margin-top:10px">@csrf
        <label class="field" style="margin:0"><span>{{ __('Day') }}</span><select name="date">@foreach ($days as $dv => $dl)<option value="{{ $dv }}">{{ $dl }}</option>@endforeach</select></label>
        <label class="field" style="margin:0"><span>{{ __('Time') }}</span><input type="time" name="time" required value="19:00" step="900"></label>
        <label class="field" style="margin:0"><span>{{ __('People') }}</span><input type="number" name="party" min="1" max="40" value="{{ $s->guests() }}" style="width:80px"></label>
        <button class="btn btn-ghost">{{ __('Book a table') }}</button>
      </form>
    @endif
  </div>

  @if ($live)
  <details class="card"><summary style="cursor:pointer;font-weight:700">{{ __('Cancel or no-show') }}</summary>
    <form method="post" action="{{ route('app.stays.status', [$r, $s]) }}" style="margin-top:10px" onsubmit="return confirm('Are you sure?')">@csrf
      <label class="field"><span>{{ __('What happened') }}</span><select name="do"><option value="cancel">{{ __('Cancelled') }}</option><option value="no_show">{{ __('Didn’t arrive (no-show)') }}</option></select></label>
      <label class="field"><span>{{ __('Reason (optional)') }}</span><input name="reason" maxlength="200"></label>
      @if ($s->charges->where('method', 'stripe')->where('kind', 'payment')->count())<label class="switch" style="margin-bottom:8px"><input type="checkbox" name="refund" value="1" @checked($s->canCancelFree())> {{ __('Refund what they paid online:v1', ['v1' => ($s->canCancelFree() ? ' (inside the free cancellation time)' : '')]) }}</label>@endif
      @if ($s->email)<label class="switch" style="margin-bottom:12px"><input type="checkbox" name="tell_guest" value="1" checked> {{ __('Email the guest') }}</label>@endif
      <div><button class="btn btn-danger btn-sm">{{ __('Confirm') }}</button></div>
    </form>
    @if ($s->stripe_pm)<p class="muted" style="font-size:13px;margin:10px 0 0">{{ __('For a late cancellation or a no-show, charge the saved card from the bill on the right. Your policy: :v1.', ['v1' => (['night' => 'first night', 'full' => 'the full stay', 'none' => 'no charge'][$r->setting('stays_noshow')] ?? '')]) }}</p>@endif
  </details>
  @endif
</div>

<div>
  <div class="card">
    <h2 id="bill">{{ __('Bill') }}</h2>
    <table class="dtable" style="width:100%">
      <tr><td>{{ $s->type->name }} · {{ $s->nightCount() }} {{ $s->nightCount() === 1 ? 'night' : 'nights' }}</td><td style="text-align:right">{{ $m($s->room_pence) }}</td><td></td></tr>
      @foreach ((array) $s->extras as $x)<tr><td>{{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}@if (! empty($x['note']))<br><small class="muted">“{{ $x['note'] }}”</small>@endif</td><td style="text-align:right">{{ $m($x['pence']) }}</td><td></td></tr>@endforeach
      @foreach ($s->charges->where('kind', 'charge') as $c)<tr><td>{{ $c->description }} <small class="muted">{{ $c->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('j M H:i')) }}</small></td><td style="text-align:right">{{ $m($c->amount_pence) }}</td>
        <td>@if (! $c->check_id && ! $c->order_id)<form method="post" action="{{ route('app.stays.charge.remove', [$r, $s, $c]) }}" onsubmit="return confirm('Remove this?')">@csrf<button class="linkish" aria-label="{{ __('Remove') }}">✕</button></form>@endif</td></tr>@endforeach
      <tr><td><b>{{ __('Total') }}</b></td><td style="text-align:right"><b>{{ $m($s->totalDue()) }}</b></td><td></td></tr>
      @foreach ($s->charges->whereIn('kind', ['payment', 'refund']) as $c)<tr class="muted"><td>{{ $c->kind === 'refund' ? __('Refund') : __('Paid') }} · {{ $c->description }} <small>{{ $c->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('j M')) }}</small></td><td style="text-align:right">{{ $c->kind === 'refund' ? '+' : '−' }}{{ $m($c->amount_pence) }}</td>
        <td>@if (! $c->stripe_pi)<form method="post" action="{{ route('app.stays.charge.remove', [$r, $s, $c]) }}" onsubmit="return confirm('Remove this?')">@csrf<button class="linkish" aria-label="{{ __('Remove') }}">✕</button></form>@endif</td></tr>@endforeach
      <tr><td><b>{{ $s->balance() >= 0 ? __('Left to pay') : __('In credit') }}</b></td><td style="text-align:right"><b>{{ $m(abs($s->balance())) }}</b></td><td></td></tr>
    </table>
  </div>
  <div class="card">
    <h2>{{ __('Add to the bill') }}</h2>
    <form method="post" action="{{ route('app.stays.charge', [$r, $s]) }}">@csrf
      <div class="grid-2">
        <label class="field"><span>{{ __('What') }}</span><select name="kind" id="chKind">
          <option value="payment">{{ __('Payment taken here') }}</option>
          <option value="charge">{{ __('A charge (dinner, bar, late checkout…)') }}</option>
          @if ($s->stripe_pm && $stripeReady)<option value="card_on_file">{{ __('Charge the saved card') }}</option>@endif
          <option value="refund_line">{{ __('Refund given here') }}</option>
        </select></label>
        <label class="field"><span>{{ __('Amount (') }}@cur)</span><input type="number" step="0.01" min="0.01" name="amount" required value="{{ $s->balance() > 0 ? number_format($s->balance() / 100, 2, '.', '') : '' }}"></label>
        <label class="field"><span>{{ __('Description') }}</span><input name="description" maxlength="160"></label>
        <label class="field" id="chMethod"><span>{{ __('How') }}</span><select name="method"><option value="card">{{ __('Card') }}</option><option value="cash">{{ __('Cash') }}</option><option value="bank">{{ __('Bank transfer') }}</option></select></label>
      </div>
      <button class="btn btn-primary btn-sm">{{ __('Add') }}</button>
    </form>
    <p class="muted" style="font-size:13px;margin:10px 0 0">{{ __('Food and drink from the till: choose “Charge to room” when paying on the till and it lands here.') }}</p>
  </div>
</div>
</div>
<script>(() => { const k = document.getElementById('chKind'), m = document.getElementById('chMethod'); const f = () => m.hidden = !['payment', 'refund_line'].includes(k.value); k.addEventListener('change', f); f(); })();</script>
@endsection
