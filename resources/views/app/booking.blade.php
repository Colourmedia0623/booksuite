{{-- Booking details: loaded into the diary's side drawer. --}}
@php $r = $restaurant; $g = $b->guest; @endphp
<div class="row" style="margin-bottom:6px">
  <span class="avatar">{{ strtoupper(mb_substr($b->name, 0, 1)) }}</span>
  <div>
    <h2 style="margin:0">{{ $b->name }}</h2>
    <div class="muted">{{ $b->who() }} · {{ $b->starts_at->format('D j M, H:i') }}–{{ $b->ends_at->format('H:i') }} · {{ $b->table?->name ?? 'No table' }}</div>
  </div>
</div>
<p style="display:flex;gap:6px;flex-wrap:wrap;margin:10px 0 16px">
  <span class="badge badge-{{ $b->status }}">{{ $b->statusLabel() }}</span>
  <span class="badge">{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</span>
  @foreach ($g?->tags ?? [] as $tg)<span class="tag tag-{{ $tg }}">{{ $tg }}</span>@endforeach
  @if ($b->visitLabel())<span class="badge">{{ $b->visitLabel() }}</span>@endif
  @if ($b->guest_confirmed_at)<span class="badge badge-confirmed">Guest confirmed ✓</span>@endif
  @if ($b->status === 'seated')<span class="badge {{ $b->overMinutes($r->wallNow()) ? 'badge-cancelled' : 'badge-seated' }}">Seated {{ $b->seatedMinutes($r->wallNow()) }} min{{ $b->overMinutes($r->wallNow()) ? ', ' . $b->overMinutes($r->wallNow()) . ' over' : '' }}</span>@endif
  @if ($b->deposit_pence)<span class="badge">Deposit {{ \App\Models\Booking::money($b->deposit_pence) }}: {{ $b->paid ?: 'unpaid' }}</span>@endif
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
  @if ($g?->allergies)<div class="allergy-line" style="margin-bottom:6px">⚠ Allergies: {{ $g->allergies }}</div>@endif
  @if ($b->notes)<div class="note-line">✎ {{ $b->notes }}</div>@endif
  @if ($g)
    <div style="margin-top:10px;font-size:13px">
      <b>{{ $g->visits }}</b> visits · <b>{{ $g->no_shows }}</b> no-shows · <b>{{ $g->cancellations }}</b> cancellations
      · <a href="{{ route('app.guests.show', [$r, $g]) }}">Guest profile</a>
    </div>
    @if ($g->notes)<div style="margin-top:6px;font-size:13px" class="muted">Guest notes: {{ $g->notes }}</div>@endif
  @endif
</div>

<h3>Change booking</h3>
<form method="post" action="{{ route('app.bookings.update', [$r, $b]) }}">@csrf
  <div class="grid-2">
    <label class="field"><span>Date</span><input type="date" name="date" value="{{ $b->starts_at->format('Y-m-d') }}" required></label>
    <label class="field"><span>Time</span><input type="time" name="time" step="300" value="{{ $b->starts_at->format('H:i') }}" required></label>
    <label class="field"><span>People</span><input type="number" name="party" min="1" max="99" value="{{ $b->party }}" required></label>
    <label class="field"><span>Length (minutes)</span><input type="number" name="minutes" min="15" max="600" step="15" value="{{ $b->starts_at->diffInMinutes($b->ends_at) }}" required></label>
  </div>
  <label class="field"><span>Table</span>
    <select name="table_id"><option value="">No table</option>
      @php $joinedNow = count($b->tableIds()) > 1; $mine = $b->tableIds(); sort($mine); @endphp
      @foreach ($tables as $t)<option value="{{ $t->id }}" @selected(! $joinedNow && $t->id === $b->table_id)>{{ $t->label() }}</option>@endforeach
      @if ($combos->isNotEmpty())<optgroup label="Joined tables">@foreach ($combos as $c)@php $ci = $c->ids(); sort($ci); @endphp<option value="c{{ $c->id }}" @selected($joinedNow && $ci === $mine)>{{ $c->label($tables) }}</option>@endforeach</optgroup>@endif
    </select></label>
  <div class="grid-2">
    <label class="field"><span>Name</span><input name="name" value="{{ $b->name }}" required></label>
    <label class="field"><span>Phone</span><input name="phone" value="{{ $b->phone }}"></label>
  </div>
  <label class="field"><span>Email</span><input type="email" name="email" value="{{ $b->email }}"></label>
  <label class="field"><span>Guest’s notes</span><textarea name="notes" rows="2">{{ $b->notes }}</textarea></label>
  <label class="field"><span>Staff notes <small>(not shown to the guest)</small></span><textarea name="staff_notes" rows="2">{{ $b->staff_notes }}</textarea></label>
  <label class="field"><span>Allergies <small>(saved on the guest, so they show on every future booking)</small></span><input name="allergies" value="{{ $g?->allergies }}" maxlength="500"></label>
  <label class="check"><input type="checkbox" name="force" value="1"> Double-book the table if it’s taken</label>
  <button class="btn btn-primary btn-block">Save changes</button>
</form>

@if ($history->isNotEmpty())
  <h3 style="margin-top:22px">Previous bookings</h3>
  <table class="dtable">
    @foreach ($history as $h)
      <tr><td>{{ $h->starts_at->format('j M Y') }}</td><td>{{ $h->who() }}</td><td><span class="badge badge-{{ $h->status }}">{{ $h->statusLabel() }}</span></td></tr>
    @endforeach
  </table>
@endif
<p class="muted" style="margin-top:16px;font-size:12px">Booked {{ $b->created_at->format('j M Y, H:i') }}. Guest link: <a href="{{ $b->manageUrl() }}" target="_blank" rel="noopener">view as guest</a></p>
