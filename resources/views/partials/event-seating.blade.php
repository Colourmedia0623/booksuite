{{-- The seating planner: guests who are coming (all day), and the tables on the floor plan. Needs $f, $save (url), $locked. --}}
@php
  $tables = $f->tables();
  $day = $f->guestList->where('rsvp', 'yes')->where('invite', 'day');
  $byTable = $day->groupBy(fn ($g) => $g->table_key ?? '');
  $keys = array_column($tables, 'k');
  $loose = $day->filter(fn ($g) => ! $g->table_key || ! in_array($g->table_key, $keys, true));
  $chip = fn ($g) => '<span class="st-chip' . ($g->child ? ' kid' : '') . '" data-guest="' . $g->id . '" draggable="true" title="' . e(trim($g->party . ' ' . $g->dietary)) . '">' . e($g->name) . ($g->dietary ? ' <i>' . e(\Illuminate\Support\Str::limit($g->dietary, 18)) . '</i>' : '') . '</span>';
@endphp
@if (! $tables)
  <p class="notice">{{ $staff ?? false ? 'Add tables on the floor plan first, then seat people here.' : 'Your seating plan opens once ' . $f->restaurant->name . ' has set out the tables.' }}</p>
@else
<div class="st" data-seating data-save="{{ $save }}" @if ($locked) data-locked @endif>@csrf
  <div class="st-loose st-zone" data-seat-zone="">
    <div class="st-h"><b>Not seated yet</b><em data-seat-n></em></div>
    @unless ($locked)<input data-seat-filter placeholder="Find a guest" class="st-find">@endunless
    <div class="st-list" data-seat-list>@foreach ($loose as $g){!! $chip($g) !!}@endforeach</div>
    <p class="muted" style="font-size:12.5px;margin:8px 0 0">{{ $locked ? 'The seating plan is now with the venue.' : 'Drag a guest onto a table, or tap a guest and then a table.' }} Evening guests don’t need a seat.</p>
  </div>
  <div class="st-tables">
    @foreach ($tables as $t)
      <div class="st-zone st-table" data-seat-zone="{{ $t['k'] }}" data-cap="{{ $t['seats'] }}">
        <div class="st-h"><b>{{ $t['name'] }}</b><em data-seat-n></em></div>
        <div class="st-list" data-seat-list>@foreach ($byTable[$t['k']] ?? [] as $g){!! $chip($g) !!}@endforeach</div>
        @unless ($locked)<form method="post" action="{{ $save }}" class="st-quick">@csrf<input type="hidden" name="do" value="add"><input type="hidden" name="table" value="{{ $t['k'] }}"><input name="names" placeholder="Add a guest here" maxlength="120" required><button title="Add">+</button></form>@endunless
      </div>
    @endforeach
  </div>
  @unless ($locked)<div class="st-save"><button type="button" class="btn btn-primary rp-reserve" data-seat-save>Save the seating plan</button><span class="muted" data-seat-status></span></div>@endunless
</div>
@endif
