{{--
  One stay in the customer's account: the place, the dates, who's coming, and the money — deposit and payments made,
  what's left and when it's due — with paying the balance or a part of it (in stages), the invoice, and managing it.
  $sc: the stay; $scSample: a made-up stay on a demo (nothing can be paid).
--}}
@php
  $scT = $sc->type; $scPic = $scT ? collect((array) $scT->photos)->first() : null;
  $scM = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $scTotal = $sc->totalDue(); $scPaid = $sc->paid(); $scBal = max(0, $scTotal - $scPaid);
  $scPays = $sc->charges->whereIn('kind', ['payment', 'refund'])->sortBy('created_at')->values();
  $scPct = $scTotal > 0 ? min(100, (int) round($scPaid * 100 / $scTotal)) : 0;
  $scToday = $r->wallNow()->startOfDay();
  $scDue = $sc->balance_due_on;
  $scLate = $scBal > 0 && $scDue && $scDue->lt($scToday);
  $scCan = ! $scSample && $scBal > 0 && $sc->holds() && app(\App\Http\Controllers\Public\StayController::class)->canPay($sc);
  $scStatus = $sc->status === 'awaiting_payment' ? __('Awaiting payment') : ($scBal <= 0 ? __('Paid in full') : ($scLate ? __('Balance overdue') : __('Confirmed')));
  $scKind = \App\Support\SiteBuilder::kindWord($scT?->kind ?? 'room');
@endphp
<article class="sc {{ $scLate ? 'sc-late' : '' }}">
  <div class="sc-top">
    <div class="sc-pic">@if ($scPic)<img src="{{ \App\Support\SiteBuilder::photoUrl($scPic) }}" alt="" loading="lazy">@endif</div>
    <div class="sc-head">
      <span class="sc-status {{ $scBal <= 0 ? 'ok' : ($scLate ? 'late' : '') }}">{{ $scStatus }}</span>
      <h4>{{ $scT?->name ?? __('Your stay') }}</h4>
      <p class="sc-where">{{ ucfirst($scKind) }}@if ($scT && $scT->placeText() !== '') · {{ $scT->placeText() }}@endif · {{ __('Ref :v1', ['v1' => $sc->ref]) }}</p>
      <div class="sc-dates">
        <div><small>{{ __('Arrive') }}</small><b>{{ $sc->arrival->translatedFormat('D j M Y') }}</b></div>
        <div><small>{{ __('Leave') }}</small><b>{{ $sc->departure->translatedFormat('D j M Y') }}</b></div>
        <div><small>{{ __('Stay') }}</small><b>{{ trans_choice(':n night|:n nights', $sc->nightCount(), ['n' => $sc->nightCount()]) }} · {{ trans_choice(':n guest|:n guests', $sc->guests(), ['n' => $sc->guests()]) }}</b></div>
      </div>
      @if (! $scSample && $sc->arrival->gte($scToday))<p class="sc-small">{{ trans_choice('Your stay starts tomorrow.|Your stay starts in :n days.', max(1, (int) $scToday->diffInDays($sc->arrival)), ['n' => (int) $scToday->diffInDays($sc->arrival)]) }}</p>@endif
    </div>
  </div>

  <div class="sc-money">
    <div class="sc-sum">
      <div><small>{{ __('Total') }}</small><b>{{ $scM($scTotal) }}</b></div>
      <div><small>{{ __('Paid') }}</small><b>{{ $scM($scPaid) }}</b></div>
      <div><small>{{ __('Left to pay') }}</small><b>{{ $scM($scBal) }}</b></div>
    </div>
    <div class="sc-bar" role="img" aria-label="{{ __(':v1% paid', ['v1' => $scPct]) }}"><span style="width: {{ $scPct }}%"></span></div>

    <ol class="sc-steps">
      @if ($sc->deposit_pence > 0)
        @php $depPaid = $scPaid >= $sc->deposit_pence; @endphp
        <li class="{{ $depPaid ? 'done' : '' }}"><span>{{ __('Deposit') }}</span><b>{{ $scM($sc->deposit_pence) }}</b><em>{{ $depPaid ? __('Paid') : __('Due now') }}</em></li>
      @endif
      @foreach ($scPays as $pay)
        @if (! ($loop->first && $sc->deposit_pence > 0 && $pay->kind === 'payment' && (int) $pay->amount_pence === (int) $sc->deposit_pence))
          <li class="done"><span>{{ $pay->kind === 'refund' ? __('Refund') : __($pay->description ?: 'Payment') }}</span><b>{{ $pay->kind === 'refund' ? '−' : '' }}{{ $scM($pay->amount_pence) }}</b><em>{{ $pay->created_at ? \Carbon\CarbonImmutable::parse($pay->created_at)->translatedFormat('j M Y') : '' }}</em></li>
        @endif
      @endforeach
      @if ($scBal > 0)
        <li class="{{ $scLate ? 'late' : 'next' }}"><span>{{ __('Balance') }}</span><b>{{ $scM($scBal) }}</b><em>{{ $scDue ? ($scLate ? __('Was due :v1', ['v1' => $scDue->translatedFormat('j M Y')]) : __('Due by :v1', ['v1' => $scDue->translatedFormat('j M Y')])) : __('Due on arrival') }}</em></li>
      @endif
    </ol>

    @if ($scBal > 0 && $sc->holds())
      <div class="sc-pay">
        @if ($scCan || $scSample)
          <form method="post" action="{{ $scSample ? '#' : $acPost }}" @if ($scSample) onsubmit="return false" @endif>@csrf<input type="hidden" name="acc" value="stay_pay"><input type="hidden" name="stay" value="{{ $sc->id }}"><input type="hidden" name="amount" value="all">
            <button class="btn" type="submit" @disabled($scSample)>{{ __('Pay the balance · :v1', ['v1' => $scM($scBal)]) }}</button></form>
          @if ($scBal > 2000)
            <form class="sc-part" method="post" action="{{ $scSample ? '#' : $acPost }}" @if ($scSample) onsubmit="return false" @endif>@csrf<input type="hidden" name="acc" value="stay_pay"><input type="hidden" name="stay" value="{{ $sc->id }}">
              <label><span>{{ __('Or pay part now') }}</span><span class="sc-amt"><i>£</i><input name="amount" inputmode="decimal" placeholder="{{ number_format(min($scBal, max(2000, (int) (round($scBal / 3 / 1000) * 1000))) / 100, 0) }}" @disabled($scSample)></span></label>
              <button class="btn line" type="submit" @disabled($scSample)>{{ __('Pay') }}</button>
            </form>
          @endif
          <p class="sc-small">{{ __('Pay the rest in one go, or in stages whenever suits you before it’s due. Each payment shows here with a receipt.') }}</p>
        @else
          <p class="sc-small">{{ __('To pay the balance, get in touch with us or pay when you arrive.') }}</p>
        @endif
      </div>
    @endif
  </div>

  <div class="sc-links">
    @if ($scSample)
      <span>{{ __('Invoice') }}</span><span>{{ __('Manage booking') }}</span>
      <p class="sc-small sc-note">{{ __('An example for this demo: nothing here is booked or can be paid.') }}</p>
    @else
      <a href="{{ route('public.stay.invoice', $sc->token) }}" target="_blank" rel="noopener">{{ __('Invoice') }}</a>
      <a href="{{ $sc->manageUrl() }}">{{ __('Manage booking') }}</a>
      @if ($r->phone)<a href="tel:{{ preg_replace('/\s+/', '', $r->phone) }}">{{ __('Call us') }}</a>@endif
    @endif
  </div>
</article>
@once
<style>
.sc { border: 1px solid var(--line, #e3e1dc); background: var(--bg, #fff); margin: 0 0 22px; }
.sc-top { display: grid; grid-template-columns: 220px minmax(0, 1fr); }
.sc-pic { background: var(--surface); min-height: 180px; } .sc-pic img { width: 100%; height: 100%; object-fit: cover; display: block; }
.sc-head { padding: 20px 24px; }
.sc-head h4 { font-size: 22px; margin: 6px 0 2px; }
.sc-where { color: var(--muted); font-size: 13.5px; margin: 0 0 14px; }
.sc-status { display: inline-block; font-size: 11.5px; letter-spacing: .08em; text-transform: uppercase; padding: 4px 10px; background: var(--surface); color: var(--ink); }
.sc-status.ok { background: #e3efe6; color: #24563a; } .sc-status.late { background: #f8e4df; color: #8a2d1c; }
.sc-dates { display: grid; grid-template-columns: repeat(3, auto); gap: 6px 28px; justify-content: start; }
.sc-dates small, .sc-sum small { display: block; font-size: 11.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
.sc-dates b { font-weight: 600; font-size: 15px; }
.sc-small { font-size: 13px; color: var(--muted); margin: 10px 0 0; }
.sc-money { border-top: 1px solid var(--line, #e3e1dc); padding: 20px 24px; background: var(--surface); }
.sc-sum { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.sc-sum b { font-size: 20px; font-weight: 600; }
.sc-bar { height: 6px; background: var(--line, #e3e1dc); margin: 14px 0 16px; } .sc-bar span { display: block; height: 100%; background: var(--accent); }
.sc-steps { list-style: none; margin: 0; padding: 0; }
.sc-steps li { display: grid; grid-template-columns: 22px minmax(0, 1fr) auto 150px; gap: 10px; align-items: center; padding: 9px 0; border-bottom: 1px solid var(--line, #e3e1dc); font-size: 14.5px; }
.sc-steps li::before { content: ""; width: 14px; height: 14px; border-radius: 50%; border: 2px solid var(--muted); }
.sc-steps li.done::before { background: var(--accent); border-color: var(--accent); box-shadow: inset 0 0 0 2px var(--surface); }
.sc-steps li.next::before { border-color: var(--accent); }
.sc-steps li.late::before { border-color: #b1452f; }
.sc-steps em { font-style: normal; color: var(--muted); font-size: 13px; text-align: right; }
.sc-steps li.late em { color: #b1452f; }
.sc-pay { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px 22px; margin-top: 18px; }
.sc-pay .sc-small { flex-basis: 100%; margin: 0; }
.sc-part { display: flex; align-items: flex-end; gap: 8px; }
.sc-part label > span:first-child { display: block; font-size: 12px; color: var(--muted); margin-bottom: 4px; }
.sc-amt { display: flex; align-items: center; border: 1px solid var(--line, #d8d5cf); background: #fff; } .sc-amt i { font-style: normal; padding: 0 0 0 10px; color: var(--muted); }
.sc-amt input { border: 0; width: 90px; padding: 10px; font: inherit; background: transparent; }
.sc-links { display: flex; flex-wrap: wrap; gap: 8px 22px; padding: 14px 24px; border-top: 1px solid var(--line, #e3e1dc); font-size: 14px; }
.sc-links a { color: var(--accent); }
.sc-links > span { color: var(--muted); text-decoration: underline; }
.sc-note { flex-basis: 100%; margin: 0; }
@media (max-width: 700px) { .sc-top { grid-template-columns: 1fr; } .sc-pic { min-height: 0; aspect-ratio: 16 / 9; } .sc-dates { grid-template-columns: 1fr 1fr; } .sc-steps li { grid-template-columns: 22px 1fr auto; } .sc-steps em { grid-column: 2 / -1; text-align: left; } }
</style>
@endonce
