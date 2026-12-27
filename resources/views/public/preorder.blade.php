@extends('layouts.bare')
@section('title', 'Choose your food · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  use App\Models\MenuItem;
  $m = $b->menu; $byRow = $b->preorders->values();
  $rows = max($b->party, $byRow->count());
@endphp
<div class="bookpage">
  <div class="bookcard menucard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $b->who() }}, {{ $b->when() }}</p></div>
    <div class="bookcard-body">
      @if (session('ok'))<div class="notice notice-ok">{{ session('ok') }}</div>@endif
      <h2 style="margin:0 0 4px">{{ $m->name }}</h2>
      <p class="muted" style="margin:0 0 14px">{{ __(':v1Choose one dish from each course for each person.', ['v1' => ($m->setPrice() ? $m->setPrice() . '. ' : '')]) }} @if ($canEdit) {{ __('You can come back and change it until 24 hours before.') }} @endif</p>
      @unless ($canEdit)<div class="notice notice-warn">{{ __('The kitchen has your choices now, so they can’t be changed online. Please call us if something has changed.') }}</div>@endunless
      <form method="post">@csrf
        <div class="po-rows">
          @for ($i = 0; $i < $rows; $i++)
            @php $p = $byRow[$i] ?? null; @endphp
            <fieldset class="po-row" @disabled(! $canEdit)>
              <legend>{{ __('Person :v1', ['v1' => ($i + 1)]) }}</legend>
              <label class="field"><span>{{ __('Name') }}</span><input name="p[{{ $i }}][guest]" value="{{ $p?->guest }}" maxlength="80" placeholder="{{ __('e.g. Sam') }}"></label>
              @foreach ($m->sections as $sec)
                @continue($sec->items->isEmpty())
                <label class="field"><span>{{ $sec->name }}</span>
                  <select name="p[{{ $i }}][c][{{ $sec->id }}]">
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($sec->items as $it)
                      <option value="{{ $it->id }}" @selected(($p?->choices[$sec->id] ?? null) == $it->id) @disabled(! $it->available && ($p?->choices[$sec->id] ?? null) != $it->id)>{{ $it->name }}@if ($it->dietary) ({{ collect($it->dietary)->map(fn ($d) => MenuItem::DIETARY[$d][0] ?? $d)->implode(', ') }})@endif @if ($it->price_pence) +{{ $it->price() }}@endif @unless ($it->available) {{ __('(not available)') }}@endunless</option>
                    @endforeach
                  </select></label>
              @endforeach
              <label class="field"><span>{{ __('Allergies or notes') }} <small>{{ __('(optional)') }}</small></span><input name="p[{{ $i }}][notes]" value="{{ $p?->notes }}" maxlength="300"></label>
            </fieldset>
          @endfor
        </div>
        @if ($canEdit)<button class="btn btn-primary btn-lg" style="width:100%;margin-top:8px">{{ __('Save choices') }}</button>@endif
      </form>
      <details style="margin-top:16px"><summary>{{ __('What’s in each dish?') }}</summary>
        @foreach ($m->sections as $sec)
          <h3 style="margin:14px 0 4px">{{ $sec->name }}</h3>
          @foreach ($sec->items as $it)<p style="margin:0 0 8px"><b>{{ $it->name }}</b>@if ($it->description) · {{ $it->description }}@endif<br><small class="muted">{{ $it->allergens ? 'Contains ' . collect($it->allergens)->map(fn ($a) => strtolower(MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') : __('No major allergens listed') }}</small></p>@endforeach
        @endforeach
        <p class="muted" style="font-size:13px">{{ __('Please tell us about allergies: recipes can change and our kitchen handles all 14 major allergens.') }}</p>
      </details>
      <p style="text-align:center;margin-top:14px"><a href="{{ $b->manageUrl() }}">{{ __('Back to your booking') }}</a></p>
    </div>
  </div>
</div>
@include('public.partials.legal-links')
@endsection
