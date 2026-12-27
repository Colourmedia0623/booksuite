@extends('layouts.app')
@section('title', $p->name)
@section('heading', $p->name)
@php use App\Models\{PosStaff, StaffAbsence}; $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.staff', $r) }}">{{ __('← Staff') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" action="{{ route('app.staff.update', [$r, $p]) }}">@csrf
    <h2>{{ __('Details') }}</h2>
    <div class="grid-2">
      <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="60" value="{{ $p->name }}" required></label>
      <label class="field"><span>{{ __('Job') }}</span><input name="job" maxlength="40" value="{{ $p->job }}" list="jobs"></label>
    </div>
    <label class="field"><span>{{ __('Department') }}</span><select name="area"><option value="">{{ __('Choose…') }}</option>@foreach ($areas as $k => $label)<option value="{{ $k }}" @selected($p->area === $k)>{{ $label }}</option>@endforeach</select></label>
    @include('app.staff-jobs')
    <div class="grid-2">
      <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" maxlength="40" value="{{ $p->phone }}"></label>
      <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" maxlength="190" value="{{ $p->email }}"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Emergency contact') }}</span><input name="emergency_name" maxlength="120" value="{{ $p->emergency_name }}" placeholder="{{ __('Name and relationship') }}"></label>
      <label class="field"><span>{{ __('Their number') }}</span><input name="emergency_phone" type="tel" maxlength="40" value="{{ $p->emergency_phone }}"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Start date') }}</span><input type="date" name="start_date" value="{{ $p->start_date?->format('Y-m-d') }}"></label>
      <label class="field"><span>{{ __('Hourly rate (') }}@cur) <small>{{ __('for labour cost on the rota') }}</small></span><input type="number" step="0.01" min="0" name="hourly" value="{{ $p->hourly_pence !== null ? number_format($p->hourly_pence / 100, 2, '.', '') : '' }}"></label>
    </div>
    <label class="field"><span>{{ __('Notes') }} <small>{{ __('(managers only)') }}</small></span><textarea name="notes" rows="3" maxlength="2000">{{ $p->notes }}</textarea></label>
    <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="in_tips" value="1" @checked($p->in_tips)> {{ __('Shares in tips and service charge') }}</label>
    @if ($r->allows('leisure'))<input type="hidden" name="therapist_set" value="1"><label class="switch" style="margin-bottom:8px;display:flex"><input type="checkbox" name="therapist" value="1" @checked($p->isTherapist())> {{ __('Takes bookings in the calendar') }} <small class="muted">{{ __('(spa treatments, golf lessons, coaching…: gets a column in their department’s calendar)') }}</small></label>@endif
    <input type="hidden" name="active_set" value="1">
    <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="active" value="1" @checked($p->active)> {{ __('Still works here') }} <small class="muted">{{ __('(untick when someone leaves: their records are kept)') }}</small></label>

    <h2 style="margin-top:8px">{{ __('When they can work') }}</h2>
    <p class="muted" style="font-size:13px;margin-top:-4px">{{ __('Shown on the rota, with a warning if you give them a shift outside it.') }}</p>
    <table class="dtable avail">
      @foreach (PosStaff::DAYS as $n => $day)
        @php $a = $p->availability[$n] ?? $p->availability[(string) $n] ?? null; $mode = ! $a ? 'any' : (! empty($a['off']) ? 'off' : 'between'); @endphp
        <tr data-avail>
          <td><b>{{ $day }}</b></td>
          <td><select name="avail[{{ $n }}][mode]" data-mode><option value="any" @selected($mode === 'any')>{{ __('Any time') }}</option><option value="between" @selected($mode === 'between')>{{ __('Only between') }}</option><option value="off" @selected($mode === 'off')>{{ __('Not available') }}</option></select></td>
          <td><span data-times @if ($mode !== 'between') hidden @endif><input type="time" name="avail[{{ $n }}][from]" value="{{ $a['from'] ?? '' }}"> {{ __('to') }} <input type="time" name="avail[{{ $n }}][to]" value="{{ $a['to'] ?? '' }}"></span></td>
        </tr>
      @endforeach
    </table>
    <button class="btn btn-primary" style="margin-top:12px">{{ __('Save') }}</button>
  </form>

  <div>
    <form class="card" method="post" action="{{ route('app.staff.off', [$r, $p]) }}">@csrf
      <h2>{{ __('Time off') }}</h2>
      <div class="grid-2">
        <label class="field"><span>{{ __('From') }}</span><input type="date" name="date_from" required></label>
        <label class="field"><span>{{ __('To') }} <small>{{ __('(blank = one day)') }}</small></span><input type="date" name="date_to"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Reason') }}</span><select name="reason">@foreach (StaffAbsence::REASONS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Note') }} <small>{{ __('(optional)') }}</small></span><input name="note" maxlength="120"></label>
      </div>
      <button class="btn btn-primary">{{ __('Add time off') }}</button>
      <div style="margin-top:14px">
        @forelse ($off as $a)
          <div class="row" style="justify-content:space-between;padding:7px 0;border-top:1px solid var(--line)"><span><b>{{ $a->label() }}</b> · {{ $a->date_from->format(\App\Support\Region::fmt('D j M Y')) }}{{ $a->date_to->ne($a->date_from) ? ' – ' . $a->date_to->format(\App\Support\Region::fmt('D j M Y')) : '' }}{{ $a->note ? ' · ' . $a->note : '' }}</span>
            <button class="linkish" form="del-{{ $a->id }}">{{ __('Remove') }}</button></div>
        @empty
          <p class="muted">{{ __('No time off recorded.') }}</p>
        @endforelse
      </div>
    </form>
    @foreach ($off as $a)<form id="del-{{ $a->id }}" method="post" action="{{ route('app.staff.off.delete', [$r, $a]) }}" hidden>@csrf</form>@endforeach
    <div class="card" style="margin-top:18px">
      <h2>{{ __('The till') }}</h2>
      <p>{{ $p->till ? $p->name . ' uses the till' . ($p->role === 'manager' ? __(' as a manager.') : '.') : $p->name . ' doesn’t have a till PIN.' }} <a href="{{ route('app.till.staff', $r) }}">{{ __('Set PINs in Till → Staff') }}</a>.</p>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-avail]').forEach(function (row) { var s = row.querySelector('[data-mode]'), t = row.querySelector('[data-times]'); s.addEventListener('change', function () { t.hidden = s.value !== 'between'; }); });</script>
@endpush
