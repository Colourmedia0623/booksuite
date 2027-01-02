@extends('layouts.app')
@section('title', $A['name'] . ' set-up')
@section('heading', $A['name'] . ' set-up')
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
@include('partials.leisure-tabs', ['route' => 'app.spa.setup'])
<details class="card" @if (count($areas) === 1 && $A['key'] === 'spa') @endif>
  <summary><b>{{ __('Your areas') }}</b> <span class="muted">{{ __(':v1. Each area has its own calendar. Your modules decide which you can switch on.', ['v1' => (collect($areas)->map(fn ($k) => \App\Support\Leisure::AREAS[$k][0])->implode(', '))]) }}</span></summary>
  <form method="post" action="{{ route('app.spa.areas', $r) }}" style="margin-top:10px">@csrf
    <div class="list-cards" style="margin-top:0">
      @foreach (array_intersect_key(\App\Support\Leisure::AREAS, array_flip(\App\Support\Modules::areas($r))) as $k => $def)
        <label class="card switch" style="flex-direction:row;align-items:flex-start;gap:10px"><input type="checkbox" name="areas[]" value="{{ $k }}" @checked(in_array($k, $areas, true))><span><b>{{ $def[0] }}</b><br><small class="muted">{{ $def[8] }}</small></span></label>
      @endforeach
    </div>
    <p class="muted" style="font-size:12.5px">{{ __('A new area starts with an example set-up (tees, courts, ranges and prices) for you to change. Its staff come from your staff list.') }}</p>
    <button class="btn btn-primary btn-sm">{{ __('Save areas') }}</button>
  </form>
</details>
<form method="post" action="{{ route('app.spa.hours', $r) }}" enctype="multipart/form-data" class="card row" style="gap:12px;align-items:flex-end;flex-wrap:wrap">@csrf<input type="hidden" name="area" value="{{ $A['key'] }}">
  <h2 style="margin:0 12px 8px 0">{{ __(':v1 opening hours', ['v1' => ($A['name'])]) }} <small style="font-weight:400;font-size:13px"><a href="{{ route('public.leisure', [$r, $A['key']]) }}" target="_blank">{{ __('Online booking page ↗') }}</a></small></h2>
  <label class="field" style="margin:0"><span>{{ __('Opens') }}</span><input type="time" name="spa_open" value="{{ $hours[0] }}" required></label>
  <label class="field" style="margin:0"><span>{{ __('Closes') }}</span><input type="time" name="spa_close" value="{{ $hours[1] }}" required></label>
  @php $lzPhoto = ((array) ($r->setting('leisure_photos') ?: []))[$A['key']] ?? null; $lzOn = ! in_array($A['key'], (array) ($r->setting('leisure_offline') ?: []), true); @endphp
  <label class="switch" style="margin:0 0 10px"><input type="checkbox" name="online" value="1" @checked($lzOn)> {{ __('Guests can book online') }}</label>
  @php $lzArrival = in_array($A['key'], (array) ($r->setting('leisure_arrival') ?: []), true); @endphp
  <label class="field" style="margin:0"><span>{{ __('Payment') }}</span><select name="pay"><option value="online" @selected(! $lzArrival)>{{ __('Guests pay online when they book') }}</option><option value="arrival" @selected($lzArrival)>{{ __('Guests pay when they arrive') }}</option></select>@unless ($r->takesOrderPayments())<small class="muted">{{ __('Connect Stripe to take payment online.') }}</small>@endunless</label>
  <label class="field" style="margin:0"><span>{{ __('Photo for the booking page') }} @if ($lzPhoto)<small>(<img src="{{ asset('storage/' . $lzPhoto) }}" alt="" style="height:22px;vertical-align:middle;border-radius:3px"> <label style="display:inline"><input type="checkbox" name="remove_photo" value="1"> {{ __('remove') }}</label>)</small>@endif</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></label>
    <button class="btn btn-primary">{{ __('Save') }}</button>
</form>

<div class="card">
  <h2>{{ __(':v1, :v2 and :v3', ['v1' => ($A['staff']), 'v2' => (strtolower($A['rooms'])), 'v3' => (strtolower($A['facilities']))]) }}</h2>
  <datalist id="sites-{{ $A['key'] }}">@foreach ($resources->pluck('site')->filter()->unique() as $sx)<option value="{{ $sx }}">@endforeach</datalist>
  <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('More than one :v1? Give each :v2 its :v3 (:v4) and the calendar groups them, with a filter for each.', ['v1' => (strtolower($A['site'])), 'v2' => (strtolower($A['facilities'] === 'Tees & courses' ? 'tee' : 'one')), 'v3' => (strtolower($A['site'])), 'v4' => ($A['siteEg'])]) }}</p>
  @foreach ($A['kinds'] as $kind => $label)
    <h3 style="margin:14px 0 6px">{{ $label }}</h3>
    @if ($kind === 'staff')
      <p class="muted" style="font-size:13px;margin:0 0 8px">{{ __(':v1 are part of your staff list. To add one, or change their name, role or contact details, go to', ['v1' => ($A['staff'])]) }} <a href="{{ route('app.staff', [$r, 'area' => $A['key']]) }}">{{ __('Staff') }}</a>{{ __(', put them in :v1 and tick “Takes bookings in the calendar”. Here you only set the order of their columns in the calendar.', ['v1' => ($A['name'])]) }}</p>
      @foreach ($resources->where('kind', 'staff')->where('active', true) as $x)
        <form method="post" action="{{ route('app.spa.resource.save', [$r, $x]) }}" class="spa-resrow" enctype="multipart/form-data">@csrf<input type="hidden" name="kind" value="staff"><input type="hidden" name="name" value="{{ $x->name }}">
          @if ($x->photo)<img src="{{ asset('storage/' . $x->photo) }}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:50%">@endif
          <span style="flex:1;min-width:180px"><b>{{ $x->name }}</b> <small class="muted">{{ $x->subtitle }}</small></span>
          <label class="muted" style="font-size:13px" title="{{ __('Photo for the team page on your website') }}">{{ __('Photo') }} <input type="file" name="photo" accept="image/*" style="max-width:190px"></label>
          @if ($x->photo)<label class="muted" style="font-size:13px"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove') }}</label>@endif
          <input name="sort" type="number" min="0" max="999" value="{{ $x->sort }}" title="{{ __('Order in the calendar') }}" aria-label="{{ __('Order') }}" style="width:70px">
          <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
          @if ($x->pos_staff_id)<a class="btn btn-ghost btn-sm" href="{{ route('app.staff.show', [$r, $x->pos_staff_id]) }}">{{ __('Staff details') }}</a>@endif
        </form>
      @endforeach
      <a class="btn btn-primary btn-sm" href="{{ route('app.staff', [$r, 'area' => $A['key']]) }}">{{ __('Add :v1 :v2 in Staff', ['v1' => (in_array($A['staff1'][0], ['a','e','i','o','u'], true) ? 'an' : 'a'), 'v2' => ($A['staff1'])]) }}</a>
      @continue
    @endif
    @foreach ($resources->where('kind', $kind) as $x)
      <form method="post" action="{{ route('app.spa.resource.save', [$r, $x]) }}" class="spa-resrow">@csrf<input type="hidden" name="kind" value="{{ $kind }}">
        <input name="site" value="{{ $x->site }}" maxlength="60" placeholder="{{ $A['site'] }} ({{ $A['siteEg'] }})" aria-label="{{ $A['site'] }}" list="sites-{{ $A['key'] }}" style="max-width:190px">
        <input name="name" value="{{ $x->name }}" maxlength="80" required aria-label="{{ __('Name') }}">
        <input name="subtitle" value="{{ $x->subtitle }}" maxlength="80" placeholder="{{ $kind === 'staff' ? 'Role, e.g. Senior therapist' : 'Note' }}" aria-label="{{ __('Note') }}">
        @if ($kind === 'facility')<input name="capacity" type="number" min="1" max="50" value="{{ $x->capacity }}" title="{{ __('People at once') }}" aria-label="{{ __('People at once') }}">@endif
        <input name="sort" type="number" min="0" max="999" value="{{ $x->sort }}" title="{{ __('Order') }}" aria-label="{{ __('Order') }}" style="width:70px">
        <label class="switch"><input type="checkbox" name="active" value="1" @checked($x->active)> {{ __('In use') }}</label>
        <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
      </form>
    @endforeach
    <form method="post" action="{{ route('app.spa.resource.save', $r) }}" class="spa-resrow add">@csrf<input type="hidden" name="kind" value="{{ $kind }}">
      <input name="name" maxlength="80" required placeholder="Add to {{ strtolower($label) }}{{ $kind === 'facility' ? ' (people at once →)' : '' }}" aria-label="New {{ $kind }}">
      <input name="site" maxlength="60" placeholder="{{ $A['site'] }} ({{ $A['siteEg'] }})" aria-label="{{ $A['site'] }}" list="sites-{{ $A['key'] }}" style="max-width:190px">
      <input name="subtitle" maxlength="80" placeholder="{{ $kind === 'staff' ? 'Role' : 'Note' }}" aria-label="{{ __('Note') }}">
      @if ($kind === 'facility')<input name="capacity" type="number" min="1" max="50" value="6" title="{{ __('People at once') }}" aria-label="{{ __('People at once') }}">@endif
      <button class="btn btn-primary btn-sm">{{ __('Add') }}</button>
    </form>
  @endforeach
</div>

<div class="card">
  <h2>{{ $A['Many'] }}</h2>
  <p class="muted">{{ __('Tick who and where for each. Clean-down is the time after before the place and staff are free again. A facility that takes more than one person (a tee, a pool, a range) is shared up to its capacity; one that takes one (a court, a simulator) is one group at a time.') }}</p>
  @foreach ($services->concat([new \App\Models\SpaService(['duration_min' => 60, 'needs' => 'staff_room', 'active' => true])]) as $s)
    <details class="spa-svc" @if (! $s->exists && $services->isEmpty()) open @endif>
      <summary>@if ($s->exists)<span class="spa-dot" style="background: {{ $s->colourOrDefault() }}"></span><b>{{ $s->name }}</b> <span class="muted">{{ $s->category }} · {{ $s->length() }} · {{ $m($s->price_pence) }}{{ $s->active ? '' : __(' · not in use') }}</span>@else<b>{{ __('+ Add :v1 :v2', ['v1' => (in_array($A['one'][0], ['a','e','i','o','u'], true) ? 'an' : 'a'), 'v2' => ($A['one'])]) }}</b>@endif</summary>
      <form method="post" action="{{ $s->exists ? route('app.spa.service.save', [$r, $s]) : route('app.spa.service.save', $r) }}" enctype="multipart/form-data">@csrf
        <div class="grid-2">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="100" value="{{ $s->name }}" placeholder="{{ __('e.g. Express massage') }}"></label>
          <label class="field"><span>{{ __('Type') }} <small>{{ __('(for the filter)') }}</small></span><input name="category" maxlength="60" value="{{ $s->category }}" placeholder="{{ __('e.g. Massage, Facials, Thermal') }}" list="spa-cats"></label>
        </div>
        <div class="row" style="gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px">
          @if ($s->photo)<img src="{{ asset('storage/' . $s->photo) }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:8px">@endif
          <label class="field" style="margin:0"><span>{{ __('Photo for your website') }} <small>{{ __('(optional)') }}</small></span><input type="file" name="photo" accept="image/*"></label>
          @if ($s->photo)<label class="row" style="gap:6px;margin:0 0 10px"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove photo') }}</label>@endif
        </div>
        <div class="grid-2">
          <label class="field"><span>{{ __('Length (minutes)') }}</span><input type="number" name="duration_min" min="5" max="600" step="5" value="{{ $s->duration_min }}" required></label>
          <label class="field"><span>{{ __('Clean-down after (minutes)') }}</span><input type="number" name="buffer_min" min="0" max="120" step="5" value="{{ $s->buffer_min ?? 0 }}"></label>
        </div>
        <div class="grid-2">
          <label class="field"><span>{{ __('Start times every (minutes)') }} <small>{{ __('e.g. 10 for tee times') }}</small></span><input type="number" name="interval_min" min="5" max="240" step="5" value="{{ $s->interval_min ?? 15 }}"></label>
          <label class="field"><span>{{ __('Up to how many people a booking') }}</span><input type="number" name="max_people" min="1" max="50" value="{{ $s->max_people ?? 1 }}"></label>
        </div>
        <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="per_person" value="1" @checked($s->per_person)> {{ __('Price is per person') }}</label>
        <div class="grid-2">
          <label class="field"><span>{{ __('Price') }}</span><input name="price" inputmode="decimal" required value="{{ $s->exists ? number_format($s->price_pence / 100, 2, '.', '') : '' }}"></label>
          <label class="field"><span>{{ __('Needs') }}</span><select name="needs">@foreach (\App\Models\SpaService::NEEDS as $k => $l)<option value="{{ $k }}" @selected($s->needs === $k)>{{ $l }}</option>@endforeach</select></label>
        </div>
        <label class="field"><span>{{ __('Description') }} <small>{{ __('(optional)') }}</small></span><textarea name="description" rows="2" maxlength="2000">{{ $s->description }}</textarea></label>
        <p style="margin:6px 0;font-weight:700;font-size:13.5px">{{ __('Who and where') }}</p>
        <div class="spa-picks">@foreach ($resources->where('active', true) as $x)<label class="switch"><input type="checkbox" name="resources[]" value="{{ $x->id }}" @checked($s->exists ? $s->resources->contains('id', $x->id) : $x->kind !== 'facility')> {{ $x->name }} <small class="muted">{{ $x->kind === 'staff' ? $A['staff1'] : ($x->kind === 'facility' ? 'facility' : 'room') }}</small></label>@endforeach</div>
        <div class="row" style="gap:12px;align-items:center;margin-top:10px;flex-wrap:wrap">
          <label class="field" style="margin:0"><span>{{ __('Colour in the calendar') }}</span><select name="colour"><option value="">{{ __('Automatic') }}</option>@foreach (\App\Models\SpaService::COLOURS as $col)<option value="{{ $col }}" @selected($s->colour === $col) style="background: {{ $col }}">{{ $col }}</option>@endforeach</select></label>
          <label class="switch"><input type="checkbox" name="active" value="1" @checked($s->active ?? true)> {{ __('In use') }}</label>
          <label class="switch"><input type="checkbox" name="on_till" value="1" @checked($s->on_till ?? true)> {{ __('Sell on the till') }}</label>
          @if ($r->allows('members'))<label class="switch"><input type="checkbox" name="members_only" value="1" @checked($s->members_only)> {{ __('Members only') }}</label>@endif
          <button class="btn btn-primary">{{ $s->exists ? __('Save') : __('Add') }}</button>
        </div>
      </form>
      @if ($s->exists && $r->allows('stock'))
        @php $cost = $s->productCost(); $chg = $s->chargedPence(); @endphp
        <form method="post" action="{{ route('app.spa.service.products', [$r, $s]) }}" class="spa-prod">@csrf
          <p style="margin:12px 0 4px;font-weight:700;font-size:13.5px">{{ __('Products used') }}</p>
          <p class="muted" style="font-size:12.5px;margin:0 0 8px">{{ __('Taken out of stock when it’s marked done. Ticked “Charge” ones are added to the guest’s bill (or room bill) at the price you set; the rest are part of its cost.') }}</p>
          @if ($stock->isEmpty())<p class="muted" style="font-size:13px">{{ __('No stock items yet.') }} <a href="{{ route('app.stock.new', $r) }}">{{ __('Add one in Stock') }}</a>{{ __(', e.g. massage oil under “Spa supplies”.') }}</p>@else
          <div data-prodrows>
          @foreach ($s->products->concat([null, null]) as $i => $p)
            <div class="spa-prodrow">
              <select name="lines[{{ $i }}][stock_item_id]" aria-label="{{ __('Product') }}"><option value="">{{ __('Choose a product…') }}</option>@foreach ($stock->groupBy('category') as $cat => $items)<optgroup label="{{ \App\Models\StockItem::CATEGORIES[$cat] ?? $cat }}">@foreach ($items as $it)<option value="{{ $it->id }}" @selected($p?->stock_item_id === $it->id)>{{ $it->name }} ({{ \App\Models\StockItem::UNITS[$it->unit] ?? $it->unit }})</option>@endforeach</optgroup>@endforeach</select>
              <input name="lines[{{ $i }}][qty]" inputmode="decimal" value="{{ $p ? rtrim(rtrim(number_format($p->qty, 3, '.', ''), '0'), '.') : '' }}" placeholder="{{ __('Amount') }}" aria-label="{{ __('Amount used') }}" style="width:90px">
              <label class="switch"><input type="checkbox" name="lines[{{ $i }}][charge]" value="1" @checked($p?->charge)> {{ __('Charge') }}</label>
              <input name="lines[{{ $i }}][price]" inputmode="decimal" value="{{ $p && $p->charge ? number_format($p->price_pence / 100, 2, '.', '') : '' }}" placeholder="{{ __('Price') }}" aria-label="{{ __('Price to the guest') }}" style="width:80px">
              @if ($p)<small class="muted">{{ __('costs :v1', ['v1' => ($m((int) round($p->cost())))]) }}</small>@endif
            </div>
          @endforeach
          </div>
          <div class="row" style="gap:12px;align-items:center;flex-wrap:wrap;margin-top:6px">
            <button class="btn btn-ghost btn-sm">{{ __('Save products') }}</button>
            @if ($s->products->count())<span class="muted" style="font-size:13px">{{ __('Product cost :v1 · charged to guest :v2 ·', ['v1' => ($m((int) round($cost))), 'v2' => ($m($chg))]) }} <b>{{ __('margin :v1', ['v1' => ($m($s->price_pence + $chg - (int) round($cost)))]) }}</b>{{ $s->price_pence + $chg > 0 ? ' (' . round(100 * ($s->price_pence + $chg - $cost) / ($s->price_pence + $chg)) . '%)' : '' }}</span>@endif
          </div>
          @endif
        </form>
      @endif
    </details>
  @endforeach
  <datalist id="spa-cats">@foreach ($services->pluck('category')->filter()->unique() as $k)<option>{{ $k }}</option>@endforeach</datalist>
</div>
@endsection
