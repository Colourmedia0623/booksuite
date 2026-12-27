@extends('layouts.bare')
@section('title', 'Your bill · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php use App\Models\Booking; $m = fn ($p) => Booking::money((int) $p); $due = $c->due(); @endphp
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Your bill · :v1', ['v1' => ($c->label())]) }}</p></div>
    <div class="bookcard-body">
      @if ($c->status === 'paid')
        <p style="font-size:22px;font-weight:800;margin:0 0 6px">{{ $justPaid ? __('Paid. Thank you!') : __('This bill is paid.') }}</p>
        @if ($c->tips())<p>{{ __('Including your :v1 tip for the team. Thank you.', ['v1' => ($m($c->tips()))]) }}</p>@endif
        <p style="margin-top:14px"><a class="btn btn-ghost" href="{{ $r->publicUrl() }}">{{ __('Book your next visit') }}</a></p>
      @elseif ($c->status !== 'open')
        <p>{{ __('This bill is closed. Please ask the team.') }}</p>
      @else
        @foreach ($c->items->where('status', '!=', 'void') as $i)
          <div class="bline"><div><b>{{ $i->qty }} × {{ $i->name }}</b>@if ($i->options)<br><small>{{ implode(', ', $i->options) }}</small>@endif</div><div></div><div class="bprice">{{ $m($i->qty * $i->unit_pence) }}</div></div>
        @endforeach
        @if ($c->discount())<div class="bline"><div>{{ __('Discount:v1', ['v1' => ($c->discount_note ? ' (' . $c->discount_note . ')' : '')]) }}</div><div></div><div class="bprice">−{{ $m($c->discount()) }}</div></div>@endif
        @if ($c->service())<div class="bline"><div>{{ $r->setting('service_optional') ? __('Discretionary service') : __('Service') }} ({{ rtrim(rtrim(number_format($c->service_percent, 2), '0'), '.') }}%)<br><small>{{ __('All of it goes to the team:v1', ['v1' => ($r->setting('service_optional') ? '. Ask us if you’d like it removed.' : '.')]) }}</small></div><div></div><div class="bprice">{{ $m($c->service()) }}</div></div>@endif
        @if ($c->paid())<div class="bline"><div>{{ __('Already paid') }}</div><div></div><div class="bprice">−{{ $m($c->paid()) }}</div></div>@endif
        <div class="basket-total"><span>{{ __('To pay') }}</span><b>{{ $m($due) }}</b></div>
        @if (! $open)
          <p class="muted">{{ __('Paying by phone isn’t available here just now. Please pay the team.') }}</p>
        @else
          @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
          <form method="post" action="{{ route('public.bill.pay', $c->pay_token) }}" data-billform data-due="{{ $due }}">@csrf
            <p class="lbl">{{ __('Add a tip for the team?:v1', ['v1' => ($c->service() ? ' (Service is already included.)' : '')]) }}</p>
            <div class="tipgrid">
              <label class="tipopt"><input type="radio" name="pick" value="0" @checked($c->service() > 0)><span>{{ __('No tip') }}</span></label>
              @foreach ($presets as $pc)<label class="tipopt"><input type="radio" name="pick" value="{{ $pc }}%" @checked(! $c->service() && $loop->index === 1)><span>{{ rtrim(rtrim(number_format($pc, 2), '0'), '.') }}%<small>{{ $m((int) round($due * $pc / 100)) }}</small></span></label>@endforeach
              <label class="tipopt"><input type="radio" name="pick" value="other"><span>{{ __('Other') }}</span></label>
            </div>
            <label class="field" data-other hidden><span>{{ __('Tip (') }}@cur)</span><input type="number" step="0.50" min="0" max="1000" inputmode="decimal" data-other-in></label>
            <input type="hidden" name="tip" value="0" data-tip>
            <button class="btn btn-primary btn-lg btn-block" data-paybtn>{{ __('Pay :v1', ['v1' => ($m($due))]) }}</button>
            <p class="muted" style="font-size:13px;margin-top:10px">{{ __('Pay securely by card, Apple Pay or Google Pay. Tips go to the team, every penny.') }}</p>
          </form>
        @endif
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Payments by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-billform]'); if (!f) { return; }
  var due = +f.dataset.due, tip = f.querySelector('[data-tip]'), other = f.querySelector('[data-other]'), oin = f.querySelector('[data-other-in]'), btn = f.querySelector('[data-paybtn]');
  function money(p) { return window.bsMoney(p, true); }
  function sync() {
    var p = f.querySelector('input[name=pick]:checked'), v = p ? p.value : '0', pence = 0;
    other.hidden = v !== 'other';
    if (v === 'other') { pence = Math.round((+oin.value || 0) * 100); } else if (v.slice(-1) === '%') { pence = Math.round(due * parseFloat(v) / 100); }
    tip.value = (pence / 100).toFixed(2);
    btn.textContent = 'Pay ' + money(due + pence) + (pence ? ' (including ' + money(pence) + ' tip)' : '');
  }
  f.addEventListener('change', sync); oin.addEventListener('input', sync); sync();
})();
</script>
@endsection
