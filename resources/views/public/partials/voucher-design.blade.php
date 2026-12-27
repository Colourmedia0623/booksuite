@php
  $VD = \App\Support\DesignKit::resolve($r, 'voucher');
  $vs = $VD['style'];
  $vl = $vs['layout'];
  $vOn = collect($VD['blocks'])->filter(fn ($b) => $b['on'])->values();
  $vPhoto = $VD['photo'] && $vOn->contains(fn ($b) => $b['type'] === 'photo');
@endphp
<style>
  .vd { --vd-bg: {{ $vs['panel'] }}; --vd-ink: {{ $vs['ink'] }}; --vd-acc: {{ $vs['accent'] }}; --vd-muted: {{ $vs['muted'] }}; --vd-r: {{ $vs['radius'] }}px; background: var(--vd-bg); color: var(--vd-ink); border-radius: var(--vd-r); font-family: {!! $vs['bodyFont'] !!}; overflow: hidden; margin: 0 0 18px; position: relative; text-align: center; }
  .vd-in { padding: 26px 24px; display: flex; flex-direction: column; align-items: center; gap: 8px; }
  .vd-card { border: 2px solid var(--vd-acc); }
  .vd-ticket { border: 2px dashed var(--vd-acc); }
  .vd-ticket::before, .vd-ticket::after { content: ''; position: absolute; top: 50%; width: 26px; height: 26px; margin-top: -13px; border-radius: 50%; background: #fff; border: 2px dashed var(--vd-acc); }
  .vd-ticket::before { left: -15px; } .vd-ticket::after { right: -15px; }
  .vd-framed { border: 4px double var(--vd-acc); outline: 1px solid var(--vd-acc); outline-offset: -12px; }
  .vd-bold { border: 0; }
  .vd-split { display: grid; grid-template-columns: 40% 1fr; border: 2px solid var(--vd-acc); text-align: left; }
  .vd-split .vd-in { align-items: flex-start; }
  .vd-split .vd-ph { background-size: cover; background-position: center; min-height: 240px; }
  .vd-photo { width: 100%; max-height: 180px; object-fit: cover; display: block; }
  .vd-logo { max-height: 56px; max-width: 200px; }
  .vd-title { font-family: {!! $vs['headFont'] !!}; font-size: 15px; text-transform: uppercase; letter-spacing: .12em; color: var(--vd-acc); }
  .vd-value { font-family: {!! $vs['headFont'] !!}; font-size: 34px; font-weight: 800; line-height: 1.1; }
  .vd-names { font-size: 15px; }
  .vd-msg { font-style: italic; max-width: 420px; }
  .vd-code { font-family: {!! $vs['headFont'] !!}; font-size: 24px; font-weight: 800; letter-spacing: .14em; padding: 6px 14px; border: 1.5px solid var(--vd-acc); border-radius: 10px; }
  .vd-small { font-size: 13px; color: var(--vd-muted); white-space: pre-line; max-width: 460px; }
  .vd-qr { background: #fff; padding: 6px; border-radius: 8px; line-height: 0; } .vd-qr svg { width: 110px; height: 110px; }
  @media (max-width: 560px) { .vd-split { grid-template-columns: 1fr; } .vd-split .vd-ph { min-height: 160px; } }
  @media print { .vd { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
<div class="vd vd-{{ $vl }}">
  @if ($vl === 'split' && $vPhoto)<div class="vd-ph" style="background-image:url('{{ $VD['photo'] }}')"></div>@endif
  <div>
    @if ($vl !== 'split' && $vPhoto && ($vOn->first()['type'] ?? '') === 'photo')<img class="vd-photo" src="{{ $VD['photo'] }}" alt="">@endif
    <div class="vd-in">
      @foreach ($vOn as $b)
        @switch($b['type'])
          @case('logo')@if ($VD['logo'])<img class="vd-logo" src="{{ $VD['logo'] }}" alt="{{ $r->name }}">@endif @break
          @case('photo')@if ($vl !== 'split' && $vPhoto && ! $loop->first)<img class="vd-photo" style="border-radius:8px" src="{{ $VD['photo'] }}" alt="">@endif @break
          @case('title')<div class="vd-title">{{ $b['text'] ?: __('Gift voucher') }}</div>@break
          @case('value')<div class="vd-value">{{ $v->label() }}</div>@if ($v->title)<div class="vd-small">{{ __('Worth :v1', ['v1' => ($v->value())]) }}</div>@endif @break
          @case('names')@if ($v->recipient_name)<div class="vd-names">{{ __('For :v1', ['v1' => ($v->recipient_name)]) }}@if ($v->buyer_name){{ __(', from :v1', ['v1' => ($v->buyer_name)]) }}@endif</div>@endif @break
          @case('message')@if ($v->message)<div class="vd-msg">“{{ $v->message }}”</div>@endif @break
          @case('code')<div class="vd-code">{{ $v->code }}</div>@if ($v->status !== 'active' || $v->balance_pence !== $v->value_pence)<div class="vd-small">{{ $v->statusLabel() }}@if ($v->status === 'active') {{ __('· :v1 left', ['v1' => ($v->balance())]) }} @endif</div>@endif @break
          @case('qr')<div class="vd-qr" data-qr="{{ $v->code }}" title="{{ __('Staff can scan this to find the voucher') }}"></div>@break
          @case('expiry')<div class="vd-small">{{ __('Valid until :v1', ['v1' => ($v->expires_on->format(\App\Support\Region::fmt('j F Y')))]) }}</div>@break
          @case('terms')@if (trim((string) $b['text']) !== '')<div class="vd-small">{{ $b['text'] }}</div>@endif @break
          @case('contact')<div class="vd-small">{{ $r->name }} · {{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone) · {{ $r->phone }}@endif</div>@break
          @case('note')@if (trim((string) $b['text']) !== '')<div class="vd-small">{{ $b['text'] }}</div>@endif @break
        @endswitch
      @endforeach
    </div>
  </div>
</div>
@if ($vOn->contains(fn ($b) => $b['type'] === 'qr'))
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>document.querySelectorAll('.vd [data-qr]').forEach(function (b) { if (!window.qrcode) { return; } var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 3, margin: 0, scalable: true }); });</script>
@endif
