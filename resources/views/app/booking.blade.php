{{-- Booking details: loaded into the diary's side drawer. --}}
@php $r = $restaurant; $g = $b->guest; @endphp
<div class="row" style="margin-bottom:6px">
  <span class="avatar">{{ strtoupper(mb_substr($b->name, 0, 1)) }}</span>
  <div>
    <h2 style="margin:0">{{ $b->name }}</h2>
    <div class="muted">{{ $b->who() }} · {{ $b->starts_at->format(\App\Support\Region::fmt('D j M, H:i')) }}–{{ $b->ends_at->format('H:i') }} · {{ $b->table?->name ?? __('No table') }}</div>
  </div>
</div>
<p style="display:flex;gap:6px;flex-wrap:wrap;margin:10px 0 16px">
  <span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span>
  <span class="badge">{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</span>
  @if ($b->stay_id && $b->stay && $r->allows('stays'))<a class="badge" href="{{ route('app.stays.show', [$r, $b->stay]) }}">{{ __('Staying in :v1 →', ['v1' => ($b->stay->unit?->name ?? 'a room')]) }}</a>@endif
  @foreach ($g?->tags ?? [] as $tg)<span class="tag tag-{{ $tg }}">{{ $tg }}</span>@endforeach
  @if ($b->visitLabel())<span class="badge">{{ $b->visitLabel() }}</span>@endif
  @if ($b->guest_confirmed_at)<span class="badge badge-confirmed">{{ __('Guest confirmed ✓') }}</span>@endif
  @if ($b->status === 'seated')<span class="badge {{ $b->overMinutes($r->wallNow()) ? 'badge-cancelled' : 'badge-seated' }}">{{ __('Seated :v1 min:v2', ['v1' => ($b->seatedMinutes($r->wallNow())), 'v2' => ($b->overMinutes($r->wallNow()) ? ', ' . $b->overMinutes($r->wallNow()) . ' over' : '')]) }}</span>@endif
  @if ($b->deposit_pence)<span class="badge">{{ __('Deposit :v1: :v2', ['v1' => (\App\Models\Booking::money($b->deposit_pence)), 'v2' => ($b->paid ?: 'unpaid')]) }}</span>@endif
</p>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px">
  @foreach ([
    'pending' => ['confirmed' => 'Confirm', 'cancelled' => 'Decline'],
    'awaiting_payment' => ['cancelled' => 'Cancel'],
    'confirmed' => ['arrived' => 'Arrived', 'seated' => 'Seat now', 'no_show' => 'No-show', 'cancelled' => 'Cancel'],
    'arrived' => ['seated' => 'Seat now', 'cancelled' => 'Cancel'],
    'seated' => ['completed' => 'Finished (free the table)'],
    'completed' => ['seated' => 'Back to seated'],
    'no_show' => ['confirmed' => 'Undo no-show'],
  ][$b->status] ?? [] as $to => $label)
    <form method="post" action="{{ route('app.bookings.status', [$r, $b]) }}" @if (in_array($to, ['cancelled', 'no_show'])) data-confirm="{{ $to === 'cancelled' ? 'Cancel this booking? We’ll email the guest' . ($b->paid === 'paid' ? ' and refund the deposit' : '') . '.' : 'Mark as a no-show?' }}" @endif>@csrf
      <input type="hidden" name="status" value="{{ $to }}">
      <button class="btn btn-sm {{ in_array($to, ['confirmed', 'seated']) ? 'btn-primary' : ($to === 'cancelled' ? 'btn-danger' : 'btn-ghost') }}">{{ $label }}</button>
    </form>
  @endforeach
</div>

<div class="card" style="padding:16px;margin-bottom:16px;background:var(--bg);box-shadow:none">
  @if ($b->phone)<div class="row" style="margin-bottom:6px">@include('partials.icon', ['name' => 'phone']) <a href="tel:{{ preg_replace('/[^\d+]/', '', $b->phone) }}">{{ $b->phone }}</a></div>@endif
  @if ($b->email)<div class="row" style="margin-bottom:6px">@include('partials.icon', ['name' => 'mail']) <a href="mailto:{{ $b->email }}">{{ $b->email }}</a></div>@endif
  @if ($g?->allergies)<div class="allergy-line" style="margin-bottom:6px">{{ __('⚠ Allergies: :v1', ['v1' => ($g->allergies)]) }}</div>@endif
  @if ($b->notes)<div class="note-line">✎ {{ $b->notes }}</div>@endif
  @if ($g)
    <div style="margin-top:10px;font-size:13px">
      <b>{{ $g->visits }}</b> {{ __('visits ·') }} <b>{{ $g->no_shows }}</b> {{ __('no-shows ·') }} <b>{{ $g->cancellations }}</b> {{ __('cancellations ·') }} <a href="{{ route('app.guests.show', [$r, $g]) }}">{{ __('Guest profile') }}</a>
    </div>
    @if ($g->notes)<div style="margin-top:6px;font-size:13px" class="muted">{{ __('Guest notes: :v1', ['v1' => ($g->notes)]) }}</div>@endif
  @endif
</div>

<h3>{{ __('Change booking') }}</h3>
<form method="post" action="{{ route('app.bookings.update', [$r, $b]) }}">@csrf
  <div class="grid-2">
    <label class="field"><span>{{ __('Date') }}</span><input type="date" name="date" value="{{ $b->starts_at->format('Y-m-d') }}" required></label>
    <label class="field"><span>{{ __('Time') }}</span><input type="time" name="time" step="300" value="{{ $b->starts_at->format('H:i') }}" required></label>
    <label class="field"><span>{{ __('People') }}</span><input type="number" name="party" min="1" max="99" value="{{ $b->party }}" required></label>
    <label class="field"><span>{{ __('Length (minutes)') }}</span><input type="number" name="minutes" min="15" max="600" step="15" value="{{ $b->starts_at->diffInMinutes($b->ends_at) }}" required></label>
  </div>
  <label class="field"><span>{{ __('Table') }}</span>
    <select name="table_id"><option value="">{{ __('No table') }}</option>
      @php $joinedNow = count($b->tableIds()) > 1; $mine = $b->tableIds(); sort($mine); @endphp
      @foreach ($tables as $t)<option value="{{ $t->id }}" @selected(! $joinedNow && $t->id === $b->table_id)>{{ $t->label() }}</option>@endforeach
      @if ($combos->isNotEmpty())<optgroup label="Joined tables">@foreach ($combos as $c)@php $ci = $c->ids(); sort($ci); @endphp<option value="c{{ $c->id }}" @selected($joinedNow && $ci === $mine)>{{ $c->label($tables) }}</option>@endforeach</optgroup>@endif
    </select></label>
  <div class="grid-2">
    <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ $b->name }}" required></label>
    <label class="field"><span>{{ __('Phone') }}</span><input name="phone" value="{{ $b->phone }}"></label>
  </div>
  <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ $b->email }}"></label>
  <label class="field"><span>{{ __('Guest’s notes') }}</span><textarea name="notes" rows="2">{{ $b->notes }}</textarea></label>
  <label class="field"><span>{{ __('Staff notes') }} <small>{{ __('(not shown to the guest)') }}</small></span><textarea name="staff_notes" rows="2">{{ $b->staff_notes }}</textarea></label>
  <label class="field"><span>{{ __('Allergies') }} <small>{{ __('(saved on the guest, so they show on every future booking)') }}</small></span><input name="allergies" value="{{ $g?->allergies }}" maxlength="500"></label>
  <label class="check"><input type="checkbox" name="force" value="1"> {{ __('Double-book the table if it’s taken') }}</label>
  <button class="btn btn-primary btn-block">{{ __('Save changes') }}</button>
</form>

@php $setMenus = $r->setMenus()->get(); @endphp
@if ($setMenus->isNotEmpty() || $b->menu_id)
  <h3 style="margin-top:22px">{{ __('Food pre-order') }}</h3>
  <form method="post" action="{{ route('app.bookings.menu', [$r, $b]) }}" class="card" style="padding:12px">@csrf
    <label class="field"><span>{{ __('Set menu') }}</span><select name="menu_id"><option value="">{{ __('No pre-order') }}</option>@foreach ($setMenus as $m)<option value="{{ $m->id }}" @selected($b->menu_id === $m->id)>{{ $m->label() }}</option>@endforeach</select></label>
    @if ($b->email)<label class="check"><input type="checkbox" name="send" value="1" @checked(! $b->menu_id)> {{ __('Email :v1 a link to choose everyone’s food', ['v1' => ($b->name)]) }}</label>@endif
    <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
  </form>
  @if ($b->menu)
    @php $counts = $b->preorderCounts(); @endphp
    <p style="margin:8px 0"><b>{{ __(':v1 of :v2', ['v1' => ($b->preorders->count()), 'v2' => ($b->party)]) }}</b> {{ __('chosen ·') }} <a href="{{ $b->preorderUrl() }}" target="_blank" rel="noopener">{{ __('View or fill in') }}</a> · <a href="{{ route('app.kitchen', [$r, 'day' => $b->starts_at->format('Y-m-d')]) }}" target="_blank" rel="noopener">{{ __('Kitchen sheet') }}</a></p>
    @foreach ($counts as $sec => $dishes)<p style="margin:0 0 4px;font-size:14px"><b>{{ $sec }}:</b> @foreach ($dishes as $dish => $n){{ $n }} × {{ $dish }}@if (! $loop->last), @endif @endforeach</p>@endforeach
  @endif
@endif

@if ($history->isNotEmpty())
  <h3 style="margin-top:22px">{{ __('Previous bookings') }}</h3>
  <table class="dtable">
    @foreach ($history as $h)
      <tr><td>{{ $h->starts_at->format(\App\Support\Region::fmt('j M Y')) }}</td><td>{{ $h->who() }}</td><td><span class="badge badge-{{ $h->status }}">{{ $h->statusLabel() }}</span></td></tr>
    @endforeach
  </table>
@endif
<p class="muted" style="margin-top:16px;font-size:12px"><a href="{{ route('app.bookings.email', [$restaurant, $b]) }}" target="_blank">{{ __('See the guest’s email') }}</a> {{ __('· Booked :v1. Guest link:', ['v1' => ($b->created_at->format(\App\Support\Region::fmt('j M Y, H:i')))]) }} <a href="{{ $b->manageUrl() }}" target="_blank" rel="noopener">{{ __('view as guest') }}</a></p>
