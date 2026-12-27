@extends('layouts.app')
@section('title', $f->title)
@section('heading', $f->title)
@php
  $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $num = fn ($p) => number_format($p / 100, 2, '.', '');
  $kinds = ['room' => __('Room hire'), 'package' => __('Packages')] + \App\Models\FunctionExtra::KINDS;
  $units = ['person' => __('each person'), 'item' => 'each', 'day' => __('a day'), 'hour' => __('an hour')];
  $today = $r->wallNow()->startOfDay();
@endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ $f->isWedding() && $r->allows('weddings') ? route('app.weddings', $r) : route('app.functions', $r) }}">← {{ $f->isWedding() ? __('Weddings') : __('Functions') }}</a>
  <button type="button" class="btn btn-primary" onclick="document.getElementById('fn-send').showModal()">@include('partials.icon', ['name' => 'mail']) {{ $f->sent_at ? __('Send the proposal again') : __('Send the proposal') }}</button>
@endsection
@section('content')
<div class="{{ $f->isWedding() ? 'wd-scope' : '' }}">
@include('app.functions.tabs')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<div class="fn-head">
  <div>
    <span class="fn-type t-{{ $f->type }}">{{ $f->typeLabel() }}</span>
    <b>{{ $fd($f->date, 'l j F Y') }}{{ $f->starts ? ', ' . $f->starts . ($f->ends ? '–' . $f->ends : '') : '' }}</b>
    <span>{{ __(':v1 :v2 · :v3:v4 · Ref :v5', ['v1' => ($f->guests), 'v2' => ($f->type === 'conference' ? 'delegates' : 'guests'), 'v3' => ($f->space?->name ?? 'No room yet'), 'v4' => ($f->layout ? ', ' . strtolower(\App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '') : ''), 'v5' => ($f->ref)]) }}</span>
  </div>
  <div class="fn-head-r">
    <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="status">
      <select name="status" class="fn-st st-{{ $f->status }}" onchange="this.form.submit()">@foreach (\App\Models\FunctionBooking::STATUSES as $k => $l)<option value="{{ $k }}" @selected($f->status === $k)>{{ $l }}</option>@endforeach</select>
    </form>
    <small>{{ $f->accepted_at ? 'Accepted by ' . $f->accepted_name . ' on ' . $fd($f->accepted_at, 'j M Y') : ($f->sent_at ? 'Proposal sent ' . $fd($f->sent_at, 'j M Y') : __('Proposal not sent yet')) }}</small>
  </div>
</div>
@foreach ($clashes as $c)<p class="notice notice-err">{{ __(':v1 is also booked that day for', ['v1' => ($f->space?->name)]) }} <a href="{{ route('app.functions.show', [$r, $c]) }}">{{ $c->title }}</a>{{ $c->starts ? ' (' . $c->starts . '–' . $c->ends . ')' : '' }}.</p>@endforeach
@if ($warning)<p class="notice notice-err">{{ $warning }}</p>@endif

<div class="fn-grid">
  <div>
    <form class="card" id="items" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="items">
      <h2>{{ __('What’s included') }}</h2>
      @if ($f->items->isEmpty())<p class="muted">{{ __('Nothing yet. Add room hire, a package, meals, breaks and equipment below.') }}</p>@endif
      @foreach ($f->items->groupBy('kind')->sortBy(fn ($g, $k) => array_search($k, array_keys($kinds))) as $k => $rows)
        <h3 class="fn-kind">{{ $kinds[$k] ?? ucfirst($k) }}</h3>
        <table class="fn-items">
          @foreach ($rows as $i)
            <tr>
              <td class="fn-t"><input type="time" name="items[{{ $i->id }}][time]" value="{{ $i->time }}" title="{{ __('Time') }}"></td>
              <td><input name="items[{{ $i->id }}][name]" value="{{ $i->name }}" class="fn-name" maxlength="150">@if ($i->by_client)<span class="fn-byc" title="{{ __('Chosen by the client in their portal') }}">{{ __('Client’s add-on') }}</span>@endif
                <input name="items[{{ $i->id }}][notes]" value="{{ $i->notes }}" class="fn-note" placeholder="{{ __('Note the client sees (on the proposal)') }}" maxlength="300">
                <input name="items[{{ $i->id }}][internal_notes]" value="{{ $i->internal_notes }}" class="fn-note fn-inote" placeholder="{{ __('Note for the team only (event order)') }}" maxlength="500"></td>
              <td class="fn-q"><input name="items[{{ $i->id }}][qty]" value="{{ rtrim(rtrim(number_format($i->qty, 2, '.', ''), '0'), '.') }}" inputmode="decimal"><small>× {{ $units[$i->unit] ?? $i->unit }}</small></td>
              <td class="fn-p"><input name="items[{{ $i->id }}][price]" value="{{ $num($i->unit_pence) }}" inputmode="decimal"></td>
              <td class="num"><b>{{ $mo($i->line()) }}</b></td>
              <td><button class="fn-x" form="rm-{{ $i->id }}" title="{{ __('Remove') }}">×</button></td>
            </tr>
          @endforeach
        </table>
      @endforeach
      @if ($f->items->count())
        @if ($f->shortfall())<div class="fn-sub"><span>{{ __('Minimum spend top-up (minimum :v1)', ['v1' => ($mo($f->min_spend_pence))]) }}</span><span>{{ $mo($f->shortfall()) }}</span></div>@endif
        <div class="fn-total"><span>{{ __('Total, VAT included') }}</span><b>{{ $mo($f->total()) }}</b></div>
        <div class="fn-sub"><span>{{ __('Of which VAT') }}</span><span>{{ $mo($f->vat()) }}</span></div>
        <div class="fn-sub"><span>{{ __('Per :v1', ['v1' => ($f->type === 'conference' ? 'delegate' : 'guest')]) }}</span><span>{{ $mo(intdiv($f->total(), max(1, $f->guests))) }}</span></div>
        <div class="row" style="justify-content:space-between;margin-top:10px"><small class="muted">{{ __('Change a number or price, or set a quantity to 0 to remove it.') }}</small><button class="btn btn-primary btn-sm">{{ __('Save changes') }}</button></div>
      @endif
    </form>
    @foreach ($f->items as $i)<form id="rm-{{ $i->id }}" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="remove"><input type="hidden" name="item" value="{{ $i->id }}"></form>@endforeach

    <div class="card">
      <h2>{{ __('Add to it') }}</h2>
      <div class="fn-add">
        @if ($packages->count())
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="package">
          <label class="field"><span>{{ __('A package') }}</span><select name="package_id">@foreach ($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->per_person_pence ? ' · ' . $mo($p->per_person_pence) . ' a head' : '' }}</option>@endforeach</select></label><button class="btn btn-ghost btn-sm">{{ __('Add') }}</button>
        </form>
        @endif
        @if ($spaces->count())
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="room">
          <label class="field"><span>{{ __('Room hire') }}</span><select name="space_id">@foreach ($spaces as $s)<option value="{{ $s->id }}" @selected($s->id === $f->function_space_id)>{{ $s->name }}</option>@endforeach</select></label>
          <label class="field"><span>{{ __('For') }}</span><select name="hire"><option value="day">{{ __('Full day') }}</option><option value="half">{{ __('Half day') }}</option><option value="evening">{{ __('Evening') }}</option></select></label><button class="btn btn-ghost btn-sm">{{ __('Add') }}</button>
        </form>
        @endif
        @foreach (\App\Models\FunctionExtra::KINDS as $k => $l)
          @if (isset($extras[$k]))
          <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="extra">
            <label class="field"><span>{{ $l }}</span><select name="extra_id">@foreach ($extras[$k] as $x)<option value="{{ $x->id }}">{{ $x->name }} · {{ $mo($x->price_pence) }} {{ \App\Models\FunctionExtra::UNITS[$x->unit] }}{{ $x->time ? ' · ' . $x->time : '' }}</option>@endforeach</select></label>
            <label class="field fn-qty"><span>{{ __('How many') }}</span><input name="qty" inputmode="decimal" placeholder="{{ $f->guests }}"></label>
            <button class="btn btn-ghost btn-sm">{{ __('Add') }}</button>
          </form>
          @endif
        @endforeach
        <details class="fn-custom"><summary>{{ __('Something else, not on the list') }}</summary>
          <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="custom">
            <label class="field"><span>{{ __('Kind') }}</span><select name="kind"><option value="service">{{ __('Service or extra') }}</option><option value="equipment">{{ __('Equipment') }}</option><option value="meal">{{ __('Meal') }}</option><option value="refreshment">{{ __('Refreshments') }}</option><option value="drink">{{ __('Drinks') }}</option><option value="room">{{ __('Room hire') }}</option></select></label>
            <label class="field" style="flex:2"><span>{{ __('What') }}</span><input name="name" required maxlength="150" placeholder="{{ __('e.g. Florist, string quartet, discount') }}"></label>
            <label class="field fn-qty"><span>{{ __('How many') }}</span><input name="qty" value="1" inputmode="decimal"></label>
            <label class="field"><span>{{ __('Charged') }}</span><select name="unit">@foreach ($units as $k => $l)<option value="{{ $k }}" @selected($k === 'item')>{{ $l }}</option>@endforeach</select></label>
            <label class="field fn-qty"><span>{{ __('Price') }}</span><input name="price" inputmode="decimal" required placeholder="0.00"></label>
            <button class="btn btn-ghost btn-sm">{{ __('Add') }}</button>
          </form>
          <p class="muted" style="font-size:12.5px;margin:4px 0 0">{{ __('Use a minus price for a discount.') }}</p>
        </details>
      </div>
      @if ($extras->isEmpty() && $spaces->isEmpty())<p class="muted">{{ __('Add your rooms, menus and equipment in') }} <a href="{{ route('app.functions.setup', $r) }}">{{ __('Rooms, menus & equipment') }}</a> {{ __('to pick from them here.') }}</p>@endif
    </div>

    <form class="card" id="timeline" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="timeline">
      <h2>{{ __('Run of the day') }}</h2>
      <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('Goes on the event order with the timed items above, e.g. “14:00 Ceremony”. The client sees it in their portal, except rows marked team only, e.g. “08:00 Set up room”.') }}</p>
      @php $tl = array_merge((array) $f->timeline, array_fill(0, 3, ['time' => '', 'text' => '', 'staff' => false])); @endphp
      @foreach ($tl as $n => $row)
        <div class="fn-tl"><input type="time" name="timeline[{{ $n }}][time]" value="{{ $row['time'] ?? '' }}"><input name="timeline[{{ $n }}][text]" value="{{ $row['text'] ?? '' }}" maxlength="300" placeholder="{{ __('What happens') }}"><label class="fn-tlstaff" title="{{ __('Only on the event order, not in the client’s portal') }}"><input type="checkbox" name="timeline[{{ $n }}][staff]" value="1" @checked(! empty($row['staff']))> {{ __('Team only') }}</label></div>
      @endforeach
      <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
    </form>

    <form class="card" id="beo" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="beo">
      <h2>{{ __('Notes for each team') }}</h2>
      <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('On the event order (BEO) only. The client never sees these.') }}</p>
      <div class="grid-2">
        @foreach (\App\Models\FunctionBooking::TEAMS as $k => $l)
          <label class="field"><span>{{ $l }}</span><textarea name="beo[{{ $k }}]" rows="2" maxlength="3000" placeholder="{{ ['kitchen' => 'e.g. Serve the top table first', 'bar' => 'e.g. Toast drinks poured by 15:45', 'setup' => 'e.g. Ivory linen, chair covers', 'av' => 'e.g. Radio mic for speeches', 'foh' => 'e.g. Coach arrives 13:30'][$k] }}">{{ $f->beo[$k] ?? '' }}</textarea></label>
        @endforeach
      </div>
      <div class="row" style="gap:8px"><button class="btn btn-ghost btn-sm">{{ __('Save') }}</button><a class="btn btn-ghost btn-sm" href="{{ route('app.functions.sheet', [$r, $f]) }}" target="_blank">{{ __('See the event order') }}</a></div>
    </form>
  </div>

  <div>
    <div class="card" id="pay">
      <h2>{{ __('Payments') }}</h2>
      <div class="kv"><span>{{ __('Total') }}</span><b>{{ $mo($f->total()) }}</b></div>
      <div class="kv"><span>{{ __('Paid') }}</span><b>{{ $mo($f->paid()) }}</b></div>
      <div class="kv"><span>{{ __('Still to pay') }}</span><b>{{ $mo($f->due()) }}</b></div>
      @if ($f->payments->count())
        <table class="fn-pay">
          @foreach ($f->payments as $p)
            <tr class="{{ ! $p->paid_at && $p->due_on && $p->due_on->lt($today) ? 'late' : '' }}">
              <td><b>{{ $p->label }}</b><small>{{ $p->paid_at ? 'Paid ' . $fd($p->paid_at, 'j M Y') . ($p->method ? ' · ' . ['stripe' => 'online', 'card' => 'card', 'cash' => 'cash', 'bank' => 'bank transfer', 'other' => 'other'][$p->method] : '') : 'Due ' . $fd($p->due_on, 'j M Y') }}</small></td>
              <td class="num">{{ $mo($p->amount_pence) }}</td>
              <td class="num">
                @if (! $p->paid_at)
                  <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:4px;justify-content:flex-end">@csrf<input type="hidden" name="do" value="paid"><input type="hidden" name="payment" value="{{ $p->id }}">
                    <select name="method" class="fn-mini"><option value="bank">{{ __('Bank') }}</option><option value="card">{{ __('Card') }}</option><option value="cash">{{ __('Cash') }}</option><option value="other">{{ __('Other') }}</option></select><button class="btn btn-ghost btn-sm">{{ __('Paid') }}</button></form>
                @elseif ($p->method !== 'stripe')
                  <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="unpay"><input type="hidden" name="payment" value="{{ $p->id }}"><button class="linkbtn">{{ __('Undo') }}</button></form>
                @endif
              </td>
            </tr>
          @endforeach
        </table>
      @else
        <p class="muted" style="font-size:13px">{{ __('No schedule yet. One is made when you send the proposal, or set it here.') }}</p>
      @endif
      <div class="row" style="gap:8px;flex-wrap:wrap;border-top:1px solid var(--line);padding-top:12px;margin-top:10px">
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="schedule"><input type="hidden" name="use" value="template"><button class="btn btn-ghost btn-sm" title="{{ __('Set up under Rooms, menus & add-ons') }}">{{ __('Use my :v1payment schedule', ['v1' => ($f->isWedding() ? 'wedding ' : '')]) }}</button></form>
        @if ($spreadMost >= 2 && $f->due())
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:4px">@csrf<input type="hidden" name="do" value="schedule">
          <select name="months" class="fn-mini">@for ($m = 2; $m <= $spreadMost; $m++)<option value="{{ $m }}">{{ __(':v1 months', ['v1' => ($m)]) }}</option>@endfor</select><button class="btn btn-ghost btn-sm">{{ __('Spread monthly') }}</button></form>
        @endif
      </div>
      <details style="margin-top:8px"><summary class="muted" style="font-size:13px">{{ __('A simple deposit and balance instead') }}</summary>
      <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin-top:8px">@csrf<input type="hidden" name="do" value="schedule">
        <label class="field" style="margin:0"><span>{{ __('Deposit %') }}</span><input name="deposit" type="number" min="0" max="100" value="{{ $r->setting('functions_deposit') ?? 25 }}" style="width:80px"></label>
        <label class="field" style="margin:0"><span>{{ __('Balance, days before') }}</span><input name="balance_days" type="number" min="0" max="365" value="{{ $r->setting('functions_balance_days') ?? 28 }}" style="width:90px"></label>
        <button class="btn btn-ghost btn-sm">{{ $f->payments->count() ? __('Redo unpaid instalments') : __('Make a schedule') }}</button>
      </form>
      </details>
      <details style="margin-top:10px"><summary class="muted" style="font-size:13px">{{ __('Add an instalment by hand') }}</summary>
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin-top:8px">@csrf<input type="hidden" name="do" value="instalment">
          <input name="label" placeholder="{{ __('e.g. Second instalment') }}" required maxlength="60" style="flex:1;min-width:140px"><input type="date" name="due_on" required><input name="amount" inputmode="decimal" placeholder="{{ __('Amount') }}" required style="width:100px"><button class="btn btn-ghost btn-sm">{{ __('Add') }}</button>
        </form>
      </details>
      <p class="muted" style="font-size:12.5px;margin:10px 0 0">{{ $online ? __('The client pays from their portal: each instalment, or any amount towards the balance, whenever suits them. ') : __('Connect Stripe in Payments to let clients pay online. Until then, mark payments as they come in. ') }}{{ $r->setting('functions_reminders') === false ? __('Payment reminders are off.') : __('They get a reminder a week before each instalment, on the day, and if it’s late.') }}</p>
    </div>

    <form class="card" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="details">
      <h2>{{ __('Details') }}</h2>
      <div class="grid-2">
        <label class="field"><span>{{ __('Kind') }}</span><select name="type">@foreach (\App\Models\FunctionBooking::TYPES as $k => $l)<option value="{{ $k }}" @selected($f->type === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Name') }}</span><input name="title" value="{{ $f->title }}" required maxlength="150"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Client') }}</span><input name="client_name" value="{{ $f->client_name }}" required maxlength="120"></label>
        <label class="field"><span>{{ __('Company') }}</span><input name="company" value="{{ $f->company }}" maxlength="120"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ $f->email }}" required></label>
        <label class="field"><span>{{ __('Phone') }}</span><input name="phone" value="{{ $f->phone }}"></label>
      </div>
      <div class="grid-3">
        <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" value="{{ $f->date->format('Y-m-d') }}" required></label>
        <label class="field"><span>{{ __('From') }}</span><input type="time" name="starts" value="{{ $f->starts }}"></label>
        <label class="field"><span>{{ __('Until') }}</span><input type="time" name="ends" value="{{ $f->ends }}"></label>
      </div>
      <div class="grid-3">
        <label class="field"><span>{{ __('Guests') }}</span><input type="number" name="guests" min="1" max="5000" value="{{ $f->guests }}" required></label>
        <label class="field"><span>{{ __('Room') }}</span><select name="function_space_id"><option value="">–</option>@foreach ($spaces as $s)<option value="{{ $s->id }}" @selected($s->id === $f->function_space_id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Layout') }}</span><select name="layout"><option value="">–</option>@foreach (\App\Models\FunctionSpace::LAYOUTS as $k => $l)<option value="{{ $k }}" @selected($f->layout === $k)>{{ $l }}{{ $f->space && ($n = ($f->space->layouts[$k] ?? null)) ? ' (' . $n . ')' : '' }}</option>@endforeach</select></label>
      </div>
      <div class="grid-3">
        <label class="field"><span>{{ __('Hold provisionally until') }}</span><input type="date" name="hold_until" value="{{ $f->hold_until?->format('Y-m-d') }}"></label>
        <label class="field"><span>{{ __('Minimum spend') }} <small>{{ __('(optional)') }}</small></span><input name="min_spend" inputmode="decimal" value="{{ $f->min_spend_pence ? number_format($f->min_spend_pence / 100, 2, '.', '') : '' }}" placeholder="{{ $f->space?->min_spend_pence ? number_format($f->space->min_spend_pence / 100, 0, '.', '') : '' }}"></label>
        <label class="field"><span>{{ __('Minimum numbers') }} <small>{{ __('(optional)') }}</small></span><input type="number" name="min_guests" min="0" max="5000" value="{{ $f->min_guests }}"></label>
      </div>
      <label class="check"><input type="checkbox" name="portal_guests" value="1" @checked($f->portal_guests)> {{ __('The client keeps their guest list and seating plan in their portal') }}</label>
      <label class="field"><span>{{ __('What the client asked for') }} <small>{{ __('(dietary needs, access, timings)') }}</small></span><textarea name="client_notes" rows="3">{{ $f->client_notes }}</textarea></label>
      <label class="field"><span>{{ __('Notes') }} <small>{{ __('(staff only)') }}</small></span><textarea name="notes" rows="2">{{ $f->notes }}</textarea></label>
      <button class="btn btn-primary">{{ __('Save') }}</button>
    </form>
    @if ($f->enquiry)<p class="muted" style="font-size:13px">{{ __('From an') }} <a href="{{ route('app.groups.show', [$r, $f->enquiry]) }}">{{ __('enquiry sent :v1', ['v1' => ($fd($f->enquiry->created_at, 'j M'))]) }}</a>.</p>@endif
    @if (auth()->user()->can_($r, 'manager') && ! $f->paid())
      <form method="post" action="{{ route('app.functions.destroy', [$r, $f]) }}" onsubmit="return confirm('Delete this function and everything on it?')">@csrf @method('DELETE')<button class="linkbtn danger">{{ __('Delete this function') }}</button></form>
    @endif
  </div>
</div>

<dialog class="spa-dlg" id="fn-send">
  <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="send">
    <h2>{{ __('Email the proposal to :v1', ['v1' => ($f->client_name)]) }}</h2>
    <p class="muted">{{ __(':v1 gets a link to their proposal: everything included, the price and the payment schedule. They can accept it online:v2.', ['v1' => ($f->email), 'v2' => ($online ? ' and pay the deposit by card' : '')]) }}</p>
    @if (! $f->payments->count())<p class="muted" style="font-size:13px">{{ __('A payment schedule will be made first: :v1% deposit, the balance :v2 days before.', ['v1' => ($r->setting('functions_deposit') ?? 25), 'v2' => ($r->setting('functions_balance_days') ?? 28)]) }}</p>@endif
    <label class="field"><span>{{ __('A note at the top') }} <small>{{ __('(optional)') }}</small></span><textarea name="note" rows="4" maxlength="2000" placeholder="{{ __('Thanks for thinking of us…') }}"></textarea></label>
    <div class="row" style="gap:8px;justify-content:flex-end"><button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">{{ __('Cancel') }}</button><button class="btn btn-primary">{{ __('Send') }}</button></div>
  </form>
</dialog>
</div>
@endsection
