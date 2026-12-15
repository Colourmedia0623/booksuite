{{-- The guest list: add, edit, replies, menu choices and dietary needs. Needs $f, $post (url), $locked, $staff. --}}
@php
  $c = \App\Support\GuestList::counts($f);
  $meals = (array) (\App\Support\WeddingPlan::planner($f)['meals'] ?? []);
  $courses = \App\Support\WeddingPlan::courses($f);
  $tables = collect($f->tables())->keyBy('k');
  $groups = $f->guestList->pluck('party')->filter()->unique()->sort()->values();
@endphp
<div class="eg-stats">
  <div><b>{{ $c['coming'] }}</b><span>coming</span></div>
  <div><b>{{ $c['day'] }}</b><span>all day</span></div>
  <div><b>{{ $c['evening'] }}</b><span>evening only</span></div>
  <div><b>{{ $c['waiting'] }}</b><span>not replied</span></div>
  <div><b>{{ $c['children'] }}</b><span>children</span></div>
  <div><b>{{ $c['dietary']->count() }}</b><span>dietary needs</span></div>
</div>
@if ($courses && $c['courses'])
  <div class="eg-courses">@foreach ($c['courses'] as $cn => $cnt)<p class="eg-meals"><small>{{ $cn }}</small>@foreach ($cnt as $m => $n)<span>{{ $m }} <b>{{ $n }}</b></span>@endforeach</p>@endforeach
  @if ($c['unchosen'])<p class="muted" style="font-size:12.5px;margin:0">{{ $c['unchosen'] }} all-day {{ $c['unchosen'] === 1 ? 'guest hasn’t' : 'guests haven’t' }} chosen every course yet.</p>@endif</div>
@elseif ($c['meals'])<p class="eg-meals">@foreach ($c['meals'] as $m => $n)<span>{{ $m }} <b>{{ $n }}</b></span>@endforeach</p>@endif

<div class="eg-tools">
  @if (! $locked)
  <form method="post" action="{{ $post }}" enctype="multipart/form-data" class="eg-import">@csrf<input type="hidden" name="do" value="import">
    <div><b>Upload your guest list</b><small>A CSV file from Excel, Numbers or Google Sheets (File, then Save as or Download, CSV). Columns: Name, Group, Invited (all day or evening), Reply, Menu choice, Dietary needs, Email, Address. Only Name is needed. <a href="{{ asset('assets/wedding/guest-list-template.csv') }}" download>Download a template</a></small></div>
    <label class="eg-btn eg-file">Choose a CSV file<input type="file" name="file" accept=".csv,text/csv" onchange="this.form.submit()" hidden></label>
  </form>
  @endif
  <a class="btn btn-ghost btn-sm" href="{{ $download }}">Download the guest list</a>
</div>
@unless ($locked)
<form method="post" action="{{ $post }}" class="eg-add">@csrf<input type="hidden" name="do" value="add">
  <label class="field" style="flex:2"><span>Add guests <small>(one per line; add a comma and a group if you like, e.g. “Sam Lee, University friends”)</small></span><textarea name="names" rows="3" required maxlength="20000"></textarea></label>
  <div class="eg-add-r">
    <label class="field"><span>Group</span><input name="party" list="eg-groups" maxlength="60" placeholder="e.g. Family"></label>
    <label class="field"><span>Invited</span><select name="invite">@foreach (\App\Models\FunctionGuest::INVITE as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    <button class="eg-btn">Add</button>
  </div>
  <datalist id="eg-groups">@foreach ($groups as $g)<option value="{{ $g }}">@endforeach</datalist>
</form>
@endunless

@if ($f->guestList->isEmpty())
  <p class="muted">No guests yet.</p>
@else
<div class="eg-list">
  @foreach ($f->guestList->sortBy([['party', 'asc'], ['sort', 'asc']])->groupBy(fn ($g) => $g->party ?: 'No group') as $grp => $rows)
    <h3 class="eg-grp">{{ $grp }} <small>{{ $rows->count() }}</small></h3>
    @foreach ($rows as $g)
      <details class="eg-row r-{{ $g->rsvp }}">
        <summary>
          <b>{{ $g->name }}</b>@if ($g->child)<span class="eg-tag">Child</span>@endif
          <span class="eg-tag {{ $g->invite === 'evening' ? 'eve' : '' }}">{{ \App\Models\FunctionGuest::INVITE[$g->invite] ?? '' }}</span>
          <span class="eg-rsvp">{{ \App\Models\FunctionGuest::RSVP[$g->rsvp] ?? '' }}</span>
          <span class="eg-meal">{{ $g->meal }}</span>
          <span class="eg-diet">{{ $g->dietary }}</span>
          <span class="eg-table">{{ $g->table_key ? ($tables[$g->table_key]['name'] ?? '') : '' }}</span>
        </summary>
        @if ($locked)
          <p class="muted" style="margin:8px 0">{{ $g->email }} {{ $g->address }} {{ $g->notes }}</p>
        @else
        <form method="post" action="{{ $post }}" class="eg-edit">@csrf<input type="hidden" name="do" value="update"><input type="hidden" name="guest" value="{{ $g->id }}">
          <label class="field"><span>Name</span><input name="name" value="{{ $g->name }}" required maxlength="120"></label>
          <label class="field"><span>Group</span><input name="party" value="{{ $g->party }}" list="eg-groups" maxlength="60"></label>
          <label class="field"><span>Invited</span><select name="invite">@foreach (\App\Models\FunctionGuest::INVITE as $k => $l)<option value="{{ $k }}" @selected($g->invite === $k)>{{ $l }}</option>@endforeach</select></label>
          <label class="field"><span>Reply</span><select name="rsvp">@foreach (\App\Models\FunctionGuest::RSVP as $k => $l)<option value="{{ $k }}" @selected($g->rsvp === $k)>{{ $l }}</option>@endforeach</select></label>
          @if ($courses)
            @foreach ($courses as $co)<label class="field"><span>{{ $co['name'] }}</span><select name="choices[{{ $co['key'] }}]"><option value="">Not chosen</option>@foreach ($co['options'] as $o)<option @selected($g->choice($co['key']) === $o['name'])>{{ $o['name'] }}</option>@endforeach</select></label>@endforeach
          @else
            <label class="field"><span>Menu choice</span>@if ($meals)<select name="meal"><option value="">Not chosen</option>@foreach ($meals as $m)<option @selected($g->meal === $m)>{{ $m }}</option>@endforeach</select>@else<input name="meal" value="{{ $g->meal }}" maxlength="80">@endif</label>
          @endif
          <label class="field"><span>Dietary needs</span><input name="dietary" value="{{ $g->dietary }}" maxlength="200" placeholder="e.g. Vegan, nut allergy"></label>
          <label class="field"><span>Email</span><input type="email" name="email" value="{{ $g->email }}" maxlength="190"></label>
          <label class="field"><span>Address</span><input name="address" value="{{ $g->address }}" maxlength="300"></label>
          <label class="field"><span>Notes</span><input name="notes" value="{{ $g->notes }}" maxlength="200" placeholder="e.g. Wheelchair user"></label>
          <label class="check"><input type="checkbox" name="child" value="1" @checked($g->child)> Child</label>
          <div class="row" style="gap:6px"><button class="eg-btn">Save</button><button class="btn btn-ghost btn-sm danger" name="do" value="delete" formnovalidate onclick="return confirm('Remove {{ addslashes($g->name) }}?')">Remove</button></div>
        </form>
        @endif
      </details>
    @endforeach
  @endforeach
</div>
@endif
