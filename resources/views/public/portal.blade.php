{{-- The client's portal once they've accepted: their day, payments, add-ons, guests and seating, and (for weddings) checklist, budget and suppliers. --}}
@php
  use App\Support\WeddingPlan;
  $wd = $f->isWedding();
  $plan0 = WeddingPlan::planner($f);
  $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $num = fn ($p) => $p ? number_format($p / 100, 2, '.', '') : '';
  $today = $r->wallNow()->startOfDay();
  $days = (int) $today->diffInDays($f->date, false);
  $locked = $f->planningLocked();
  $closed = in_array($f->status, ['cancelled', 'completed'], true);
  $base = fn ($t) => route('public.proposal', [$r, $f->token, 'tab' => $t]);
  $tabs = ['plan' => $wd ? __('Dashboard') : __('Your event'), 'pay' => __('Payments')];
  if ($addons->count() || $f->items->where('by_client', true)->count()) { $tabs['extras'] = __('Add-ons'); }
  $courses = WeddingPlan::courses($f);
  if ($f->portal_guests) { $tabs['guests'] = __('Guests'); if ($courses) { $tabs['menu'] = __('Menu'); } $tabs['seating'] = __('Seating'); }
  if ($wd) { $tabs += ['checklist' => __('Checklist'), 'budget' => __('Budget'), 'suppliers' => __('Suppliers'), 'website' => __('Website')]; }
  $tabs['messages'] = __('Messages');
  $tab = $tab && isset($tabs[$tab]) ? $tab : 'plan';
  $plan = WeddingPlan::planner($f);
  $kinds = ['room' => __('Room hire'), 'package' => __('Package')] + \App\Models\FunctionExtra::KINDS;
  $q = fn ($i) => rtrim(rtrim(number_format($i->qty, 2, '.', ''), '0'), '.');
  $photo = $wd
    // Weddings: the couple's own photo, or the sample roses until they add one.
    ? (! empty($plan0['site']['photo']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($plan0['site']['photo']) : asset('assets/wedding/sample-roses.jpg'))
    : (($f->space?->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($f->space->photo) : null) ?: \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl());
  $unread = $thread ? $thread->messages->where('from', 'staff')->where('created_at', '>', $thread->messages->where('from', 'guest')->max('created_at') ?? '1970-01-01')->count() : 0;
@endphp
@if ($tab === 'seating')@push('scripts')<script src="{{ asset('assets/seat.js') }}?v={{ filemtime(public_path('assets/seat.js')) }}" defer></script>@endpush @endif
<div class="pt {{ $wd ? 'pt-wd' : '' }}">
  <header class="pt-head">
    @if ($photo)<div class="pt-photo"><img src="{{ $photo }}" alt=""></div>@endif
    <div class="pt-intro">
      <p class="pt-kicker">{{ $r->name }} · {{ $f->typeLabel() }} · Ref {{ $f->ref }}</p>
      <h1 class="pt-title">{{ $f->title }}</h1>
      <p class="pt-when">{{ $fd($f->date, 'l j F Y') }}{{ $f->starts ? ' · ' . $f->starts . ($f->ends ? '–' . $f->ends : '') : '' }}{{ $f->space ? ' · ' . $f->space->name : '' }}</p>
      @if ($days > 0)<p class="pt-count"><b>{{ $days }}</b> {{ $days === 1 ? 'day' : 'days' }} to go</p>@elseif ($days === 0)<p class="pt-count"><b>Today’s the day</b></p>@endif
    </div>
  </header>
  <nav class="pt-tabs" aria-label="Your planning">
    @php $icons = ['plan' => 'heart', 'pay' => 'card', 'extras' => 'sparkle', 'guests' => 'users', 'menu' => 'utensils', 'seating' => 'seats', 'checklist' => 'clipboard', 'budget' => 'piggy', 'suppliers' => 'book', 'website' => 'browser', 'messages' => 'msg']; @endphp
    @foreach ($tabs as $k => $l)<a href="{{ $base($k) }}" class="{{ $tab === $k ? 'on' : '' }}">@include('partials.icon', ['name' => $icons[$k] ?? 'list'])<span>{{ $l }}</span>@if ($k === 'messages' && $unread)<em>{{ $unread }}</em>@endif @if ($k === 'pay' && $f->due())<em class="soft">{{ $mo($f->due()) }}</em>@endif</a>@endforeach
  </nav>
  <main class="pt-body">
    @if (session('ok'))<p class="notice notice-ok">{{ session('ok') }}</p>@endif
    @if (request('paid'))<p class="notice notice-ok">Thank you, your payment has gone through.</p>@endif
    @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif

    @if ($tab === 'plan')
      @if ($wd)
        @php $cl = WeddingPlan::checklist($f); $cd = count(array_filter($cl, fn ($t) => $t['done'])); $gc = \App\Support\GuestList::counts($f); $b = WeddingPlan::budget($f);
          $booked = collect($plan['suppliers'])->whereIn('status', ['booked', 'paid'])->count(); $nextPay = $f->payments->whereNull('paid_at')->first();
          $todo = collect($cl)->where('done', false)->sortBy('month')->take(5); @endphp
        <div class="pt-dash">
          <section class="pt-card pt-hero">
            {{-- Their own photo from the website editor, or a sample bouquet until they add one. --}}
            <img src="{{ ! empty($plan['site']['photo']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($plan['site']['photo']) : asset('assets/wedding/sample-bouquet.jpg') }}" alt="" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:10px">
            <span class="pt-names">{{ $plan['site']['names'] ?? $f->client_name }}</span>
            <b>{{ $fd($f->date, 'j F Y') }}</b>
            @if ($days > 0)<span class="pt-big">{{ $days }}</span><span>{{ $days === 1 ? 'day' : 'days' }} until the wedding</span>@endif
            <span class="muted" style="font-size:13px">{{ $r->name }}{{ $f->space ? ' · ' . $f->space->name : '' }}</span>
          </section>
          <section class="pt-card pt-stat"><span class="pt-n">{{ $cd }}</span><div><p>of {{ count($cl) }} checklist tasks done</p>@if ($todo->count())<p class="muted" style="font-size:13px">Next: {{ $todo->first()['text'] }}</p>@endif<a class="pt-go" href="{{ $base('checklist') }}">Go to your checklist</a></div></section>
          <section class="pt-card pt-stat"><span class="pt-n">{{ $booked }}</span><div><p>suppliers booked</p><a class="pt-go" href="{{ $base('suppliers') }}">Go to your suppliers</a></div></section>
          <section class="pt-card">
            <ul class="pt-list"><li><b>{{ $gc['day'] }}</b> coming all day</li><li><b>{{ $gc['evening'] }}</b> coming in the evening</li><li><b>{{ $gc['waiting'] }}</b> not replied yet</li></ul>
            <a class="pt-go" href="{{ $base('guests') }}">Go to your guest list</a>
          </section>
          <section class="pt-card">
            <h3 style="margin:0 0 6px">Your wedding budget</h3>
            <p style="margin:2px 0">Costs so far: {{ $mo($b['cost']) }}{{ $b['budget'] ? ' of ' . $mo($b['budget']) : '' }}</p>
            <p style="margin:2px 0">Paid: {{ $mo($b['paid']) }}</p>
            @if ($nextPay)<p style="margin:2px 0">Next payment to {{ $r->name }}: <b>{{ $mo($nextPay->amount_pence) }}</b> by {{ $fd($nextPay->due_on, 'j M') }}</p>@endif
            <a class="pt-go" href="{{ $base('budget') }}">Go to your budget</a>
          </section>
        </div>
        <div class="pt-grid pt-dash2">
          <section class="pt-card">
            <div class="pt-row" style="justify-content:space-between"><h3 style="margin:0">Coming up on your checklist</h3><span class="muted" style="font-size:13px">{{ $cd }} / {{ count($cl) }} done</span></div>
            <ul class="pt-check">@foreach ($todo as $t)<li><span class="pt-box" aria-hidden="true"></span><span>{{ $t['text'] }} <small class="muted">{{ \Carbon\CarbonImmutable::parse($t['month'] . '-01')->format('M Y') }}</small></span></li>@endforeach</ul>
            <a class="pt-go" href="{{ $base('checklist') }}">Go to your checklist</a>
          </section>
          @if ($r->allows('stays') && $r->stayTypes()->where('active', true)->exists())
          <section class="pt-card pt-rooms">
            <h3 style="margin:0 0 6px">Rooms for your guests</h3>
            <p>Guests can book a room at {{ $r->name }} for the night of the wedding. Share this link with them:</p>
            <input class="input" readonly value="{{ route('public.stay.search', [$r, 'arrival' => $f->date->format('Y-m-d'), 'departure' => $f->date->addDay()->format('Y-m-d')]) }}" onclick="this.select()" style="width:100%">
            @if ($f->site_slug)<p class="muted" style="font-size:13px">It’s on your wedding website too.</p>@endif
          </section>
          @endif
        </div>
      @endif
      <div class="pt-grid">
        <section class="pt-card">
          <h2>{{ $wd ? 'Your day at ' . $r->name : 'Your event' }}</h2>
          <div class="pt-facts">
            <div><small>Date</small><b>{{ $fd($f->date, 'D j M Y') }}</b></div>
            <div><small>{{ $f->type === 'conference' ? 'Delegates' : 'Guests' }}</small><b>{{ $f->guests }}</b></div>
            <div><small>Room</small><b>{{ $f->space?->name ?? 'To agree' }}</b></div>
            <div><small>Still to pay</small><b>{{ $mo($f->due()) }}</b></div>
          </div>
          @php $rows = collect((array) $f->timeline)->reject(fn ($t) => ! empty($t['staff']))->sortBy('time'); @endphp
          @if ($rows->count())
            <h3>The running order</h3>
            <ol class="pt-run">@foreach ($rows as $t)<li><b>{{ $t['time'] ?? '' }}</b><span>{{ $t['text'] ?? '' }}</span></li>@endforeach</ol>
          @endif
          @if ($f->tables())<h3>The room</h3>@include('partials.event-floor-svg')@endif
        </section>
        <section class="pt-card">
          <h2>What’s included</h2>
          @foreach ($f->items->groupBy('kind')->sortBy(fn ($g, $k) => array_search($k, array_keys($kinds))) as $k => $rows)
            <p class="pp-kind">{{ $kinds[$k] ?? ucfirst($k) }}</p>
            @foreach ($rows->sortBy('time') as $i)
              <div class="pp-line"><span><b>{{ $i->time ? $i->time . ' · ' : '' }}{{ $i->name }}</b>@if ($i->notes)<small>{{ $i->notes }}</small>@endif</span><b>{{ $mo($i->line()) }}</b></div>
            @endforeach
          @endforeach
          @if ($f->shortfall())<div class="pp-line"><span><b>Minimum spend top-up</b></span><b>{{ $mo($f->shortfall()) }}</b></div>@endif
          <div class="pp-total"><span>Total</span><b>{{ $mo($f->total()) }}</b></div>
          <p class="muted" style="font-size:13px">Accepted by {{ $f->accepted_name }} on {{ $fd($f->accepted_at, 'j F Y') }}. Prices include VAT.</p>
        </section>
      </div>
    @endif

    @if ($tab === 'pay')
      @php $next = $f->payments->whereNull('paid_at')->first(); @endphp
      <div class="pt-grid">
        <section class="pt-card">
          <h2>Your payments</h2>
          <div class="pt-money"><div><small>Total</small><b>{{ $mo($f->total()) }}</b></div><div><small>Paid</small><b>{{ $mo($f->paid()) }}</b></div><div><small>Still to pay</small><b>{{ $mo($f->due()) }}</b></div></div>
          <p class="pt-progress"><span style="width:{{ $f->total() ? round($f->paid() / $f->total() * 100) : 0 }}%"></span></p>
          <ol class="pt-inst">
            @foreach ($f->payments as $p)
              <li class="{{ $p->paid_at ? 'paid' : ($p->due_on && $p->due_on->lt($today) ? 'late' : '') }}">
                <span class="pt-tick">{{ $p->paid_at ? '✓' : '' }}</span>
                <span class="pt-inst-t"><b>{{ $p->label }}: {{ $mo($p->amount_pence) }}</b><small>{{ $p->paid_at ? 'Paid ' . $fd($p->paid_at, 'j M Y') : ($p->due_on && $p->due_on->lte($today) ? 'Due now' : 'Due by ' . $fd($p->due_on, 'j M Y')) }}</small></span>
                @if (! $p->paid_at && $p->kind === 'scheduled' && $online && ! $closed)<form method="post" action="{{ route('public.proposal.pay', [$r, $f->token, $p->id]) }}">@csrf<button class="btn pt-btn">Pay</button></form>@endif
              </li>
            @endforeach
          </ol>
          @if (! $online && $f->due())<p class="muted">{{ $r->name }} will tell you how to pay.</p>@endif
        </section>
        @if ($online && $f->due() && ! $closed)
        <section class="pt-card">
          <h2>Pay when it suits you</h2>
          <p class="muted">Pay any amount towards your balance whenever you like. It comes off your next payment.</p>
          <form method="post" action="{{ route('public.proposal.payamount', [$r, $f->token]) }}" class="pt-row">@csrf
            <label class="field" style="flex:1"><span>Amount</span><input name="amount" inputmode="decimal" required placeholder="{{ $next ? number_format($next->amount_pence / 100, 2, '.', '') : '' }}"></label>
            <button class="btn pt-btn">Pay by card</button>
          </form>
          @if ($spreadMost >= 2)
            <h3>Or spread it monthly</h3>
            <p class="muted">Split the {{ $mo($f->due()) }} left into equal monthly payments, the last on {{ $fd(\Carbon\CarbonImmutable::parse($f->payments->whereNull('paid_at')->max('due_on')), 'j F Y') }}.</p>
            <form method="post" action="{{ route('public.proposal.payamount', [$r, $f->token]) }}" class="pt-row" onsubmit="return confirm('Change your payments to monthly?')">@csrf
              <label class="field" style="flex:1"><span>Over</span><select name="months">@for ($m = 2; $m <= $spreadMost; $m++)<option value="{{ $m }}">{{ $m }} months, about {{ $mo(intdiv($f->due(), $m)) }} a month</option>@endfor</select></label>
              <button class="btn btn-ghost">Spread it</button>
            </form>
          @endif
          <p class="muted" style="font-size:13px">We’ll email you a reminder before each payment is due.</p>
        </section>
        @endif
      </div>
    @endif

    @if ($tab === 'extras')
      <section class="pt-card">
        <h2>Add-ons</h2>
        <p class="muted">Add something to your {{ $wd ? 'wedding' : 'event' }}. Your total and payments update straight away.{{ $locked ? ' It’s now too close to the day to change these here: please message us.' : '' }}</p>
        @php $mine = $f->items->where('by_client', true); @endphp
        @if ($mine->count())
          <h3>You’ve added</h3>
          @foreach ($mine as $i)
            <div class="pp-line"><span><b>{{ $i->name }}</b><small>{{ $q($i) }} × {{ $mo($i->unit_pence) }}</small></span><span class="pp-pay"><b>{{ $mo($i->line()) }}</b>@unless ($locked)<form method="post" action="{{ route('public.proposal.addon', [$r, $f->token]) }}">@csrf<input type="hidden" name="remove" value="{{ $i->id }}"><button class="linkbtn">Remove</button></form>@endunless</span></div>
          @endforeach
        @endif
        <div class="pt-addons">
          @foreach ($addons as $x)
            @php $have = $f->items->where('function_extra_id', $x->id)->count(); @endphp
            <div class="pt-addon">
              <b>{{ $x->name }}</b>
              @if ($x->description)<p>{{ $x->description }}</p>@endif
              <span class="pt-price">{{ $mo($x->price_pence) }} {{ \App\Models\FunctionExtra::UNITS[$x->unit] }}@if ($x->unit === 'person') <small>({{ $mo($x->price_pence * max((int) $f->guests, (int) $f->min_guests, 1)) }} for {{ max((int) $f->guests, (int) $f->min_guests, 1) }})</small>@endif</span>
              @if ($have)<span class="pt-have">✓ Included</span>@elseif (! $locked)
                <form method="post" action="{{ route('public.proposal.addon', [$r, $f->token]) }}" onsubmit="return confirm('Add {{ addslashes($x->name) }}?')">@csrf<input type="hidden" name="extra" value="{{ $x->id }}"><button class="btn pt-btn btn-sm">Add</button></form>
              @endif
            </div>
          @endforeach
        </div>
      </section>
    @endif

    @if ($tab === 'guests')
      <section class="pt-card">
        <h2>Your guest list</h2>
        @if ($locked)<p class="notice">Your guest list is now with {{ $r->name }}. Message us if anything changes.</p>
        @else<p class="muted">Add everyone, with their replies, menu choices and any dietary needs. The kitchen sees the numbers. You can change this until {{ $fd($f->date->subDays((int) ($r->setting('functions_lock_days') ?? 7)), 'j F') }}.</p>@endif
        @include('partials.event-guests', ['post' => route('public.proposal.guests', [$r, $f->token]), 'locked' => $locked, 'staff' => false, 'download' => route('public.proposal.download', [$r, $f->token, 'guests'])])
      </section>
    @endif

    @if ($tab === 'menu')
      @php $gc = \App\Support\GuestList::counts($f); $diners = $f->guestList->where('rsvp', '!=', 'no')->where('invite', 'day')->sortBy([['party', 'asc'], ['sort', 'asc']]); @endphp
      <section class="pt-card">
        <h2>Your wedding menu</h2>
        <p class="muted">Chosen with {{ $r->name }}. Pick a dish from each course for every guest staying for the meal. The kitchen sees the numbers, and anyone with a dietary need is flagged.{{ $locked ? '' : ' Guests can also choose when they reply on your wedding website.' }}</p>
        <div class="pt-menu">
          @foreach ($courses as $co)
            <div class="pt-course"><h3>{{ $co['name'] }}</h3>
              @foreach ($co['options'] as $o)<div class="pt-dish"><b>{{ $o['name'] }}</b>@foreach ($o['tags'] as $tg)<em>{{ $tg }}</em>@endforeach @if ($o['desc'])<small>{{ $o['desc'] }}</small>@endif<span class="pt-n">{{ $gc['courses'][$co['name']][$o['name']] ?? 0 }}</span></div>@endforeach
            </div>
          @endforeach
        </div>
      </section>
      <section class="pt-card">
        <div class="pt-row" style="justify-content:space-between"><h2>Choices for each guest</h2>@if ($gc['unchosen'])<span class="pt-flag">{{ $gc['unchosen'] }} still to choose</span>@else<span class="pt-have">✓ Everyone has chosen</span>@endif</div>
        @if ($diners->isEmpty())
          <p class="muted">Add your guests first, on the <a href="{{ $base('guests') }}">Guests</a> tab.</p>
        @else
        <form method="post" action="{{ route('public.proposal.guests', [$r, $f->token]) }}">@csrf<input type="hidden" name="do" value="choices">
          <div class="pt-choices">
            <table class="pt-table">
              <thead><tr><th>Guest</th>@foreach ($courses as $co)<th>{{ $co['name'] }}</th>@endforeach</tr></thead>
              @foreach ($diners as $g)
                <tr class="{{ count((array) $g->choices) < count($courses) ? 'todo' : '' }}">
                  <td><b>{{ $g->name }}</b>@if ($g->child) <small class="muted">child</small>@endif @if ($g->dietary)<small class="pt-diet">{{ $g->dietary }}</small>@endif</td>
                  @foreach ($courses as $co)
                    <td><select name="choices[{{ $g->id }}][{{ $co['key'] }}]" @disabled($locked)><option value="">Choose…</option>@foreach ($co['options'] as $o)<option @selected($g->choice($co['key']) === $o['name'])>{{ $o['name'] }}</option>@endforeach</select></td>
                  @endforeach
                </tr>
              @endforeach
            </table>
          </div>
          @unless ($locked)<button class="btn pt-btn" style="margin-top:12px">Save menu choices</button>@endunless
        </form>
        @endif
      </section>
    @endif

    @if ($tab === 'seating')
      <section class="pt-card">
        <h2>Seating plan</h2>
        @include('partials.event-seating', ['save' => route('public.proposal.guests', [$r, $f->token]), 'locked' => $locked, 'staff' => false])
      </section>
    @endif

    @if ($tab === 'checklist')
      @php
        $all = collect(WeddingPlan::checklist($f)); $sort = in_array(request('sort'), ['month', 'category', 'status'], true) ? request('sort') : 'month';
        $doneN = $all->where('done', true)->count();
        $groups = match ($sort) {
          'category' => $all->groupBy('group')->sortBy(fn ($g, $k) => $k === 'plan' ? -1 : array_search($k, array_keys(WeddingPlan::GROUPS)))->mapWithKeys(fn ($g, $k) => [($k === 'plan' ? __('Planning') : WeddingPlan::GROUPS[$k][0]) => $g->sortBy('month')]),
          'status' => $all->groupBy(fn ($t) => $t['done'] ? __('Done') : __('To do'))->sortKeysDesc()->map(fn ($g) => $g->sortBy('month')),
          default => $all->groupBy('month')->sortKeys()->mapWithKeys(fn ($g, $m) => [\Carbon\CarbonImmutable::parse($m . '-01')->format('F Y') => $g]),
        };
      @endphp
      <section class="pt-card">
        <div class="pt-row" style="justify-content:space-between">
          <div><h2>Your checklist</h2><p style="margin:0">You’ve done {{ $doneN }} of {{ $all->count() }} things.</p></div>
          <a class="btn btn-ghost" href="{{ route('public.proposal.download', [$r, $f->token, 'checklist']) }}">Download</a>
        </div>
        <p class="pt-progress"><span style="width:{{ round($doneN / max(1, $all->count()) * 100) }}%"></span></p>
        <p style="margin:14px 0 0">Sort by</p>
        <div class="pt-sort">@foreach (['month' => 'Month', 'category' => 'Category', 'status' => 'Done or not'] as $k => $l)<a class="{{ $sort === $k ? 'on' : '' }}" href="{{ route('public.proposal', [$r, $f->token, 'tab' => 'checklist', 'sort' => $k]) }}">{{ $l }}</a>@endforeach</div>
        <p class="muted" style="font-size:13px">Some tick themselves: when you mark a supplier as booked, or finish your guest list and seating.</p>
        @foreach ($groups as $label => $list)
          <h3 class="pt-when-h now">{{ $label }}</h3>
          <ul class="pt-check">
            @foreach ($list as $t)
              <li class="{{ $t['done'] ? 'done' : '' }}">
                <form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}">@csrf<input type="hidden" name="do" value="tick"><input type="hidden" name="task" value="{{ $t['key'] }}">
                  <button class="pt-box" @disabled($t['auto']) title="{{ $t['auto'] ? 'Done' : ($t['done'] ? 'Mark as not done' : 'Mark as done') }}">{{ $t['done'] ? '✓' : '' }}</button></form>
                <span>{{ $t['text'] }}@if ($t['cat'] && ! $t['done']) <a href="{{ route('public.proposal', [$r, $f->token, 'tab' => 'suppliers', 'cat' => $t['cat']]) }}#add" class="pt-link">Add a supplier</a>@endif</span>
                <form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}">@csrf<input type="hidden" name="do" value="{{ $t['own'] ? 'untask' : 'hide' }}"><input type="hidden" name="{{ $t['own'] ? 'id' : 'task' }}" value="{{ $t['own'] ? substr($t['key'], 4) : $t['key'] }}"><button class="pt-bin" title="Remove from my checklist">Remove</button></form>
              </li>
            @endforeach
          </ul>
        @endforeach
        <form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}" class="pt-row" style="margin-top:14px">@csrf<input type="hidden" name="do" value="task">
          <label class="field" style="flex:2"><span>Add your own</span><input name="text" required maxlength="150" placeholder="e.g. Write our vows"></label>
          <label class="field"><span>When</span><select name="when">@foreach (WeddingPlan::WHEN as $w => $wl)<option value="{{ $w }}" @selected($w === 1)>{{ $wl }}</option>@endforeach</select></label>
          <button class="btn pt-btn">Add</button>
        </form>
        @if (! empty($plan['hidden']))<form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}" style="margin-top:10px">@csrf<input type="hidden" name="do" value="unhide"><button class="linkbtn">Bring back the {{ count($plan['hidden']) }} you removed</button></form>@endif
      </section>
    @endif

    @if ($tab === 'budget')
      @php $b = WeddingPlan::budget($f); $left = $b['budget'] - $b['cost']; $byG = collect($b['lines'])->groupBy('group'); @endphp
      <section class="pt-card">
        <div class="pt-row" style="justify-content:space-between"><h2>Your budget</h2><a class="btn btn-ghost" href="{{ route('public.proposal.download', [$r, $f->token, 'budget']) }}">Download</a></div>
        <div class="pt-money">
          <div><small>Budget</small><b>{{ $b['budget'] ? $mo($b['budget']) : 'Not set' }}</b></div>
          <div><small>Total cost</small><b>{{ $mo($b['cost']) }}</b></div>
          <div><small>Paid</small><b>{{ $mo($b['paid']) }}{{ $b['cost'] ? ' (' . round($b['paid'] / $b['cost'] * 100) . '%)' : '' }}</b></div>
          <div class="{{ $b['budget'] && $left < 0 ? 'over' : '' }}"><small>{{ $b['budget'] && $left < 0 ? 'Over budget' : 'Left to pay' }}</small><b>{{ $b['budget'] && $left < 0 ? $mo(-$left) : $mo($b['cost'] - $b['paid']) }}</b></div>
        </div>
        @if ($b['budget'])<p class="pt-progress {{ $left < 0 ? 'over' : '' }}"><span style="width:{{ min(100, round($b['cost'] / max(1, $b['budget']) * 100)) }}%"></span></p>@endif
        <form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}" class="pt-row" style="margin-top:10px">@csrf<input type="hidden" name="do" value="budget">
          <label class="field"><span>Our total budget</span><input name="budget" inputmode="decimal" value="{{ $num($b['budget']) }}" placeholder="e.g. 20000"></label><button class="btn btn-ghost">Update</button>
        </form>
      </section>
      <div class="pt-groups">
        @foreach (WeddingPlan::GROUPS as $gk => [$gl, $gc, $gcats])
          @php $rows = $byG[$gk] ?? collect(); @endphp
          <div class="pt-grp">
            <div class="pt-grp-h" style="background:{{ $gc }}"><span>{{ $gl }}</span><span>{{ $mo($rows->sum('cost')) }}</span></div>
            <div class="pt-grp-b">
              @forelse ($rows as $l)
                <details class="pt-exp">
                  <summary><span>{{ $l['name'] ?: (WeddingPlan::CATEGORIES[$l['cat']] ?? '') }} <small class="muted">{{ WeddingPlan::CATEGORIES[$l['cat']] ?? '' }}</small></span>@unless ($l['venue'])<span class="pt-link">Edit</span>@endunless</summary>
                  @if ($l['venue'])<p class="muted" style="font-size:13px;margin:6px 0 0">Your booking with us. It updates by itself as you pay. <a href="{{ $base('pay') }}">See payments</a></p>
                  @else @include('public.partials.portal-supplier', ['su' => $l['row'], 'back' => 'budget']) @endif
                </details>
                <div class="pt-exp-n" style="padding:0 12px"><span><small>Cost</small>{{ $mo($l['cost']) }}</span><span><small>Paid</small>{{ $mo($l['paid']) }}</span><span><small>Left</small>{{ $mo(max(0, $l['cost'] - $l['paid'])) }}</span></div>
              @empty
                <p class="muted" style="text-align:center;font-size:13px">Nothing here yet.</p>
              @endforelse
            </div>
            <div class="pt-grp-f">
              <div class="pt-exp-n"><span><small>Total cost</small>{{ $mo($rows->sum('cost')) }}</span><span><small>Paid</small>{{ $mo($rows->sum('paid')) }}</span><span><small>Left</small>{{ $mo(max(0, $rows->sum('cost') - $rows->sum('paid'))) }}</span></div>
              <details><summary class="btn pt-btn" style="display:block;text-align:center;list-style:none">Add a cost</summary>
                @include('public.partials.portal-supplier', ['su' => ['id' => '', 'cat' => $gcats[0], 'name' => '', 'status' => 'booked', 'contact' => '', 'cost' => 0, 'paid' => 0, 'notes' => ''], 'back' => 'budget', 'only' => $gcats])
              </details>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($tab === 'suppliers')
      @php $mine = collect($plan['suppliers'])->sortBy(fn ($s) => array_search($s['cat'] ?? 'other', array_keys(WeddingPlan::CATEGORIES))); $recs = collect((array) ($r->setting('wedding_suppliers') ?: []))->groupBy('cat'); @endphp
      <div class="pt-grid">
        <section class="pt-card">
          <h2>Your suppliers</h2>
          @forelse ($mine as $su)
            <details class="pt-sup">
              <summary><span class="pt-cat">{{ WeddingPlan::CATEGORIES[$su['cat']] ?? '' }}</span><b>{{ $su['name'] }}</b><span class="pt-st st-{{ $su['status'] }}">{{ WeddingPlan::STATUSES[$su['status']] ?? '' }}</span>@if ($su['cost'])<span class="num">{{ $mo($su['cost']) }}</span>@endif</summary>
              @include('public.partials.portal-supplier', ['su' => $su])
              <form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}">@csrf<input type="hidden" name="do" value="unsupplier"><input type="hidden" name="id" value="{{ $su['id'] }}"><button class="linkbtn danger" onclick="return confirm('Remove {{ addslashes($su['name']) }}?')">Remove</button></form>
            </details>
          @empty
            <p class="muted">None yet. Add each supplier as you find them. Mark them booked and your checklist ticks itself.</p>
          @endforelse
          <h3 id="add">Add a supplier</h3>
          @include('public.partials.portal-supplier', ['su' => ['id' => '', 'cat' => request('cat', 'photo'), 'name' => request('name', ''), 'status' => 'looking', 'contact' => request('contact', ''), 'cost' => 0, 'paid' => 0, 'notes' => '']])
        </section>
        <section class="pt-card">
          <h2>Recommended by {{ $r->name }}</h2>
          @forelse ($recs as $cat => $list)
            <h3 class="pt-when-h">{{ WeddingPlan::CATEGORIES[$cat] ?? 'Other' }}</h3>
            @foreach ($list as $rs)
              <div class="pt-rec">
                <b>{{ $rs['name'] }}</b>@if ($rs['note'])<small>{{ $rs['note'] }}</small>@endif
                <span class="muted">@if ($rs['phone']){{ $rs['phone'] }}@endif @if ($rs['email']) · <a href="mailto:{{ $rs['email'] }}">{{ $rs['email'] }}</a>@endif @if ($rs['url']) · <a href="{{ $rs['url'] }}" target="_blank" rel="noopener nofollow">Website</a>@endif</span>
                <a class="pt-link" href="{{ route('public.proposal', [$r, $f->token, 'tab' => 'suppliers', 'cat' => $cat, 'name' => $rs['name'], 'contact' => trim(($rs['phone'] ?? '') . ' ' . ($rs['email'] ?? ''))]) }}#add">Add to my suppliers</a>
              </div>
            @endforeach
          @empty
            <p class="muted">{{ $r->name }} hasn’t listed any yet. Ask us for our favourites.</p>
          @endforelse
        </section>
      </div>
    @endif

    @if ($tab === 'website')
      @php
        $st = (array) ($plan['site'] ?? []); $pg = in_array(request('page'), ['welcome', 'reply', 'contact'], true) ? request('page') : 'welcome';
        $theme = $st['theme'] ?? 'coast'; $url = $f->site_slug ? route('public.wedsite', $f->site_slug) : null;
      @endphp
      <div class="ws-edit">
        <form class="ws-panel" method="post" action="{{ route('public.proposal.site', [$r, $f->token]) }}" enctype="multipart/form-data" id="ws-form">@csrf
          <h2>Website</h2>
          <label class="field"><span>Edit page</span>
            <select name="page" onchange="document.querySelectorAll('[data-wspage]').forEach(function (x) { x.hidden = x.dataset.wspage !== this.value; }, this)">
              <option value="welcome" @selected($pg === 'welcome')>Welcome</option><option value="reply" @selected($pg === 'reply')>Will you be there?</option><option value="contact" @selected($pg === 'contact')>Contact</option>
            </select></label>
          <label class="field"><span>Your website address</span>
            <div class="ws-url"><small>{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}/w/</small><input name="slug" required maxlength="60" value="{{ old('slug', $f->site_slug) }}" pattern="[a-z0-9]+(-[a-z0-9]+)*"></div></label>
          <p class="ws-status {{ ! empty($st['published']) ? 'live' : '' }}">{{ ! empty($st['published']) ? 'Published: anyone with the link can see it.' : 'Not published: only you can see it.' }}</p>
          <div class="ws-actions">
            <button class="btn pt-btn btn-sm" name="publish" value="{{ ! empty($st['published']) ? '0' : '1' }}">{{ ! empty($st['published']) ? 'Unpublish' : 'Publish website' }}</button>
            <button type="button" class="btn pt-btn btn-sm" onclick="document.getElementById('ws-themes').hidden = !document.getElementById('ws-themes').hidden">Change theme</button>
            @if ($url && ! empty($st['published']))<button type="button" class="btn btn-ghost btn-sm" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $url }}'); this.textContent = 'Link copied'">Copy link</button>@endif
          </div>
          <div id="ws-themes" class="ws-themes" hidden>
            @foreach (\App\Support\WeddingPlan::THEMES as $tk => [$tn, $tc, $tb])
              <label class="ws-theme"><input type="radio" name="theme" value="{{ $tk }}" @checked($theme === $tk)><span style="background:{{ $tb }}"><i style="background:{{ $tc }}"></i></span><small>{{ $tn }}</small></label>
            @endforeach
            <label class="field" style="grid-column:1/-1;margin:4px 0 0"><span>Lettering</span><select name="font"><option value="serif" @selected(($st['font'] ?? 'serif') === 'serif')>Classic serif</option><option value="sans" @selected(($st['font'] ?? '') === 'sans')>Clean and modern</option></select></label>
          </div>
          <hr>
          <h3>Page content</h3>
          <label class="field"><span>Your names</span><input name="names" required maxlength="120" value="{{ old('names', $st['names'] ?? $f->client_name) }}" placeholder="e.g. Hannah & Tom"></label>
          <div data-wspage="welcome" @if ($pg !== 'welcome') hidden @endif>
            <label class="field"><span>Photo <small>(wide, about 1440 × 500)</small></span>
              <img src="{{ ! empty($st['photo']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($st['photo']) : asset('assets/wedding/sample-roses.jpg') }}" alt="" class="ws-thumb">
              @if (empty($st['photo']))<small class="muted">This is our sample photo. Choose your own to replace it.</small>@endif
              @if (! empty($st['photo']))<label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove the photo</label>@endif<input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></label>
            <label class="field"><span>Heading</span><input name="title" required maxlength="120" value="{{ old('title', $st['title'] ?? 'Welcome to our wedding') }}"></label>
            <label class="field"><span>Your message</span><textarea name="text" rows="9" maxlength="5000" placeholder="We’re getting married, and we’d love you to be there…">{{ old('text', $st['text'] ?? '') }}</textarea></label>
          </div>
          <div data-wspage="reply" @if ($pg !== 'reply') hidden @endif>
            <label class="check"><input type="checkbox" name="replies" value="1" @checked($st['replies'] ?? true)> Guests can reply on the website</label>
            <label class="field"><span>Ask them to reply by</span><input type="date" name="reply_by" value="{{ $st['reply_by'] ?? '' }}"></label>
            <label class="field"><span>A few words above the form</span><textarea name="reply_text" rows="4" maxlength="2000" placeholder="Please let us know by…">{{ $st['reply_text'] ?? '' }}</textarea></label>
            <p class="muted" style="font-size:13px">Replies, menu choices and dietary needs go straight into your <a href="{{ $base('guests') }}">guest list</a>. Menu choices come from {{ $r->name }}.</p>
          </div>
          <div data-wspage="contact" @if ($pg !== 'contact') hidden @endif>
            <label class="field"><span>How guests reach you</span><textarea name="contact" rows="5" maxlength="1000" placeholder="Hannah: 07…&#10;Tom: …">{{ old('contact', $st['contact'] ?? '') }}</textarea></label>
          </div>
          @if (! isset($st['replies']))<input type="hidden" name="replies" value="1">@endif
          <button class="btn pt-btn" style="width:100%;margin-top:6px">Save changes</button>
          @if (! empty($st['notes']))<h3>Messages from guests</h3><div class="ws-notes">{{ $st['notes'] }}</div>@endif
        </form>
        <div class="ws-preview">
          @if ($url)
            <a class="ws-rsvps" href="{{ $base('guests') }}">View replies</a>
            <iframe src="{{ $url }}?preview={{ $f->token }}#{{ $pg === 'welcome' ? 'welcome' : $pg }}" title="Your wedding website" loading="lazy"></iframe>
          @endif
        </div>
      </div>
    @endif

    @if ($tab === 'messages')
      <section class="pt-card pt-chat">
        <h2>Messages with {{ $r->name }}</h2>
        <div class="pt-thread">
          @forelse ($thread?->messages ?? [] as $m)
            <div class="pt-msg {{ $m->from === 'guest' ? 'me' : 'them' }}"><p>{{ $m->body }}</p><small>{{ $m->from === 'guest' ? 'You' : $r->name }} · {{ $fd($r->wallTime($m->created_at), 'j M, H:i') }}</small></div>
          @empty
            <p class="muted">Ask us anything: timings, menus, suppliers, the little details. We’ll email you when we reply.</p>
          @endforelse
        </div>
        <form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}">@csrf<input type="hidden" name="do" value="message">
          <label class="field"><span>Your message</span><textarea name="body" rows="3" required maxlength="4000"></textarea></label>
          <button class="btn pt-btn">Send</button>
        </form>
      </section>
    @endif
  </main>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
