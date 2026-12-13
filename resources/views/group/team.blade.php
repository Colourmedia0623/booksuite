@extends('group.layout')
@section('group')
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>Group team</h2>
    <p class="muted" style="margin-top:-4px;font-size:13.5px">People here can work in every site in the group, including new ones. Owners can add sites and people; managers can run every site. Each site’s own staff stay on that site’s Team page.</p>
    @foreach ($people as $p)
      <div class="row" style="justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--line);gap:10px">
        <span><b>{{ $p->name }}</b><br><small class="muted">{{ $p->email }}</small></span>
        @if ($role === 'owner')
          <form method="post" action="{{ route('group.team.role', [$group, $p]) }}" class="row" style="gap:6px">@csrf
            <select name="role" onchange="if (this.value !== 'remove' || confirm('Take {{ addslashes($p->name) }} off the group?')) { this.form.submit(); }">
              <option value="owner" @selected($p->pivot->role === 'owner')>Owner</option><option value="manager" @selected($p->pivot->role === 'manager')>Manager</option><option value="remove">Remove…</option>
            </select>
          </form>
        @else
          <span class="badge">{{ ucfirst($p->pivot->role) }}</span>
        @endif
      </div>
    @endforeach
  </div>
  @if ($role === 'owner')
    <form class="card" method="post" action="{{ route('group.team.invite', $group) }}">@csrf
      <h2>Add someone</h2>
      <label class="field"><span>Name</span><input name="name" maxlength="120" required></label>
      <label class="field"><span>Email</span><input name="email" type="email" maxlength="190" required></label>
      <label class="field"><span>Role</span><select name="role"><option value="manager">Manager: runs every site</option><option value="owner">Owner: also adds sites and people</option></select></label>
      <button class="btn btn-primary">Add</button>
    </form>
  @endif
</div>
@endsection
