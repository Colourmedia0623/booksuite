@extends('layouts.app')
@section('title', 'Rooms, menus & equipment')
@section('heading', 'Rooms, menus & equipment')
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $num = fn ($p) => $p ? number_format($p / 100, 2, '.', '') : ''; $byKind = $extras->groupBy('kind'); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.functions', $r) }}">← Functions</a>@endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<nav class="tabs desk-tabs" style="margin:0 0 14px"><a href="#rooms">Function rooms</a><a href="#extras">Meals, breaks &amp; equipment</a><a href="#packages">Packages</a><a href="#terms">Deposits &amp; terms</a></nav>

<section id="rooms">
  <h2 class="fn-h">Function rooms</h2>
  <p class="muted" style="margin-top:-6px">How many each room holds in each layout, and the hire price. Leave a layout blank if the room can’t be set that way.</p>
  @foreach ($spaces->push(null) as $s)
    <details class="card fn-set" @if (! $s && $spaces->count() === 1) open @endif>
      <summary>@if ($s)<b>{{ $s->name }}</b> <span class="muted">{{ $s->layoutsText() ?: 'No layouts yet' }} · day {{ $mo($s->day_pence) }}</span>@if (! $s->active) <span class="badge">Hidden</span>@endif @else<b>+ Add a room</b>@endif</summary>
      <form method="post" action="{{ route('app.functions.space', [$r, $s]) }}">@csrf
        <div class="grid-2">
          <label class="field"><span>Name</span><input name="name" value="{{ $s?->name }}" required maxlength="100" placeholder="e.g. Skiddaw Suite"></label>
          <label class="field"><span>Order</span><input type="number" name="sort" value="{{ $s?->sort ?? 0 }}" min="0" max="999"></label>
        </div>
        <label class="field"><span>Description <small>(shown on proposals)</small></span><textarea name="description" rows="2" maxlength="2000">{{ $s?->description }}</textarea></label>
        <div class="fn-layouts">@foreach (\App\Models\FunctionSpace::LAYOUTS as $k => $l)<label class="field"><span>{{ $l }}</span><input type="number" name="layouts[{{ $k }}]" min="0" max="10000" value="{{ $s?->layouts[$k] ?? '' }}"></label>@endforeach</div>
        <div class="grid-3">
          <label class="field"><span>Full day hire</span><input name="day" inputmode="decimal" value="{{ $num($s?->day_pence) }}"></label>
          <label class="field"><span>Half day hire</span><input name="half" inputmode="decimal" value="{{ $num($s?->half_day_pence) }}"></label>
          <label class="field"><span>Evening hire</span><input name="evening" inputmode="decimal" value="{{ $num($s?->evening_pence) }}"></label>
        </div>
        <label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($s?->active ?? true)> In use</label>
        <div class="row" style="gap:8px;margin-top:10px"><button class="btn btn-primary btn-sm">Save</button>
          @if ($s)<button class="btn btn-ghost btn-sm danger" name="do" value="delete" formnovalidate onclick="return confirm('Remove {{ $s->name }}?')">Remove</button>@endif</div>
      </form>
    </details>
  @endforeach
</section>

<section id="extras">
  <h2 class="fn-h">Meals, breaks, drinks &amp; equipment</h2>
  <p class="muted" style="margin-top:-6px">Everything you can add to a function. Per-person items are counted for every guest; equipment is usually each, or by the day.</p>
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>What</th><th>Usual time</th><th class="num">Price</th><th>Charged</th><th>VAT</th><th></th></tr></thead>
      @foreach (\App\Models\FunctionExtra::KINDS as $k => $l)
        <tr class="fn-kindrow"><td colspan="6">{{ $l }}</td></tr>
        @foreach ($byKind[$k] ?? [] as $x)
          <tr>
            <td colspan="6" style="padding:0">
              <form method="post" action="{{ route('app.functions.extra', [$r, $x]) }}" class="fn-xrow">@csrf<input type="hidden" name="kind" value="{{ $k }}">
                <span class="fn-xn"><input name="name" value="{{ $x->name }}" required maxlength="120"><input name="description" value="{{ $x->description }}" maxlength="500" placeholder="What’s included"></span>
                <input type="time" name="time" value="{{ $x->time }}">
                <input name="price" inputmode="decimal" value="{{ number_format($x->price_pence / 100, 2, '.', '') }}" class="fn-pr">
                <select name="unit">@foreach (\App\Models\FunctionExtra::UNITS as $u => $ul)<option value="{{ $u }}" @selected($x->unit === $u)>{{ $ul }}</option>@endforeach</select>
                <select name="vat_rate">@foreach (\App\Support\Region::of($r)['rates'] as $v => $vl)<option value="{{ $v }}" @selected((float) $x->vat_rate == (float) $v)>{{ $v }}%</option>@endforeach</select>
                <span class="row" style="gap:4px"><input type="hidden" name="active" value="{{ $x->active ? 1 : 0 }}"><button class="btn btn-ghost btn-sm">Save</button><button class="fn-x" name="do" value="delete" formnovalidate title="Remove">×</button></span>
              </form>
            </td>
          </tr>
        @endforeach
      @endforeach
    </table>
  </div>
  <form class="card fn-xrow fn-xnew" method="post" action="{{ route('app.functions.extra', $r) }}">@csrf
    <select name="kind">@foreach (\App\Models\FunctionExtra::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    <span class="fn-xn"><input name="name" required maxlength="120" placeholder="e.g. Morning coffee and pastries, Projector and screen"><input name="description" maxlength="500" placeholder="What’s included (optional)"></span>
    <input type="time" name="time" title="Usual time">
    <input name="price" inputmode="decimal" required placeholder="Price" class="fn-pr">
    <select name="unit">@foreach (\App\Models\FunctionExtra::UNITS as $u => $ul)<option value="{{ $u }}">{{ $ul }}</option>@endforeach</select>
    <select name="vat_rate">@foreach (\App\Support\Region::of($r)['rates'] as $v => $vl)<option value="{{ $v }}" @selected((string) $v === (string) \App\Support\Region::of($r)['rate'] || (float) $v === 20.0)>{{ $v }}%</option>@endforeach</select>
    <button class="btn btn-primary btn-sm">Add</button>
  </form>
</section>

<section id="packages">
  <h2 class="fn-h">Packages</h2>
  <p class="muted" style="margin-top:-6px">Ready-made sets, such as a day delegate rate or a wedding package. Give it one price a head, or leave that blank to charge each item at its own price.</p>
  @foreach ($packages->push(null) as $p)
    <details class="card fn-set">
      <summary>@if ($p)<b>{{ $p->name }}</b> <span class="muted">{{ \App\Models\FunctionBooking::TYPES[$p->type] ?? '' }} · {{ $p->per_person_pence ? $mo($p->per_person_pence) . ' a head' : 'items at their own prices' }} · {{ count((array) $p->items) }} items</span>@else<b>+ Add a package</b>@endif</summary>
      <form method="post" action="{{ route('app.functions.package', [$r, $p]) }}">@csrf
        <div class="grid-3">
          <label class="field"><span>Name</span><input name="name" value="{{ $p?->name }}" required maxlength="120" placeholder="e.g. Day delegate rate"></label>
          <label class="field"><span>For</span><select name="type">@foreach (\App\Models\FunctionBooking::TYPES as $k => $l)<option value="{{ $k }}" @selected(($p?->type ?? 'conference') === $k)>{{ $l }}</option>@endforeach</select></label>
          <label class="field"><span>Price a head <small>(optional)</small></span><input name="per_person" inputmode="decimal" value="{{ $num($p?->per_person_pence) }}"></label>
        </div>
        <label class="field"><span>Description</span><textarea name="description" rows="2" maxlength="2000">{{ $p?->description }}</textarea></label>
        @php $in = collect((array) $p?->items)->pluck('extra_id')->all(); @endphp
        <div class="fn-pick">@foreach ($extras->where('active', true) as $x)<label class="check"><input type="checkbox" name="extras[]" value="{{ $x->id }}" @checked(in_array($x->id, $in))> {{ $x->name }} <small class="muted">{{ $mo($x->price_pence) }}</small></label>@endforeach</div>
        <label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($p?->active ?? true)> Offer it</label>
        <div class="row" style="gap:8px;margin-top:10px"><button class="btn btn-primary btn-sm">Save</button>
          @if ($p)<button class="btn btn-ghost btn-sm danger" name="do" value="delete" formnovalidate onclick="return confirm('Remove {{ $p->name }}?')">Remove</button>@endif</div>
      </form>
    </details>
  @endforeach
</section>

<section id="terms">
  <h2 class="fn-h">Deposits &amp; terms</h2>
  <form class="card" method="post" action="{{ route('app.functions.settings', $r) }}">@csrf
    <div class="grid-2">
      <label class="field"><span>Deposit to confirm, % of the total</span><input type="number" name="deposit" min="0" max="100" value="{{ $r->setting('functions_deposit') ?? 25 }}"></label>
      <label class="field"><span>Balance due, days before the event</span><input type="number" name="balance_days" min="0" max="365" value="{{ $r->setting('functions_balance_days') ?? 28 }}"></label>
    </div>
    <label class="field"><span>Terms the client agrees to <small>(shown on every proposal)</small></span><textarea name="terms" rows="6" maxlength="5000" placeholder="Cancellation charges, final numbers deadline, what the deposit covers…">{{ $r->setting('functions_terms') }}</textarea></label>
    <button class="btn btn-primary">Save</button>
  </form>
</section>

<section id="photos">
  <h2 class="fn-h">Enquiry form photos</h2>
  <form class="card" method="post" action="{{ route('app.functions.photos', $r) }}" enctype="multipart/form-data">@csrf
    <p class="muted" style="margin-top:0">On your enquiry page the photo changes with what the guest is planning. Without one here, your main photo shows. Add a short video instead if you like: it plays silently on a loop in place of the photo.</p>
    @php $gp = (array) ($r->setting('groups_photos') ?: []); $gv = (array) ($r->setting('groups_videos') ?: []); @endphp
    <div class="grid-3">
      @foreach (['dining' => 'A meal or party', 'conference' => 'Conference or meeting', 'wedding' => 'Wedding'] as $k => $l)
        <div class="field">
          <span>{{ $l }}</span>
          @if (! empty($gp[$k]))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($gp[$k]) }}" alt="" style="width:100%;max-width:280px;aspect-ratio:4/3;object-fit:cover;border-radius:10px;display:block;margin:6px 0">
            <label class="check"><input type="checkbox" name="remove_{{ $k }}" value="1"> Remove</label>@endif
          <input type="file" name="{{ $k }}" accept="image/jpeg,image/png,image/webp">
          <span style="margin-top:12px">Video <small class="muted">(optional; MP4, WebM or MOV, under 40MB)</small></span>
          @if (! empty($gv[$k]))<video src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($gv[$k]) }}" muted loop playsinline autoplay style="width:100%;max-width:280px;aspect-ratio:4/3;object-fit:cover;border-radius:10px;display:block;margin:6px 0"></video>
            <label class="check"><input type="checkbox" name="remove_video_{{ $k }}" value="1"> Remove video</label>@endif
          <input type="file" name="video_{{ $k }}" accept="video/mp4,video/webm,video/quicktime">
        </div>
      @endforeach
    </div>
    <button class="btn btn-primary">Save photos and videos</button>
  </form>
</section>
@endsection
