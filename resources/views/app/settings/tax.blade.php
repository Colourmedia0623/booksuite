@extends('layouts.app')
@section('title', 'Tax & VAT')
@section('heading', 'Settings')
@php
  $r = $restaurant; $t = $g['tax'];
  $reg = ($s['vat_registered'] ?? true) !== false;
  $opts = function ($cur, $blank = null) use ($g) {
      $h = $blank ? '<option value="">' . e($blank) . '</option>' : '';
      foreach ($g['rates'] as $v => $l) { $h .= '<option value="' . e($v) . '"' . ((string) $cur === (string) $v ? ' selected' : '') . '>' . e($l) . '</option>'; }
      return $h;
  };
  $ex = fn ($p, $rate) => \App\Support\Region::money((int) round($p / (1 + $rate / 100)), $r);
  $std = (float) $g['rate'];
@endphp
@section('content')
<div class="settings">
  @include('app.settings.nav')
  <div>
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('app.settings.tax.save', $r) }}" data-taxform>@csrf
      <div class="card">
        <h2>{{ $t }} registration</h2>
        <div class="chips" role="radiogroup" style="margin-bottom:12px">
          <label class="chip"><input type="radio" name="vat_registered" value="1" @checked($reg) data-reg> Registered for {{ $t }}</label>
          <label class="chip"><input type="radio" name="vat_registered" value="0" @checked(! $reg) data-reg> Not registered</label>
        </div>
        <p class="muted" style="font-size:13.5px;margin-top:0" data-notreg @if ($reg) hidden @endif>Receipts, invoices and order emails won’t show a {{ $t }} breakdown or number, and prices are shown as they are.</p>
        <div class="grid-2" data-isreg @unless ($reg) hidden @endunless>
          <label class="field"><span>{{ $t }} number</span><input name="vat_number" maxlength="20" value="{{ old('vat_number', $s['vat_number'] ?? '') }}" placeholder="GB123456789"></label>
          <label class="field" style="align-self:end"><span style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="receipt_vat" value="1" @checked($s['receipt_vat'] ?? true)> Show the {{ $t }} breakdown on receipts, invoices and order emails</span></label>
        </div>
      </div>

      <div class="card" data-isreg @unless ($reg) hidden @endunless>
        <h2>How prices are shown</h2>
        <p class="muted" style="margin-top:0;font-size:13.5px">Customers always pay the price with {{ $t }}. This only changes what they see on your menu, shop and product pages.</p>
        @php $disp = $s['tax_display'] ?? 'inc'; $entry = $s['tax_entry'] ?? 'inc'; @endphp
        <div class="grid-2">
          <fieldset class="field" style="border:0;padding:0;margin:0"><span>Customers see prices</span>
            @foreach (['inc' => 'Including ' . $t . ': ' . \App\Support\Region::money(1200, $r), 'ex' => 'Without ' . $t . ': ' . $ex(1200, $std) . ' ex ' . $t, 'both' => 'Both: ' . \App\Support\Region::money(1200, $r) . ' (' . $ex(1200, $std) . ' ex ' . $t . ')'] as $v => $l)
              <label style="display:flex;gap:8px;align-items:center;margin:6px 0"><input type="radio" name="tax_display" value="{{ $v }}" @checked($disp === $v)> {{ $l }}</label>
            @endforeach
            <small class="muted">Shops selling to trade customers often show prices without {{ $t }}. For the public, show prices including {{ $t }}.</small>
          </fieldset>
          <fieldset class="field" style="border:0;padding:0;margin:0"><span>Your team types prices</span>
            @foreach (['inc' => 'Including ' . $t . ' (the price the customer pays)', 'ex' => 'Without ' . $t . ' (we add it)'] as $v => $l)
              <label style="display:flex;gap:8px;align-items:center;margin:6px 0"><input type="radio" name="tax_entry" value="{{ $v }}" @checked($entry === $v)> {{ $l }}</label>
            @endforeach
            <small class="muted">This applies on the dish and product forms. Prices already saved stay the same.</small>
          </fieldset>
        </div>
      </div>

      <div class="card" data-isreg @unless ($reg) hidden @endunless>
        <h2>Rates</h2>
        <p class="muted" style="margin-top:0;font-size:13.5px">Your country’s {{ $t }} rates are {{ implode('%, ', array_keys($g['rates'])) }}%. You can set your own if you trade somewhere else or need another rate.</p>
        <label class="field"><span>Your own rates <small>(optional, comma separated, e.g. 20, 5, 0)</small></span><input name="tax_rates" maxlength="60" value="{{ old('tax_rates', $s['tax_rates'] ?? '') }}" placeholder="{{ implode(', ', array_keys($g['rates'])) }}"></label>
        <h3 style="margin:14px 0 6px;font-size:15px">Rates new items start with</h3>
        <div class="grid-2">
          <label class="field"><span>Food (dishes)</span><select name="tax_default_food">{!! $opts($s['tax_default_food'] ?? null, 'Standard rate') !!}</select></label>
          <label class="field"><span>Drinks</span><select name="tax_default_drink">{!! $opts($s['tax_default_drink'] ?? null, 'Same as food') !!}</select></label>
          @if ($r->allows('shop') || $counts['products'])
            <label class="field"><span>Shop products</span><select name="tax_default_product">{!! $opts($s['tax_default_product'] ?? null, 'Zero rate') !!}</select></label>
            <label class="field"><span>Postage and delivery charges</span><select name="tax_default_post">{!! $opts($s['tax_default_post'] ?? null, 'Same as the goods') !!}</select></label>
          @endif
        </div>
        <p class="muted" style="font-size:13px">You can still change the rate on each dish or product. In the UK, most hot food and drinks and food eaten in are standard rated, and much cold takeaway food and many grocery items are zero rated. Check with your accountant or HMRC if you’re unsure.</p>
      </div>
      <button class="btn">Save tax settings</button>
    </form>

    <form class="card" method="post" action="{{ route('app.settings.tax.apply', $r) }}" style="margin-top:18px" data-isreg @unless ($reg) hidden @endunless onsubmit="return confirm('Change the rate on every item of this kind?')">@csrf
      <h2>Change rates in bulk</h2>
      <p class="muted" style="margin-top:0;font-size:13.5px">Set one rate on everything of a kind, for example after a rate change. Prices customers pay stay the same.
        @if ($mix->count())Now: @foreach ($mix as $rt => $n){{ $n }} at {{ \App\Support\Region::rateKey((float) $rt) }}%@if (! $loop->last), @endif @endforeach.@endif</p>
      <div class="grid-2" style="align-items:end">
        <label class="field"><span>Everything that’s</span><select name="what">
          <option value="dishes">Food ({{ $counts['dishes'] }} dishes)</option>
          <option value="drinks">Drinks ({{ $counts['drinks'] }})</option>
          @if ($counts['products'])<option value="products">Shop products ({{ $counts['products'] }})</option>@endif
        </select></label>
        <label class="field"><span>Set to</span><select name="rate">{!! $opts($g['rate']) !!}</select></label>
      </div>
      <button class="btn btn-ghost">Apply</button>
    </form>
  </div>
</div>
<script>
document.querySelectorAll('[data-reg]').forEach(function (i) { i.addEventListener('change', function () {
  var on = document.querySelector('[data-reg]:checked').value === '1';
  document.querySelectorAll('[data-isreg]').forEach(function (e) { e.hidden = !on; });
  document.querySelector('[data-notreg]').hidden = on;
}); });
</script>
@endsection
