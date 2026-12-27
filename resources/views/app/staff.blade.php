@extends('layouts.app')
@section('title', __('Staff'))
@section('heading', __('Staff'))
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.rota', $r) }}">{{ __('Rota') }}</a> <a class="btn btn-ghost" href="{{ route('app.till.staff', $r) }}">{{ __('Till PINs') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">{{ __('Everyone who works here:v1 with their contact details, when they can work and their time off. Only managers can see this page. Till PINs are set in Till → Staff.', ['v1' => (count($areas) > 4 ? ', in the restaurant, hotel and spa,' : '')]) }}@if ($r->allows('leisure')) {{ __('Anyone who takes bookings (therapists, golf pros, coaches) gets a column in their department’s calendar.') }}@endif</p>
<nav class="tabs desk-tabs" style="margin-bottom:12px"><a href="{{ route('app.staff', $r) }}" class="{{ $area ? '' : 'on' }}">{{ __('Everyone') }} <span class="tabcount">{{ $all->where('active', true)->count() }}</span></a>@foreach ($areas as $k => $label)@php $n = $all->where('active', true)->where('area', $k)->count(); @endphp<a href="{{ route('app.staff', [$r, 'area' => $k]) }}" class="{{ $area === $k ? 'on' : '' }}">{{ $label }} <span class="tabcount">{{ $n }}</span></a>@endforeach</nav>
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Job') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Coming up') }}</th></tr></thead>
      @php $lastArea = false; @endphp
      @forelse ($staff->sortBy(fn ($p) => [! $p->active, array_search($p->area, array_keys(\App\Models\PosStaff::AREAS)) === false ? 99 : array_search($p->area, array_keys(\App\Models\PosStaff::AREAS)), strtolower($p->name)])->values() as $p)
        @if (! $area && $p->active && $p->area !== $lastArea)@php $lastArea = $p->area; @endphp<tr class="staff-group"><td colspan="4">{{ \App\Models\PosStaff::AREAS[$p->area] ?? __('No department yet') }}</td></tr>@endif
        <tr style="{{ $p->active ? '' : 'opacity:.55' }}">
          <td><a href="{{ route('app.staff.show', [$r, $p]) }}"><b>{{ $p->name }}</b></a>@unless ($p->active)<small class="muted"> {{ __('· left') }}</small>@endunless<div class="muted" style="font-size:12.5px">{{ $p->till ? 'Uses the till' . ($p->role === 'manager' ? ' (manager)' : '') : __('Rota only') }}{{ $p->in_tips ? __(' · shares tips') : '' }}@if ($p->isTherapist()) · <span class="staff-spa">{{ __('In the calendar') }}</span>@endif</div></td>
          <td>{{ $p->job ?: '–' }}</td>
          <td>{{ $p->phone ?: '–' }}</td>
          <td style="font-size:13px">@foreach ($off[$p->id] ?? [] as $a){{ $a->label() }} {{ $a->date_from->format(\App\Support\Region::fmt('j M')) }}{{ $a->date_to->ne($a->date_from) ? '–' . $a->date_to->format(\App\Support\Region::fmt('j M')) : '' }}@if (! $loop->last)<br>@endif @endforeach</td>
        </tr>
      @empty
        <tr><td colspan="4" class="muted">{{ $area ? 'Nobody in ' . \App\Models\PosStaff::AREAS[$area] . ' yet.' : __('Nobody yet. Add your team on the right.') }}</td></tr>
      @endforelse
    </table>
  </div>
  <form class="card" method="post" action="{{ route('app.staff.store', $r) }}">@csrf
    <h2>{{ __('Add someone') }}</h2>
    <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="60" required></label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Department') }}</span><select name="area" data-area><option value="">{{ __('Choose…') }}</option>@foreach ($areas as $k => $label)<option value="{{ $k }}" @selected($area === $k)>{{ $label }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Job') }}</span><input name="job" maxlength="40" placeholder="{{ __('e.g. Chef, Receptionist, Therapist') }}" list="jobs"></label>
    </div>
    <label class="field"><span>{{ __('Start date') }}</span><input type="date" name="start_date"></label>
    @include('app.staff-jobs')
    <div class="grid-2">
      <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" maxlength="40"></label>
      <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" maxlength="190"></label>
    </div>
    <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="in_tips" value="1" checked> {{ __('Shares in tips and service charge') }}</label>
    @if ($r->allows('leisure'))<label class="switch" style="margin-bottom:12px;display:flex"><input type="checkbox" name="therapist" value="1" data-ther @checked(array_key_exists((string) $area, \App\Support\Leisure::AREAS))> {{ __('Takes bookings in the calendar') }} <small class="muted">{{ __('(spa treatments, golf lessons, coaching…: gets a column in their department’s calendar)') }}</small></label>@endif
    <script>(function () { var a = document.querySelector('[data-area]'), t = document.querySelector('[data-ther]'); if (a && t) { a.addEventListener('change', function () { t.checked = ['spa', 'golf', 'tennis', 'archery', 'club', 'activities'].indexOf(a.value) > -1; }); } })();</script>
    <button class="btn btn-primary">{{ __('Add') }}</button>
  </form>
</div>
@endsection
