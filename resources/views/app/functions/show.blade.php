@extends('layouts.app')
@section('title', $f->title)
@section('heading', $f->title)
@php
  $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $num = fn ($p) => number_format($p / 100, 2, '.', '');
  $kinds = ['room' => 'Room hire', 'package' => 'Packages'] + \App\Models\FunctionExtra::KINDS;
  $units = ['person' => 'each person', 'item' => 'each', 'day' => 'a day', 'hour' => 'an hour'];
  $today = $r->wallNow()->startOfDay();
@endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.functions', $r) }}">← Functions</a>
  <a class="btn btn-ghost" href="{{ route('app.functions.sheet', [$r, $f]) }}" target="_blank">@include('partials.icon', ['name' => 'print']) Function sheet</a>
  <a class="btn btn-ghost" href="{{ $f->proposalUrl() }}" target="_blank">See the client’s proposal</a>
  <button type="button" class="btn btn-primary" onclick="document.getElementById('fn-send').showModal()">@include('partials.icon', ['name' => 'mail']) {{ $f->sent_at ? 'Send the proposal again' : 'Send the proposal' }}</button>
@endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<div class="fn-head">
  <div>
    <span class="fn-type t-{{ $f->type }}">{{ $f->typeLabel() }}</span>
    <b>{{ $fd($f->date, 'l j F Y') }}{{ $f->starts ? ', ' . $f->starts . ($f->ends ? '–' . $f->ends : '') : '' }}</b>
    <span>{{ $f->guests }} {{ $f->type === 'conference' ? 'delegates' : 'guests' }} · {{ $f->space?->name ?? 'No room yet' }}{{ $f->layout ? ', ' . strtolower(\App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '') : '' }} · Ref {{ $f->ref }}</span>
  </div>
  <div class="fn-head-r">
    <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="status">
      <select name="status" class="fn-st st-{{ $f->status }}" onchange="this.form.submit()">@foreach (\App\Models\FunctionBooking::STATUSES as $k => $l)<option value="{{ $k }}" @selected($f->status === $k)>{{ $l }}</option>@endforeach</select>
    </form>
    <small>{{ $f->accepted_at ? 'Accepted by ' . $f->accepted_name . ' on ' . $fd($f->accepted_at, 'j M Y') : ($f->sent_at ? 'Proposal sent ' . $fd($f->sent_at, 'j M Y') : 'Proposal not sent yet') }}</small>
  </div>
</div>
@foreach ($clashes as $c)<p class="notice notice-err">{{ $f->space?->name }} is also booked that day for <a href="{{ route('app.functions.show', [$r, $c]) }}">{{ $c->title }}</a>{{ $c->starts ? ' (' . $c->starts . '–' . $c->ends . ')' : '' }}.</p>@endforeach
@if ($warning)<p class="notice notice-err">{{ $warning }}</p>@endif

<div class="fn-grid">
  <div>
    <form class="card" id="items" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="items">
      <h2>What’s included</h2>
      @if ($f->items->isEmpty())<p class="muted">Nothing yet. Add room hire, a package, meals, breaks and equipment below.</p>@endif
      @foreach ($f->items->groupBy('kind')->sortBy(fn ($g, $k) => array_search($k, array_keys($kinds))) as $k => $rows)
        <h3 class="fn-kind">{{ $kinds[$k] ?? ucfirst($k) }}</h3>
        <table class="fn-items">
          @foreach ($rows as $i)
            <tr>
              <td class="fn-t"><input type="time" name="items[{{ $i->id }}][time]" value="{{ $i->time }}" title="Time"></td>
              <td><input name="items[{{ $i->id }}][name]" value="{{ $i->name }}" class="fn-name" maxlength="150"><input name="items[{{ $i->id }}][notes]" value="{{ $i->notes }}" class="fn-note" placeholder="Note for the client and team" maxlength="300"></td>
              <td class="fn-q"><input name="items[{{ $i->id }}][qty]" value="{{ rtrim(rtrim(number_format($i->qty, 2, '.', ''), '0'), '.') }}" inputmode="decimal"><small>× {{ $units[$i->unit] ?? $i->unit }}</small></td>
              <td class="fn-p"><input name="items[{{ $i->id }}][price]" value="{{ $num($i->unit_pence) }}" inputmode="decimal"></td>
              <td class="num"><b>{{ $mo($i->line()) }}</b></td>
              <td><button class="fn-x" form="rm-{{ $i->id }}" title="Remove">×</button></td>
            </tr>
          @endforeach
        </table>
      @endforeach
      @if ($f->items->count())
        <div class="fn-total"><span>Total, VAT included</span><b>{{ $mo($f->total()) }}</b></div>
        <div class="fn-sub"><span>Of which VAT</span><span>{{ $mo($f->vat()) }}</span></div>
        <div class="fn-sub"><span>Per {{ $f->type === 'conference' ? 'delegate' : 'guest' }}</span><span>{{ $mo(intdiv($f->total(), max(1, $f->guests))) }}</span></div>
        <div class="row" style="justify-content:space-between;margin-top:10px"><small class="muted">Change a number or price, or set a quantity to 0 to remove it.</small><button class="btn btn-primary btn-sm">Save changes</button></div>
      @endif
    </form>
    @foreach ($f->items as $i)<form id="rm-{{ $i->id }}" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="remove"><input type="hidden" name="item" value="{{ $i->id }}"></form>@endforeach

    <div class="card">
      <h2>Add to it</h2>
      <div class="fn-add">
        @if ($packages->count())
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="package">
          <label class="field"><span>A package</span><select name="package_id">@foreach ($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->per_person_pence ? ' · ' . $mo($p->per_person_pence) . ' a head' : '' }}</option>@endforeach</select></label><button class="btn btn-ghost btn-sm">Add</button>
        </form>
        @endif
        @if ($spaces->count())
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="room">
          <label class="field"><span>Room hire</span><select name="space_id">@foreach ($spaces as $s)<option value="{{ $s->id }}" @selected($s->id === $f->function_space_id)>{{ $s->name }}</option>@endforeach</select></label>
          <label class="field"><span>For</span><select name="hire"><option value="day">Full day</option><option value="half">Half day</option><option value="evening">Evening</option></select></label><button class="btn btn-ghost btn-sm">Add</button>
        </form>
        @endif
        @foreach (\App\Models\FunctionExtra::KINDS as $k => $l)
          @if (isset($extras[$k]))
          <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="extra">
            <label class="field"><span>{{ $l }}</span><select name="extra_id">@foreach ($extras[$k] as $x)<option value="{{ $x->id }}">{{ $x->name }} · {{ $mo($x->price_pence) }} {{ \App\Models\FunctionExtra::UNITS[$x->unit] }}{{ $x->time ? ' · ' . $x->time : '' }}</option>@endforeach</select></label>
            <label class="field fn-qty"><span>How many</span><input name="qty" inputmode="decimal" placeholder="{{ $f->guests }}"></label>
            <button class="btn btn-ghost btn-sm">Add</button>
          </form>
          @endif
        @endforeach
        <details class="fn-custom"><summary>Something else, not on the list</summary>
          <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="custom">
            <label class="field"><span>Kind</span><select name="kind"><option value="service">Service or extra</option><option value="equipment">Equipment</option><option value="meal">Meal</option><option value="refreshment">Refreshments</option><option value="drink">Drinks</option><option value="room">Room hire</option></select></label>
            <label class="field" style="flex:2"><span>What</span><input name="name" required maxlength="150" placeholder="e.g. Florist, string quartet, discount"></label>
            <label class="field fn-qty"><span>How many</span><input name="qty" value="1" inputmode="decimal"></label>
            <label class="field"><span>Charged</span><select name="unit">@foreach ($units as $k => $l)<option value="{{ $k }}" @selected($k === 'item')>{{ $l }}</option>@endforeach</select></label>
            <label class="field fn-qty"><span>Price</span><input name="price" inputmode="decimal" required placeholder="0.00"></label>
            <button class="btn btn-ghost btn-sm">Add</button>
          </form>
          <p class="muted" style="font-size:12.5px;margin:4px 0 0">Use a minus price for a discount.</p>
        </details>
      </div>
      @if ($extras->isEmpty() && $spaces->isEmpty())<p class="muted">Add your rooms, menus and equipment in <a href="{{ route('app.functions.setup', $r) }}">Rooms, menus &amp; equipment</a> to pick from them here.</p>@endif
    </div>

    <form class="card" id="timeline" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="timeline">
      <h2>Run of the day</h2>
      <p class="muted" style="font-size:13px;margin-top:-4px">Goes on the function sheet with the timed items above, e.g. “08:00 Set up room, theatre style” or “14:00 Ceremony”.</p>
      @php $tl = array_merge((array) $f->timeline, array_fill(0, 3, ['time' => '', 'text' => ''])); @endphp
      @foreach ($tl as $n => $row)
        <div class="fn-tl"><input type="time" name="timeline[{{ $n }}][time]" value="{{ $row['time'] ?? '' }}"><input name="timeline[{{ $n }}][text]" value="{{ $row['text'] ?? '' }}" maxlength="300" placeholder="What happens"></div>
      @endforeach
      <button class="btn btn-ghost btn-sm">Save</button>
    </form>
  </div>

  <div>
    <div class="card" id="pay">
      <h2>Payments</h2>
      <div class="kv"><span>Total</span><b>{{ $mo($f->total()) }}</b></div>
      <div class="kv"><span>Paid</span><b>{{ $mo($f->paid()) }}</b></div>
      <div class="kv"><span>Still to pay</span><b>{{ $mo($f->due()) }}</b></div>
      @if ($f->payments->count())
        <table class="fn-pay">
          @foreach ($f->payments as $p)
            <tr class="{{ ! $p->paid_at && $p->due_on && $p->due_on->lt($today) ? 'late' : '' }}">
              <td><b>{{ $p->label }}</b><small>{{ $p->paid_at ? 'Paid ' . $fd($p->paid_at, 'j M Y') . ($p->method ? ' · ' . ['stripe' => 'online', 'card' => 'card', 'cash' => 'cash', 'bank' => 'bank transfer', 'other' => 'other'][$p->method] : '') : 'Due ' . $fd($p->due_on, 'j M Y') }}</small></td>
              <td class="num">{{ $mo($p->amount_pence) }}</td>
              <td class="num">
                @if (! $p->paid_at)
                  <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:4px;justify-content:flex-end">@csrf<input type="hidden" name="do" value="paid"><input type="hidden" name="payment" value="{{ $p->id }}">
                    <select name="method" class="fn-mini"><option value="bank">Bank</option><option value="card">Card</option><option value="cash">Cash</option><option value="other">Other</option></select><button class="btn btn-ghost btn-sm">Paid</button></form>
                @elseif ($p->method !== 'stripe')
                  <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="unpay"><input type="hidden" name="payment" value="{{ $p->id }}"><button class="linkbtn">Undo</button></form>
                @endif
              </td>
            </tr>
          @endforeach
        </table>
      @else
        <p class="muted" style="font-size:13px">No schedule yet. One is made when you send the proposal, or set it here.</p>
      @endif
      <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;border-top:1px solid var(--line);padding-top:12px;margin-top:10px">@csrf<input type="hidden" name="do" value="schedule">
        <label class="field" style="margin:0"><span>Deposit %</span><input name="deposit" type="number" min="0" max="100" value="{{ $r->setting('functions_deposit') ?? 25 }}" style="width:80px"></label>
        <label class="field" style="margin:0"><span>Balance, days before</span><input name="balance_days" type="number" min="0" max="365" value="{{ $r->setting('functions_balance_days') ?? 28 }}" style="width:90px"></label>
        <button class="btn btn-ghost btn-sm">{{ $f->payments->count() ? 'Redo unpaid instalments' : 'Make a schedule' }}</button>
      </form>
      <details style="margin-top:10px"><summary class="muted" style="font-size:13px">Add an instalment by hand</summary>
        <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}" class="row" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin-top:8px">@csrf<input type="hidden" name="do" value="instalment">
          <input name="label" placeholder="e.g. Second instalment" required maxlength="60" style="flex:1;min-width:140px"><input type="date" name="due_on" required><input name="amount" inputmode="decimal" placeholder="Amount" required style="width:100px"><button class="btn btn-ghost btn-sm">Add</button>
        </form>
      </details>
      <p class="muted" style="font-size:12.5px;margin:10px 0 0">{{ $online ? 'The client can pay each instalment by card from their proposal.' : 'Connect Stripe in Payments to let clients pay online. Until then, mark payments as they come in.' }}</p>
    </div>

    <form class="card" method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="details">
      <h2>Details</h2>
      <div class="grid-2">
        <label class="field"><span>Kind</span><select name="type">@foreach (\App\Models\FunctionBooking::TYPES as $k => $l)<option value="{{ $k }}" @selected($f->type === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>Name</span><input name="title" value="{{ $f->title }}" required maxlength="150"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>Client</span><input name="client_name" value="{{ $f->client_name }}" required maxlength="120"></label>
        <label class="field"><span>Company</span><input name="company" value="{{ $f->company }}" maxlength="120"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>Email</span><input type="email" name="email" value="{{ $f->email }}" required></label>
        <label class="field"><span>Phone</span><input name="phone" value="{{ $f->phone }}"></label>
      </div>
      <div class="grid-3">
        <label class="field"><span>Date</span><input type="date" name="date" value="{{ $f->date->format('Y-m-d') }}" required></label>
        <label class="field"><span>From</span><input type="time" name="starts" value="{{ $f->starts }}"></label>
        <label class="field"><span>Until</span><input type="time" name="ends" value="{{ $f->ends }}"></label>
      </div>
      <div class="grid-3">
        <label class="field"><span>Guests</span><input type="number" name="guests" min="1" max="5000" value="{{ $f->guests }}" required></label>
        <label class="field"><span>Room</span><select name="function_space_id"><option value="">–</option>@foreach ($spaces as $s)<option value="{{ $s->id }}" @selected($s->id === $f->function_space_id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="field"><span>Layout</span><select name="layout"><option value="">–</option>@foreach (\App\Models\FunctionSpace::LAYOUTS as $k => $l)<option value="{{ $k }}" @selected($f->layout === $k)>{{ $l }}{{ $f->space && ($n = ($f->space->layouts[$k] ?? null)) ? ' (' . $n . ')' : '' }}</option>@endforeach</select></label>
      </div>
      <label class="field"><span>Hold provisionally until</span><input type="date" name="hold_until" value="{{ $f->hold_until?->format('Y-m-d') }}"></label>
      <label class="field"><span>What the client asked for <small>(dietary needs, access, timings)</small></span><textarea name="client_notes" rows="3">{{ $f->client_notes }}</textarea></label>
      <label class="field"><span>Notes <small>(staff only)</small></span><textarea name="notes" rows="2">{{ $f->notes }}</textarea></label>
      <button class="btn btn-primary">Save</button>
    </form>
    @if ($f->enquiry)<p class="muted" style="font-size:13px">From an <a href="{{ route('app.groups.show', [$r, $f->enquiry]) }}">enquiry sent {{ $fd($f->enquiry->created_at, 'j M') }}</a>.</p>@endif
    @if (auth()->user()->can_($r, 'manager') && ! $f->paid())
      <form method="post" action="{{ route('app.functions.destroy', [$r, $f]) }}" onsubmit="return confirm('Delete this function and everything on it?')">@csrf @method('DELETE')<button class="linkbtn danger">Delete this function</button></form>
    @endif
  </div>
</div>

<dialog class="spa-dlg" id="fn-send">
  <form method="post" action="{{ route('app.functions.update', [$r, $f]) }}">@csrf<input type="hidden" name="do" value="send">
    <h2>Email the proposal to {{ $f->client_name }}</h2>
    <p class="muted">{{ $f->email }} gets a link to their proposal: everything included, the price and the payment schedule. They can accept it online{{ $online ? ' and pay the deposit by card' : '' }}.</p>
    @if (! $f->payments->count())<p class="muted" style="font-size:13px">A payment schedule will be made first: {{ $r->setting('functions_deposit') ?? 25 }}% deposit, the balance {{ $r->setting('functions_balance_days') ?? 28 }} days before.</p>@endif
    <label class="field"><span>A note at the top <small>(optional)</small></span><textarea name="note" rows="4" maxlength="2000" placeholder="Thanks for thinking of us…"></textarea></label>
    <div class="row" style="gap:8px;justify-content:flex-end"><button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Cancel</button><button class="btn btn-primary">Send</button></div>
  </form>
</dialog>
@endsection
