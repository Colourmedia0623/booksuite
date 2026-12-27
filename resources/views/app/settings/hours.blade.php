@extends('layouts.app')
@section('title', __('Hours & closures'))
@section('heading', __('Hours & closures'))
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    <form class="card" method="post" action="{{ route('app.settings.hours', $r) }}">@csrf
      <div class="card-head"><h2>{{ __('When guests can book') }}</h2></div>
      <p class="muted">{{ __('The first and last time a table can be booked in each service. Leave a day empty if you don’t take bookings.') }}</p>
      @foreach (\App\Models\ServicePeriod::DAYS as $d => $label)
        @php $list = $periods->get($d, collect())->values(); @endphp
        <div class="hours-day" data-day="{{ $d }}">
          <div class="hours-label"><b>{{ $label }}</b>@if (! $loop->last)<button type="button" class="hours-copy" data-copy-down title="Copy {{ $label }}’s services and times to every day below it">{{ __('Copy to the days below') }}</button>@endif</div>
          <div>
            @for ($i = 0; $i < max(3, $list->count()); $i++)
              @php $p = $list[$i] ?? null; @endphp
              <div class="period">
                <input type="text" name="periods[{{ $d }}][{{ $i }}][name]" value="{{ $p?->name }}" placeholder="{{ $i === 0 ? 'Lunch' : ($i === 1 ? 'Dinner' : 'Service') }}" aria-label="{{ __('Service name') }}">
                <input type="time" step="900" name="periods[{{ $d }}][{{ $i }}][first]" value="{{ $p ? substr($p->first_booking, 0, 5) : '' }}" aria-label="{{ __('First booking') }}"> {{ __('to') }}
                <input type="time" step="900" name="periods[{{ $d }}][{{ $i }}][last]" value="{{ $p ? substr($p->last_booking, 0, 5) : '' }}" aria-label="{{ __('Last booking') }}">
              </div>
            @endfor
          </div>
        </div>
      @endforeach
      <button class="btn btn-primary" style="margin-top:14px">{{ __('Save hours') }}</button>
    </form>
    @include('partials.hours-copy')

    <div class="card" id="closures">
      <h2>{{ __('Closed dates') }}</h2>
      <p class="muted">{{ __('Holidays, private events or nights you’re full. Leave the times empty to close all day.') }}</p>
      @if ($closures->isNotEmpty())
        <table class="dtable" style="margin-bottom:16px">
          @foreach ($closures as $c)
            <tr><td><b>{{ $c->date->format(\App\Support\Region::fmt('D j M Y')) }}</b></td><td>{{ $c->from_time || $c->until_time ? substr($c->from_time ?? '00:00', 0, 5) . '–' . substr($c->until_time ?? '24:00', 0, 5) : __('All day') }}</td><td>{{ $c->note }}</td>
              <td style="text-align:right"><form method="post" action="{{ route('app.settings.closures.delete', [$r, $c]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Remove') }}</button></form></td></tr>
          @endforeach
        </table>
      @endif
      <form method="post" action="{{ route('app.settings.closures', $r) }}">@csrf
        <div class="grid-4">
          <label class="field"><span>{{ __('From date') }}</span><input type="date" name="date" required min="{{ $r->wallNow()->format('Y-m-d') }}"></label>
          <label class="field"><span>{{ __('To date') }}</span><input type="date" name="to_date"><small class="hint">{{ __('optional') }}</small></label>
          <label class="field"><span>{{ __('From time') }}</span><input type="time" name="from_time" step="900"></label>
          <label class="field"><span>{{ __('Until') }}</span><input type="time" name="until_time" step="900"></label>
        </div>
        <label class="field"><span>{{ __('Note') }} <small>{{ __('(guests see this)') }}</small></span><input name="note" maxlength="120" placeholder="{{ __('e.g. Private event') }}"></label>
        <button class="btn btn-soft">{{ __('Add closure') }}</button>
      </form>
    </div>
  </div>
</div>
@endsection
