@extends('public.account.layout', ['title' => $x['name']])
@php $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); $ready = ($x['stamps'] && $card->stamps >= $x['stamps_needed']) || ($x['points'] && $card->points >= $x['points_needed']); @endphp
@section('acc')
<h1 class="acc-h">{{ $x['name'] }}</h1>
<div class="acc-two">
  <section class="acc-member big ly-card">
    <div class="ly-card-l">
      <small>{{ $r->name }}</small>
      <b>{{ $g->name }}</b>
      @if ($x['stamps'])
        <div class="ly-stamps" aria-label="{{ min($card->stamps, $x['stamps_needed']) }} of {{ $x['stamps_needed'] }} stamps">
          @for ($i = 1; $i <= $x['stamps_needed']; $i++)<i class="{{ $i <= $card->stamps ? 'on' : '' }}"></i>@endfor<i class="gift">★</i>
        </div>
        <span>{{ __(':v1 of :v2 stamps:v3', ['v1' => (min($card->stamps, $x['stamps_needed'])), 'v2' => ($x['stamps_needed']), 'v3' => ($card->stamps > $x['stamps_needed'] ? ' (' . $card->stamps . ' collected)' : '')]) }}</span>
      @endif
      @if ($x['points'])
        <div class="ly-bar"><i style="width:{{ min(100, (int) round($card->points * 100 / max(1, $x['points_needed']))) }}%"></i></div>
        <span>{{ __(':v1 points · :v2 for :v3 off', ['v1' => (number_format($card->points)), 'v2' => ($x['points_needed']), 'v3' => ($money($x['points_value']))]) }}</span>
      @endif
    </div>
    <div class="ly-card-r">
      <div class="ly-qr" data-qr="{{ $card->code }}"></div>
      <code>{{ $card->shownCode() }}</code>
    </div>
  </section>
  <section class="acc-card">
    @if ($ready)<p class="acc-ok" style="margin-top:0">{{ __('You have a reward waiting. Show this card when you pay.') }}</p>@endif
    <h2>{{ __('How it works') }}</h2>
    <p>{{ $summary }}.</p>
    <p class="acc-muted">{{ __('Show the QR code when you pay, or give us your name. Stamps and points go on when your bill is paid:v1:v2.', ['v1' => ($x['earn_orders'] && $r->allows('ordering') ? ', and online orders count when you use the email on this account' : ''), 'v2' => ($x['earn_stays'] && $r->allows('stays') ? '. Stays count too' : '')]) }}</p>
    <p class="acc-muted" style="font-size:13px">{{ __('Tip: add this page to your phone’s home screen so your card is always to hand.') }}</p>
    @if ($moves->isNotEmpty())
      <h2 style="margin-top:18px">{{ __('Recent') }}</h2>
      @foreach ($moves as $m)
        <div class="acc-kv"><span>{{ $m->created_at->format(\App\Support\Region::fmt('j M Y')) }} · {{ $m->kind === 'redeem' ? ($m->note ?: __('Reward')) : (\App\Models\LoyaltyMove::KINDS[$m->kind] ?? '') }}</span>
          <b>{{ collect([$m->stamps ? ($m->stamps > 0 ? '+' : '') . $m->stamps . ' stamp' . (abs($m->stamps) === 1 ? '' : 's') : null, $m->points ? ($m->points > 0 ? '+' : '') . number_format($m->points) . ' pts' : null])->filter()->join(' · ') }}</b></div>
      @endforeach
    @endif
  </section>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) { return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true }); });</script>
@endsection
