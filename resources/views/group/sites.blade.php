@extends('group.layout')
@section('group')
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>Sites in {{ $group->name }}</h2>
    @foreach ($group->restaurants as $r)
      <div class="row" style="justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--line);gap:10px">
        <span><a href="{{ route('app.diary', $r) }}"><b>{{ $r->name }}</b></a> <small class="muted">{{ $r->town }} · {{ ucfirst($r->plan()) }}{{ $r->subscribed('default') ? '' : ($r->trial_ends_at && $r->trial_ends_at->isFuture() ? ' trial' : '') }}</small></span>
        <form method="post" action="{{ route('group.sites.remove', [$group, $r]) }}" onsubmit="return confirm('Take {{ addslashes($r->name) }} out of the group? Its own owners keep it; group managers lose access.')">@csrf<button class="btn btn-ghost btn-sm">Take out</button></form>
      </div>
    @endforeach
    @if ($mine->count())
      <form method="post" action="{{ route('group.sites.attach', $group) }}" class="row" style="gap:8px;margin-top:14px">@csrf
        <select name="restaurant">@foreach ($mine as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
        <button class="btn btn-ghost btn-sm">Add to the group</button>
      </form>
    @endif
    <form method="post" action="{{ route('group.rename', $group) }}" class="row" style="gap:8px;margin-top:18px">@csrf
      <input name="name" value="{{ $group->name }}" maxlength="120" required> <button class="btn btn-ghost btn-sm">Rename group</button>
    </form>
  </div>

  @if ($group->restaurants->contains(fn ($x) => $x->allows('stays')))
  @php $gslug = $group->publicSlug(); @endphp
  <div class="card">
    <h2>Book rooms across your properties</h2>
    <p>One page where guests search dates and see rooms free at every property in the group that takes room bookings online, cheapest first, with a filter by town.</p>
    <div class="row"><input class="input" readonly value="{{ route('public.group.stay', $gslug) }}" onclick="this.select()"><a class="btn btn-ghost" href="{{ route('public.group.stay', $gslug) }}" target="_blank" rel="noopener">Open</a></div>
    <p style="margin-top:12px">On your group website:</p>
    <div class="code">&lt;div data-booksuite-group="{{ $gslug }}"&gt;&lt;/div&gt;
&lt;script src="{{ route('widget.js') }}" async&gt;&lt;/script&gt;</div>
  </div>
  @endif
  <form class="card" method="post" action="{{ route('group.sites.add', $group) }}">@csrf
    <h2>Open a new site</h2>
    <p class="muted" style="margin-top:-4px;font-size:13.5px">Set it up in one go by copying from a site you already run. You can change anything afterwards. Each site has its own free trial, then its own plan.</p>
    <div class="grid-2">
      <label class="field"><span>Name</span><input name="name" maxlength="120" required placeholder="e.g. Larch & Lantern Ambleside"></label>
      <label class="field"><span>Town</span><input name="town" maxlength="80"></label>
    </div>
    <label class="field"><span>Copy from</span><select name="from"><option value="">Nothing: start fresh</option>@foreach ($group->restaurants as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></label>
    <fieldset class="copyparts">
      <legend class="muted" style="font-size:13px">What to copy</legend>
      @foreach ($parts as $k => $label)<label class="switch"><input type="checkbox" name="parts[]" value="{{ $k }}" checked> {{ $label }}</label>@endforeach
    </fieldset>
    <p class="muted" style="font-size:12.5px">Never copied: bookings, guests, payments, Stripe and text-message set-up, kiosk and screen links. Those belong to each site.</p>
    <button class="btn btn-primary">Add site</button>
  </form>
</div>
@endsection
