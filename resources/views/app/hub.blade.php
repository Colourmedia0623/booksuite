@extends('layouts.app')
@section('title', __('Booking hub'))
@section('heading', __('Booking hub'))
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $c = $state['customer']; @endphp
@section('content')
@if (auth()->user()->can_($r, 'manager') && ($sgOpen = \App\Support\ModuleSetup::open($r)))
  <div class="sg-banner">
    <b>{{ __('Finish setting up') }}</b>
    @foreach ($sgOpen as $k => $g)<a href="{{ route('app.setup', [$r, 'm' => $k]) }}">@include('partials.icon', ['name' => $g['icon']]) {{ $g['name'] }} <em>{{ $g['done'] }}/{{ $g['total'] }}</em></a>@endforeach
    <a class="btn btn-primary btn-sm" href="{{ route('app.setup', $r) }}">{{ __('Open set-up guide') }}</a>
  </div>
@endif
<div class="hub">
  <div class="hub-main">
    <nav class="hub-tabs">
      @foreach ($tabs as $k => [$label, $icon])
        <a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route('app.hub', [$r, 'tab' => $k]) }}">@include('partials.icon', ['name' => $icon])<span>{{ $label }}</span>@if ($k === 'checkout' && count($state['items']))<em>{{ count($state['items']) }}</em>@endif</a>
      @endforeach
    </nav>
    <div class="hub-body">
      @if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif

      @if ($tab === 'rooms')
        <h2 class="hub-h">{{ __('Rooms') }}</h2>
        <div class="hub-card">
          <h3>{{ __('Room type') }} <small class="muted">{{ __(':v1 results', ['v1' => ($rows->count())]) }}</small></h3>
          <form method="get" class="hub-search">
            <input type="hidden" name="tab" value="rooms">
            <label class="field"><span>{{ __('Check in') }}</span><input type="date" name="arrival" value="{{ $arrival->format('Y-m-d') }}"></label>
            <label class="field"><span>{{ __('Check out') }}</span><input type="date" name="departure" value="{{ $departure->format('Y-m-d') }}"></label>
            <label class="field"><span>{{ __('Adults') }}</span><select name="adults">@for ($i = 1; $i <= 12; $i++)<option @selected($adults === $i)>{{ $i }}</option>@endfor</select></label>
            <label class="field"><span>{{ __('Children') }}</span><select name="children">@for ($i = 0; $i <= 8; $i++)<option @selected($children === $i)>{{ $i }}</option>@endfor</select></label>
            <label class="field"><span>{{ __('Promotional rate code') }}</span><input name="code" value="{{ $code }}" maxlength="30" style="text-transform:uppercase"></label>
            <button class="btn btn-primary">{{ __('Search') }}</button>
          </form>
          <div class="hub-list">
            @foreach ($rows as $row)
              @php $ok = $row['free'] > 0 && ! $row['quote']['problem']; $on = $chosen && $chosen['type']->id === $row['type']->id; @endphp
              <a class="hub-row{{ $on ? ' on' : '' }}{{ $ok ? '' : ' off' }}" href="{{ $ok ? route('app.hub', [$r, 'tab' => 'rooms', 'arrival' => $arrival->format('Y-m-d'), 'departure' => $departure->format('Y-m-d'), 'adults' => $adults, 'children' => $children, 'code' => $code, 'type' => $row['type']->id]) : '#' }}">
                <span class="hub-i">i</span><b>{{ $row['type']->name }}</b>
                <span class="muted">@include('partials.icon', ['name' => 'bed']) {{ __(':v1 free · sleeps :v2', ['v1' => ($row['free']), 'v2' => ($row['type']->sleeps)]) }}</span>
                <span>{{ $ok ? $m($row['quote']['total']) : ($row['quote']['problem'] ?: __('Full')) }}</span>
                <span class="hub-check">{{ $on ? '✓' : '' }}</span>
              </a>
            @endforeach
          </div>
        </div>
        @if ($chosen)
          <div class="hub-card">
            <h3>{{ __('Rates') }} <small class="muted">{{ __(':v1 results', ['v1' => (count($rates))]) }}</small></h3>
            <p class="hub-showing">{{ __('Showing rates for') }} <b>{{ $chosen['type']->name }}</b> · {{ $arrival->format('D j M') }} – {{ $departure->format('D j M') }}</p>
            @foreach ($rates as $rt)
              <form method="post" action="{{ route('app.hub.add', $r) }}" class="hub-rate">@csrf
                <input type="hidden" name="kind" value="room"><input type="hidden" name="type_id" value="{{ $chosen['type']->id }}">
                <input type="hidden" name="arrival" value="{{ $arrival->format('Y-m-d') }}"><input type="hidden" name="departure" value="{{ $departure->format('Y-m-d') }}">
                <input type="hidden" name="adults" value="{{ $adults }}"><input type="hidden" name="children" value="{{ $children }}"><input type="hidden" name="code" value="{{ $code }}"><input type="hidden" name="package" value="{{ $rt['package']?->id }}">
                <div><b>{{ $rt['name'] }}</b>@if ($rt['package']?->description)<small class="muted">{{ $rt['package']->description }}</small>@endif @if ($rt['package']?->nonrefundable)<small class="muted">{{ __('Non-refundable') }}</small>@endif</div>
                <div class="hub-price"><b>{{ $m($rt['quote']['total']) }}</b><small class="muted">{{ __(':v1 / night', ['v1' => ($m(intdiv($rt['quote']['total'], max(1, $rt['quote']['count']))))]) }}</small></div>
                <button class="btn btn-primary btn-sm">{{ __('Add') }}</button>
              </form>
            @endforeach
          </div>
        @endif

      @elseif ($tab === 'spa')
        <h2 class="hub-h">{{ __('Spa & leisure') }}</h2>
        <div class="hub-card">
          @if ($services->isEmpty())<p>{{ __('Nothing set up yet.') }}</p>@else
          <form method="get" class="hub-search"><input type="hidden" name="tab" value="spa">
            <label class="field"><span>{{ __('Day') }}</span><input type="date" name="day" value="{{ $day }}" onchange="this.form.submit()"></label>
            <label class="field" style="flex:2"><span>{{ __('What') }}</span><select name="service" onchange="this.form.submit()">@foreach ($services->groupBy('area') as $ak => $list)<optgroup label="{{ \App\Support\Leisure::AREAS[$ak][0] ?? 'Spa' }}">@foreach ($list as $s)<option value="{{ $s->id }}" @selected($svc?->id === $s->id)>{{ $s->name }} · {{ $s->length() }} · {{ $m($s->price_pence) }}{{ $s->per_person ? ' each' : '' }}</option>@endforeach</optgroup>@endforeach</select></label>
            @if ($svc && $svc->max_people > 1)<label class="field"><span>{{ __('People') }}</span><input type="number" name="people" min="1" max="{{ $svc->max_people }}" value="{{ $people }}" onchange="this.form.submit()" style="width:80px"></label>@endif
          </form>
          <h3>{{ __('Free times') }}</h3>
          @forelse ($slots as $sl)
            <form method="post" action="{{ route('app.hub.add', $r) }}" class="hub-rate">@csrf
              <input type="hidden" name="kind" value="spa"><input type="hidden" name="service_id" value="{{ $svc->id }}"><input type="hidden" name="start" value="{{ $day }} {{ $sl['time'] }}"><input type="hidden" name="people" value="{{ $people }}">
              <b>{{ $sl['time'] }}</b>
              @if ($sl['staff'])<select name="staff_id" aria-label="{{ __('Therapist') }}">@foreach ($sl['staff'] as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach</select>@else<span class="muted">{{ $svc->category ?: __('Facility') }}</span>@endif
              <span class="hub-price"><b>{{ $m($svc->price_pence * ($svc->per_person ? $people : 1)) }}</b></span>
              <button class="btn btn-primary btn-sm">{{ __('Add') }}</button>
            </form>
          @empty
            <p class="muted">{{ __('Nothing free that day.') }}</p>
          @endforelse
          @endif
        </div>

      @elseif ($tab === 'dining')
        <h2 class="hub-h">{{ __('Dining') }}</h2>
        <div class="hub-card">
          <form method="get" class="hub-search"><input type="hidden" name="tab" value="dining">
            <label class="field"><span>{{ __('Day') }}</span><input type="date" name="day" value="{{ $day }}" onchange="this.form.submit()"></label>
            <label class="field"><span>{{ __('People') }}</span><select name="party" onchange="this.form.submit()">@for ($i = 1; $i <= 20; $i++)<option @selected($party === $i)>{{ $i }}</option>@endfor</select></label>
          </form>
          @if ($slots['message'])<p class="muted">{{ $slots['message'] }}</p>@endif
          <div class="hub-times">
            @foreach ($slots['slots'] as $sl)
              <form method="post" action="{{ route('app.hub.add', $r) }}">@csrf<input type="hidden" name="kind" value="table"><input type="hidden" name="date" value="{{ $day }}"><input type="hidden" name="party" value="{{ $party }}"><input type="hidden" name="time" value="{{ $sl['time'] }}">
                <button class="hub-time" @disabled(! $sl['ok']) title="{{ $sl['ok'] ? 'Add a table at ' . $sl['time'] : 'Full' }}">{{ $sl['time'] }}</button></form>
            @endforeach
          </div>
        </div>

      @elseif ($tab === 'vouchers')
        <h2 class="hub-h">{{ __('Vouchers') }}</h2>
        <form method="post" action="{{ route('app.hub.add', $r) }}" class="hub-card">@csrf<input type="hidden" name="kind" value="voucher">
          <div class="grid-2"><label class="field"><span>{{ __('Value') }}</span><input name="amount" inputmode="decimal" required placeholder="{{ __('e.g. 50') }}"></label><label class="field"><span>{{ __('Name it') }} <small>{{ __('(optional, e.g. Afternoon tea for two)') }}</small></span><input name="title" maxlength="120"></label></div>
          <div class="grid-2"><label class="field"><span>{{ __('For') }}</span><input name="recipient_name" maxlength="120"></label><label class="field"><span>{{ __('Email it to') }} <small>{{ __('(or leave empty to print)') }}</small></span><input type="email" name="recipient_email" maxlength="190"></label></div>
          <label class="field"><span>{{ __('Message') }}</span><input name="message" maxlength="500"></label>
          <button class="btn btn-primary">{{ __('Add to basket') }}</button>
        </form>

      @elseif ($tab === 'events')
        <h2 class="hub-h">{{ __('Events') }}</h2>
        <div class="hub-card">
          @forelse ($events as $e)
            <form method="post" action="{{ route('app.hub.add', $r) }}" class="hub-rate">@csrf<input type="hidden" name="kind" value="event"><input type="hidden" name="event_id" value="{{ $e->id }}">
              <div><b>{{ $e->title }}</b><small class="muted">{{ __(':v1 · :v2 left · :v3', ['v1' => ($e->starts_at->format('D j M, H:i')), 'v2' => ($e->left()), 'v3' => ($e->price())]) }}</small></div>
              <select name="party" aria-label="{{ __('Places') }}">@for ($i = 1; $i <= min(12, max(1, $e->left())); $i++)<option>{{ $i }}</option>@endfor</select>
              <button class="btn btn-primary btn-sm" @disabled(! $e->left())>{{ __('Add') }}</button>
            </form>
          @empty
            <p class="muted">{{ __('No events coming up.') }}</p>
          @endforelse
        </div>

      @else
        <h2 class="hub-h">{{ __('Checkout') }}</h2>
        @if (session('hub_done'))
          <div class="hub-card"><h3>{{ __('Booked') }}</h3><ul class="hub-done">@foreach (session('hub_done') as [$k, $t, $u])<li><b>{{ $k }}</b> {{ $t }} · <a href="{{ $u }}">{{ __('open') }}</a></li>@endforeach</ul></div>
        @endif
        @if (count($state['items']))
          <form method="post" action="{{ route('app.hub.checkout', $r) }}" class="hub-card">@csrf
            <h3>{{ __('Customer') }}</h3>
            <div class="grid-2"><label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" value="{{ old('name', $c['name'] ?? '') }}"></label><label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40" value="{{ old('phone', $c['phone'] ?? '') }}"></label></div>
            <label class="field"><span>{{ __('Email') }} <small>{{ __('(for confirmations)') }}</small></span><input type="email" name="email" maxlength="190" value="{{ old('email', $c['email'] ?? '') }}"></label>
            <label class="field"><span>{{ __('Notes for every booking') }} <small>{{ __('(optional)') }}</small></span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
            <h3>{{ __('Payment · :v1', ['v1' => ($m($total))]) }}</h3>
            <div class="hub-pay">
              <label><input type="radio" name="pay" value="card" checked> {{ __('Card, taken now on the card machine') }}</label>
              <label><input type="radio" name="pay" value="cash"> {{ __('Cash, taken now') }}</label>
              <label><input type="radio" name="pay" value="later"> {{ __('Pay later (on the day)') }}</label>
            </div>
            <button class="btn btn-primary btn-lg" style="margin-top:12px">{{ __('Book everything') }}</button>
          </form>
        @elseif (! session('hub_done'))
          <p class="muted">{{ __('The basket is empty. Add rooms, treatments, a table, vouchers or event places from the tabs above.') }}</p>
        @endif
      @endif
    </div>
  </div>

  <aside class="hub-side">
    <div class="hub-cust">
      @if ($c)
        <div class="row" style="justify-content:space-between;align-items:flex-start;gap:8px">
          <div>@include('partials.icon', ['name' => 'users']) <b>{{ __('Customer') }}</b><br><span>{{ $c['name'] }}</span>@if ($c['email'])<br><small class="muted">{{ $c['email'] }}</small>@endif @if ($c['phone'])<br><small class="muted">{{ $c['phone'] }}</small>@endif</div>
          <form method="post" action="{{ route('app.hub.customer', $r) }}">@csrf<input type="hidden" name="clear" value="1"><button class="linkbtn" style="font-size:13px">{{ __('Change') }}</button></form>
        </div>
      @else
        <b>{{ __('Customer') }}</b>
        <input class="hub-find" placeholder="{{ __('Find a guest: name, email or phone') }}" data-guestfind data-url="{{ route('app.hub.guests', $r) }}" aria-label="{{ __('Find a guest') }}">
        <div class="hub-found" data-found></div>
        <details><summary class="muted" style="font-size:13px;cursor:pointer">{{ __('New customer') }}</summary>
          <form method="post" action="{{ route('app.hub.customer', $r) }}" style="margin-top:8px">@csrf
            <input name="name" required maxlength="120" placeholder="{{ __('Name') }}" aria-label="{{ __('Name') }}"><input type="email" name="email" maxlength="190" placeholder="{{ __('Email') }}" aria-label="{{ __('Email') }}"><input name="phone" maxlength="40" placeholder="{{ __('Phone') }}" aria-label="{{ __('Phone') }}">
            <button class="btn btn-primary btn-sm">{{ __('Use') }}</button>
          </form>
        </details>
      @endif
    </div>
    <div class="row" style="justify-content:space-between;align-items:center;margin:18px 0 4px"><h3 style="margin:0">{{ __('Basket') }}</h3>@if (count($state['items']))<form method="post" action="{{ route('app.hub.clear', $r) }}">@csrf<button class="linkbtn" style="font-size:13px">{{ __('Clear basket') }}</button></form>@endif</div>
    @forelse ($state['items'] as $i => $it)
      <div class="hub-item">
        <div><b>{{ $it['title'] }}</b>@foreach ($it['lines'] as $l)<small>{{ $l }}</small>@endforeach</div>
        <div class="hub-item-r"><form method="post" action="{{ route('app.hub.remove', [$r, $i]) }}">@csrf<button class="hub-bin" aria-label="Remove {{ $it['title'] }}">🗑</button></form><span>{{ $it['total'] ? $m($it['total']) : '' }}</span></div>
      </div>
    @empty
      <p class="muted" style="font-size:14px">{{ __('Nothing yet.') }}</p>
    @endforelse
    @if (count($state['items']))
      <p class="hub-total">{{ __('Total') }} <b>{{ $m($total) }}</b></p>
      <a class="btn btn-primary" style="width:100%;justify-content:center" href="{{ route('app.hub', [$r, 'tab' => 'checkout']) }}">{{ __('Checkout') }}</a>
    @endif
  </aside>
</div>
<script>
(function () {
  var f = document.querySelector('[data-guestfind]'); if (!f) { return; }
  var out = document.querySelector('[data-found]'), t;
  f.addEventListener('input', function () {
    clearTimeout(t); t = setTimeout(function () {
      if (f.value.trim().length < 2) { out.innerHTML = ''; return; }
      fetch(f.dataset.url + '?q=' + encodeURIComponent(f.value.trim()), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (list) {
        out.innerHTML = '';
        list.forEach(function (g) {
          var form = document.createElement('form'); form.method = 'post'; form.action = '{{ route('app.hub.customer', $r) }}';
          form.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="guest_id"><button class="hub-guest"><b></b><small></small></button>';
          form.querySelector('[name=guest_id]').value = g.id; form.querySelector('b').textContent = g.name; form.querySelector('small').textContent = [g.email, g.phone].filter(Boolean).join(' · ');
          out.appendChild(form);
        });
        if (!list.length) { out.innerHTML = '<p class="muted" style="font-size:13px">No one found. Add a new customer below.</p>'; }
      });
    }, 250);
  });
})();
</script>
@endsection
