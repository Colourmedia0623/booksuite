@extends('layouts.app')
@section('title', request('for') === 'wedding' ? 'Packages, add-ons & payments' : 'Rooms, menus & equipment')
@section('heading', request('for') === 'wedding' ? 'Packages, add-ons & payments' : 'Rooms, menus & equipment')
@php $r = $restaurant; $wd = $r->allows('weddings'); $cf = $r->allows('functions');
  $legacy = [['label' => __('Deposit'), 'type' => 'percent', 'value' => (int) ($r->setting('functions_deposit') ?? 25), 'when' => 'booking', 'days' => 0], ['label' => __('Balance'), 'type' => 'rest', 'value' => 0, 'when' => 'before', 'days' => (int) ($r->setting('functions_balance_days') ?? 28)]];
  $weddingStart = [['label' => __('Deposit to secure the date'), 'type' => 'fixed', 'value' => 1000, 'when' => 'booking', 'days' => 0], ['label' => __('Second payment'), 'type' => 'percent', 'value' => 50, 'when' => 'before', 'days' => 180], ['label' => __('Final balance'), 'type' => 'rest', 'value' => 0, 'when' => 'before', 'days' => 42]];
  $sched = (array) ($r->setting('functions_schedules') ?: []); $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $num = fn ($p) => $p ? number_format($p / 100, 2, '.', '') : ''; $byKind = $extras->groupBy('kind'); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.functions', $r) }}">{{ __('← Functions') }}</a>@endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<nav class="tabs desk-tabs" style="margin:0 0 14px"><a href="#rooms">{{ __('Rooms') }}</a><a href="#extras">{{ __('Meals, drinks & add-ons') }}</a><a href="#packages">{{ __('Packages') }}</a><a href="#schedule">{{ __('Payment schedules') }}</a>@if ($wd)<a href="#suppliers">{{ __('Recommended suppliers') }}</a>@endif<a href="#terms">{{ __('Terms, reminders:v1', ['v1' => ($wd ? ' & colours' : '')]) }}</a></nav>

<section id="rooms">
  <h2 class="fn-h">{{ __('Function rooms') }}</h2>
  <p class="muted" style="margin-top:-6px">{{ __('How many each room holds in each layout, and the hire price. Leave a layout blank if the room can’t be set that way.') }}</p>
  @foreach ($spaces->push(null) as $s)
    <details class="card fn-set" @if (! $s && $spaces->count() === 1) open @endif>
      <summary>@if ($s)<b>{{ $s->name }}</b> <span class="muted">{{ __(':v1 · day :v2', ['v1' => ($s->layoutsText() ?: 'No layouts yet'), 'v2' => ($mo($s->day_pence))]) }}</span>@if (! $s->active) <span class="badge">{{ __('Hidden') }}</span>@endif @else<b>{{ __('+ Add a room') }}</b>@endif</summary>
      <form method="post" action="{{ route('app.functions.space', [$r, $s]) }}">@csrf
        <div class="grid-2">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ $s?->name }}" required maxlength="100" placeholder="{{ __('e.g. Skiddaw Suite') }}"></label>
          <label class="field"><span>{{ __('Order') }}</span><input type="number" name="sort" value="{{ $s?->sort ?? 0 }}" min="0" max="999"></label>
        </div>
        <label class="field"><span>{{ __('Description') }} <small>{{ __('(shown on proposals)') }}</small></span><textarea name="description" rows="2" maxlength="2000">{{ $s?->description }}</textarea></label>
        <div class="fn-layouts">@foreach (\App\Models\FunctionSpace::LAYOUTS as $k => $l)<label class="field"><span>{{ $l }}</span><input type="number" name="layouts[{{ $k }}]" min="0" max="10000" value="{{ $s?->layouts[$k] ?? '' }}"></label>@endforeach</div>
        <div class="grid-3">
          <label class="field"><span>{{ __('Width, metres') }} <small>{{ __('(for the floor plan)') }}</small></span><input name="width_m" type="number" step="0.5" min="2" max="200" value="{{ $s?->width_m }}"></label>
          <label class="field"><span>{{ __('Length, metres') }}</span><input name="length_m" type="number" step="0.5" min="2" max="200" value="{{ $s?->length_m }}"></label>
          <label class="field"><span>{{ __('Usual minimum spend') }} <small>{{ __('(optional)') }}</small></span><input name="min_spend" inputmode="decimal" value="{{ $num($s?->min_spend_pence) }}"></label>
        </div>
        <div class="grid-3">
          <label class="field"><span>{{ __('Full day hire') }}</span><input name="day" inputmode="decimal" value="{{ $num($s?->day_pence) }}"></label>
          <label class="field"><span>{{ __('Half day hire') }}</span><input name="half" inputmode="decimal" value="{{ $num($s?->half_day_pence) }}"></label>
          <label class="field"><span>{{ __('Evening hire') }}</span><input name="evening" inputmode="decimal" value="{{ $num($s?->evening_pence) }}"></label>
        </div>
        <label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($s?->active ?? true)> {{ __('In use') }}</label>
        <div class="row" style="gap:8px;margin-top:10px"><button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
          @if ($s)<button class="btn btn-ghost btn-sm danger" name="do" value="delete" formnovalidate onclick="return confirm('Remove {{ $s->name }}?')">{{ __('Remove') }}</button>@endif</div>
      </form>
    </details>
  @endforeach
</section>

<section id="extras">
  <h2 class="fn-h">{{ __('Meals, breaks, drinks & equipment') }}</h2>
  <p class="muted" style="margin-top:-6px">{{ __('Everything you can add to an event. Per-person items are counted for every guest; equipment is usually each, or by the day. Tick') }} <b>{{ __('Add-on') }}</b> {{ __('for extras clients can choose themselves in their portal, such as a late bar, chair covers or an evening buffet: their payments update straight away.') }}</p>
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>{{ __('What') }}</th><th>{{ __('Usual time') }}</th><th class="num">{{ __('Price') }}</th><th>{{ __('Charged') }}</th><th>{{ __('VAT') }}</th><th></th></tr></thead>
      @foreach (\App\Models\FunctionExtra::KINDS as $k => $l)
        <tr class="fn-kindrow"><td colspan="6">{{ $l }}</td></tr>
        @foreach ($byKind[$k] ?? [] as $x)
          <tr>
            <td colspan="6" style="padding:0">
              <form method="post" action="{{ route('app.functions.extra', [$r, $x]) }}" class="fn-xrow">@csrf<input type="hidden" name="kind" value="{{ $k }}">
                <span class="fn-xn"><input name="name" value="{{ $x->name }}" required maxlength="120"><input name="description" value="{{ $x->description }}" maxlength="500" placeholder="{{ __('What’s included') }}"></span>
                <input type="time" name="time" value="{{ $x->time }}">
                <input name="price" inputmode="decimal" value="{{ number_format($x->price_pence / 100, 2, '.', '') }}" class="fn-pr">
                <select name="unit">@foreach (\App\Models\FunctionExtra::UNITS as $u => $ul)<option value="{{ $u }}" @selected($x->unit === $u)>{{ $ul }}</option>@endforeach</select>
                <select name="vat_rate">@foreach (\App\Support\Region::of($r)['rates'] as $v => $vl)<option value="{{ $v }}" @selected((float) $x->vat_rate == (float) $v)>{{ $v }}%</option>@endforeach</select>
                <label class="fn-addon" title="{{ __('Clients can add it themselves in their portal') }}"><input type="checkbox" name="addon" value="1" @checked($x->addon)> {{ __('Add-on') }}</label>
                @if ($wd && $cf)<select name="for" class="fn-for" title="{{ __('Offered for') }}"><option value="all" @selected(! $x->for_types)>{{ __('Every event') }}</option><option value="wedding" @selected($x->for_types === 'wedding')>{{ __('Weddings') }}</option><option value="other" @selected($x->for_types && $x->for_types !== 'wedding')>{{ __('Not weddings') }}</option></select>@endif
                <span class="row" style="gap:4px"><input type="hidden" name="active" value="{{ $x->active ? 1 : 0 }}"><button class="btn btn-ghost btn-sm">{{ __('Save') }}</button><button class="fn-x" name="do" value="delete" formnovalidate title="{{ __('Remove') }}">×</button></span>
              </form>
            </td>
          </tr>
        @endforeach
      @endforeach
    </table>
  </div>
  <form class="card fn-xrow fn-xnew" method="post" action="{{ route('app.functions.extra', $r) }}">@csrf
    <select name="kind">@foreach (\App\Models\FunctionExtra::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    <span class="fn-xn"><input name="name" required maxlength="120" placeholder="{{ __('e.g. Morning coffee and pastries, Projector and screen') }}"><input name="description" maxlength="500" placeholder="{{ __('What’s included (optional)') }}"></span>
    <input type="time" name="time" title="{{ __('Usual time') }}">
    <input name="price" inputmode="decimal" required placeholder="{{ __('Price') }}" class="fn-pr">
    <select name="unit">@foreach (\App\Models\FunctionExtra::UNITS as $u => $ul)<option value="{{ $u }}">{{ $ul }}</option>@endforeach</select>
    <select name="vat_rate">@foreach (\App\Support\Region::of($r)['rates'] as $v => $vl)<option value="{{ $v }}" @selected((string) $v === (string) \App\Support\Region::of($r)['rate'] || (float) $v === 20.0)>{{ $v }}%</option>@endforeach</select>
    <label class="fn-addon"><input type="checkbox" name="addon" value="1"> {{ __('Add-on') }}</label>
    @if ($wd && $cf)<select name="for" class="fn-for"><option value="all">{{ __('Every event') }}</option><option value="wedding" @selected(request('for') === 'wedding')>{{ __('Weddings') }}</option><option value="other">{{ __('Not weddings') }}</option></select>@endif
    <button class="btn btn-primary btn-sm">{{ __('Add') }}</button>
  </form>
</section>

<section id="packages">
  <h2 class="fn-h">{{ __('Packages') }}</h2>
  <p class="muted" style="margin-top:-6px">{{ __('Ready-made sets, such as a day delegate rate or a wedding package. Give it one price a head, or leave that blank to charge each item at its own price.') }}</p>
  @foreach ($packages->push(null) as $p)
    <details class="card fn-set">
      <summary>@if ($p)<b>{{ $p->name }}</b> <span class="muted">{{ __(':v1 · :v2 · :v3 items', ['v1' => (\App\Models\FunctionBooking::TYPES[$p->type] ?? ''), 'v2' => ($p->per_person_pence ? $mo($p->per_person_pence) . ' a head' : 'items at their own prices'), 'v3' => (count((array) $p->items))]) }}</span>@else<b>{{ __('+ Add a package') }}</b>@endif</summary>
      <form method="post" action="{{ route('app.functions.package', [$r, $p]) }}">@csrf
        <div class="grid-3">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" value="{{ $p?->name }}" required maxlength="120" placeholder="{{ __('e.g. Day delegate rate') }}"></label>
          <label class="field"><span>{{ __('For') }}</span><select name="type">@foreach (\App\Models\FunctionBooking::TYPES as $k => $l)<option value="{{ $k }}" @selected(($p?->type ?? 'conference') === $k)>{{ $l }}</option>@endforeach</select></label>
          <label class="field"><span>{{ __('Price a head') }} <small>{{ __('(optional)') }}</small></span><input name="per_person" inputmode="decimal" value="{{ $num($p?->per_person_pence) }}"></label>
        </div>
        <label class="field"><span>{{ __('Description') }}</span><textarea name="description" rows="2" maxlength="2000">{{ $p?->description }}</textarea></label>
        @php $in = collect((array) $p?->items)->pluck('extra_id')->all(); @endphp
        <div class="fn-pick">@foreach ($extras->where('active', true) as $x)<label class="check"><input type="checkbox" name="extras[]" value="{{ $x->id }}" @checked(in_array($x->id, $in))> {{ $x->name }} <small class="muted">{{ $mo($x->price_pence) }}</small></label>@endforeach</div>
        <label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($p?->active ?? true)> {{ __('Offer it') }}</label>
        <div class="row" style="gap:8px;margin-top:10px"><button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
          @if ($p)<button class="btn btn-ghost btn-sm danger" name="do" value="delete" formnovalidate onclick="return confirm('Remove {{ $p->name }}?')">{{ __('Remove') }}</button>@endif</div>
      </form>
    </details>
  @endforeach
</section>


<section id="schedule">
  <h2 class="fn-h">{{ __('Payment schedules') }}</h2>
  <p class="muted" style="margin-top:-6px">{{ __('How clients pay, made automatically when you send a proposal. Each payment is a percentage of the total or a fixed amount; the last one is always whatever’s left. Clients can also pay any amount early, and what they pay comes off the next payment.') }}</p>
  @foreach (array_filter(['wedding' => $wd ? 'Weddings' : null, 'default' => $cf ? ($wd ? 'Conferences, parties and everything else' : 'Every event') : null]) as $sk => $sl)
    @php $rows = $sched[$sk] ?? ($sk === 'wedding' ? $weddingStart : $legacy); @endphp
    <form class="card" method="post" action="{{ route('app.functions.schedule', $r) }}">@csrf
      <h3 style="margin-top:0">{{ $sl }} @if (! isset($sched[$sk]))<small class="muted">{{ __('(a suggestion: save to use it)') }}</small>@endif</h3>
      <table class="fn-sched">
        <thead><tr><th>{{ __('Payment') }}</th><th>{{ __('Amount') }}</th><th></th><th>{{ __('Due') }}</th><th></th></tr></thead>
        @foreach (array_merge($rows, [['label' => '', 'type' => 'percent', 'value' => '', 'when' => 'before', 'days' => '']]) as $n => $row)
          <tr>
            <td><input name="rows_{{ $sk }}[{{ $n }}][label]" value="{{ $row['label'] }}" maxlength="60" placeholder="{{ $loop->last ? 'Add another payment' : '' }}"></td>
            <td><select name="rows_{{ $sk }}[{{ $n }}][type]"><option value="percent" @selected($row['type'] === 'percent')>{{ __('% of the total') }}</option><option value="fixed" @selected($row['type'] === 'fixed')>{{ __('Fixed amount') }}</option><option value="rest" @selected($row['type'] === 'rest')>{{ __('What’s left') }}</option></select></td>
            <td><input name="rows_{{ $sk }}[{{ $n }}][value]" value="{{ $row['type'] === 'rest' ? '' : $row['value'] }}" inputmode="decimal" style="width:90px"></td>
            <td><select name="rows_{{ $sk }}[{{ $n }}][when]"><option value="booking" @selected($row['when'] === 'booking')>{{ __('When they accept') }}</option><option value="after" @selected($row['when'] === 'after')>{{ __('Days after booking') }}</option><option value="before" @selected($row['when'] === 'before')>{{ __('Days before the event') }}</option></select></td>
            <td><input name="rows_{{ $sk }}[{{ $n }}][days]" type="number" min="0" max="1100" value="{{ $row['days'] }}" style="width:80px" title="{{ __('Days') }}"></td>
          </tr>
        @endforeach
      </table>
      <p class="muted" style="font-size:12.5px">{{ __('To remove a payment, clear its name.') }}</p>
      <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
    </form>
  @endforeach
</section>

@if ($wd)
<section id="suppliers">
  <h2 class="fn-h">{{ __('Recommended suppliers') }}</h2>
  <p class="muted" style="margin-top:-6px">{{ __('Florists, photographers, bands and others you trust. Couples see them in their portal, by category, and can add them to their own supplier list.') }}</p>
  <form class="card" method="post" action="{{ route('app.functions.schedule', $r) }}">@csrf
    <table class="fn-sched">
      <thead><tr><th>{{ __('Category') }}</th><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Email') }}</th><th>{{ __('Website') }}</th><th>{{ __('Note') }}</th></tr></thead>
      @foreach (array_merge((array) ($r->setting('wedding_suppliers') ?: []), array_fill(0, 3, [])) as $n => $su)
        <tr>
          <td><select name="suppliers[{{ $n }}][cat]">@foreach (\App\Support\WeddingPlan::CATEGORIES as $ck => $cl)@if ($ck !== 'venue')<option value="{{ $ck }}" @selected(($su['cat'] ?? 'photo') === $ck)>{{ $cl }}</option>@endif @endforeach</select></td>
          <td><input name="suppliers[{{ $n }}][name]" value="{{ $su['name'] ?? '' }}" maxlength="100"></td>
          <td><input name="suppliers[{{ $n }}][phone]" value="{{ $su['phone'] ?? '' }}" maxlength="40" style="width:120px"></td>
          <td><input name="suppliers[{{ $n }}][email]" value="{{ $su['email'] ?? '' }}" maxlength="190"></td>
          <td><input name="suppliers[{{ $n }}][url]" value="{{ $su['url'] ?? '' }}" maxlength="300" placeholder="{{ __('https://') }}"></td>
          <td><input name="suppliers[{{ $n }}][note]" value="{{ $su['note'] ?? '' }}" maxlength="300" placeholder="{{ __('e.g. 10% off for our couples') }}"></td>
        </tr>
      @endforeach
    </table>
    <p class="muted" style="font-size:12.5px">{{ __('Save to get three more empty rows. To remove one, clear its name.') }}</p>
    <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
  </form>
</section>
@endif
<section id="terms">
  <h2 class="fn-h">{{ __('Terms, reminders:v1', ['v1' => ($wd ? ' and colours' : '')]) }}</h2>
  <form class="card" method="post" action="{{ route('app.functions.settings', $r) }}">@csrf
    <label class="field"><span>{{ __('Terms the client agrees to') }} <small>{{ __('(shown on every proposal)') }}</small></span><textarea name="terms" rows="5" maxlength="5000" placeholder="{{ __('Cancellation charges, final numbers deadline, what the deposit covers…') }}">{{ $r->setting('functions_terms') }}</textarea></label>
    @if ($wd)<label class="field"><span>{{ __('Wedding terms') }} <small>{{ __('(used instead for weddings, if you fill it in)') }}</small></span><textarea name="wedding_terms" rows="5" maxlength="5000">{{ $r->setting('wedding_terms') }}</textarea></label>@endif
    <div class="grid-2">
      <label class="field"><span>{{ __('Clients stop changing guests, seating and add-ons this many days before') }}</span><input type="number" name="lock_days" min="0" max="120" value="{{ $r->setting('functions_lock_days') ?? 7 }}"></label>
    </div>
    <label class="check"><input type="checkbox" name="reminders" value="1" @checked($r->setting('functions_reminders') !== false)> {{ __('Email clients a week before each payment is due, on the day, and if it’s late') }}</label>
    <label class="check"><input type="checkbox" name="spread" value="1" @checked($r->setting('functions_spread') !== false)> {{ __('Let clients spread what’s left into monthly payments') }}</label>
    @if ($wd)
      <h3>{{ __('Wedding menu') }}</h3>
      <label class="field"><span>{{ __('The menu couples and guests choose from') }} <small>{{ __('(sections become courses; you can change it for any wedding)') }}</small></span>
        <select name="wedding_menu_id"><option value="">{{ __('None yet') }}</option>@foreach ($r->menus as $vm)<option value="{{ $vm->id }}" @selected((int) $r->setting('wedding_menu_id') === $vm->id)>{{ $vm->name }}</option>@endforeach</select></label>
      <p class="muted" style="font-size:12.5px;margin-top:-6px">{{ __('Make a menu such as “Wedding breakfast” on your') }} <a href="{{ route('app.menu', $r) }}">{{ __('Menu') }}</a> {{ __('page, with a section for each course.') }}</p>
      @php $wc = $r->weddingColours(); @endphp
      <h3>{{ __('Wedding colours') }}</h3>
      <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('Used on your wedding enquiry page, couples’ portals and the Weddings pages here.') }}</p>
      <div class="row" style="gap:16px">
        <label class="field"><span>{{ __('Background') }}</span><input type="color" name="wedding_bg" value="{{ $wc['bg'] }}"></label>
        <label class="field"><span>{{ __('Buttons and headings') }}</span><input type="color" name="wedding_accent" value="{{ $wc['accent'] }}"></label>
        <div class="wd-swatch" style="background:{{ $wc['bg'] }}"><b style="color:{{ $wc['accent'] }}">{{ __('Your wedding') }}</b><span style="background:{{ $wc['accent'] }}">{{ __('Enquire') }}</span></div>
      </div>
    @endif
    <button class="btn btn-primary">{{ __('Save') }}</button>
  </form>
</section>

<section id="photos">
  <h2 class="fn-h">{{ __('Enquiry form photos') }}</h2>
  <form class="card" method="post" action="{{ route('app.functions.photos', $r) }}" enctype="multipart/form-data">@csrf
    <p class="muted" style="margin-top:0">{{ __('On your enquiry page the photo changes with what the guest is planning. Without one here, your main photo shows. Add a short video instead if you like: it plays silently on a loop in place of the photo.') }}</p>
    @php $gp = (array) ($r->setting('groups_photos') ?: []); $gv = (array) ($r->setting('groups_videos') ?: []); @endphp
    <div class="grid-3">
      @foreach (['dining' => 'A meal or party', 'conference' => 'Conference or meeting', 'wedding' => 'Wedding'] as $k => $l)
        <div class="field">
          <span>{{ $l }}</span>
          @if (! empty($gp[$k]))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($gp[$k]) }}" alt="" style="width:100%;max-width:280px;aspect-ratio:4/3;object-fit:cover;border-radius:10px;display:block;margin:6px 0">
            <label class="check"><input type="checkbox" name="remove_{{ $k }}" value="1"> {{ __('Remove') }}</label>@endif
          <input type="file" name="{{ $k }}" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif">
          <span style="margin-top:12px">{{ __('Video') }} <small class="muted">{{ __('(optional; MP4, WebM or MOV, under 40MB)') }}</small></span>
          @if (! empty($gv[$k]))<video src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($gv[$k]) }}" muted loop playsinline autoplay style="width:100%;max-width:280px;aspect-ratio:4/3;object-fit:cover;border-radius:10px;display:block;margin:6px 0"></video>
            <label class="check"><input type="checkbox" name="remove_video_{{ $k }}" value="1"> {{ __('Remove video') }}</label>@endif
          <input type="file" name="video_{{ $k }}" accept="video/mp4,video/webm,video/quicktime">
        </div>
      @endforeach
    </div>
    <button class="btn btn-primary">{{ __('Save photos and videos') }}</button>
  </form>
</section>
@endsection
