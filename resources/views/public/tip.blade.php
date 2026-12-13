@extends('layouts.bare')
@section('title', 'Tip the team · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Leave a tip for the team</p></div>
    <div class="bookcard-body">
      @if (! $open)
        <p style="font-size:16px">Tips by card aren’t available here just now. Thank you for thinking of the team. You can always leave a tip when you’re next in.</p>
      @else
        @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('public.tip.store', $r) }}" data-tipform>@csrf
          <input type="hidden" name="src" value="{{ $src }}"><input type="hidden" name="b" value="{{ $b }}"><input type="hidden" name="o" value="{{ $o }}">
          <p class="lbl">How much?</p>
          <div class="tipgrid">
            @foreach ($amounts as $a)<label class="tipopt"><input type="radio" name="pick" value="{{ $a }}" @checked($loop->index === 1)><span>{{ \App\Support\Region::money((int) round($a * 100)) }}</span></label>@endforeach
            <label class="tipopt"><input type="radio" name="pick" value="other"><span>Other</span></label>
          </div>
          <label class="field" data-other hidden><span>Amount (@cur)</span><input type="number" step="0.50" min="1" max="500" inputmode="decimal" data-other-in></label>
          <input type="hidden" name="amount" value="{{ $amounts[1] ?? $amounts[0] }}" data-amount>
          @if ($people->isNotEmpty())
            <label class="field"><span>Who for?</span><select name="staff_id"><option value="">The whole team</option>@foreach ($people as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->job ? ' (' . $p->job . ')' : '' }}</option>@endforeach</select></label>
          @endif
          <div class="grid-2">
            <label class="field"><span>Your name <small>(optional)</small></span><input name="name" maxlength="120" autocomplete="given-name"></label>
            <label class="field"><span>A message <small>(optional)</small></span><input name="message" maxlength="300" placeholder="e.g. Lovely evening, thank you!"></label>
          </div>
          <button class="btn btn-primary btn-lg btn-block" data-tipbtn>Tip {{ \App\Support\Region::money((int) round(($amounts[1] ?? $amounts[0]) * 100)) }} by card</button>
          <p class="muted" style="font-size:13px;margin-top:10px">Every penny goes to the team, shared as set out in {{ $r->name }}’s tipping policy.</p>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Tips by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-tipform]'); if (!f) { return; }
  var amt = f.querySelector('[data-amount]'), other = f.querySelector('[data-other]'), oin = f.querySelector('[data-other-in]'), btn = f.querySelector('[data-tipbtn]');
  function money(v) { return window.bsMoney(Math.round((+v || 0) * 100)); }
  function sync() {
    var p = f.querySelector('input[name=pick]:checked'), isOther = p && p.value === 'other';
    other.hidden = !isOther; oin.required = isOther;
    amt.value = isOther ? oin.value : (p ? p.value : '');
    btn.textContent = 'Tip ' + (amt.value ? money(amt.value) : '') + ' by card';
  }
  f.addEventListener('change', sync); oin.addEventListener('input', sync); sync();
})();
</script>
@endsection
