@extends('layouts.app')
@section('title', __('Barcode labels'))
@section('heading', __('Stock'))
@php use App\Models\Booking; $r = $restaurant; $missing = $items->where('sell_on_till', true)->filter(fn ($i) => ! $i->code)->count(); @endphp
@section('content')
@include('app.stock.tabs')
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>{{ __('Barcode labels') }}</h2>
    <p class="muted" style="margin-top:-4px;font-size:13.5px">{{ __('Print labels for products you sell on the till (deli jars, cakes, merchandise) so they can be scanned. Choose how many of each, then print on label sheets or a label printer.') }}</p>
    @if ($missing)
      <form method="post" action="{{ route('app.stock.labels.codes', $r) }}" class="notice notice-info" style="display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap">@csrf
        <span>{{ __(':v1 :v2 sold on the till :v3 no barcode.', ['v1' => ($missing), 'v2' => ($missing === 1 ? 'product' : 'products'), 'v3' => ($missing === 1 ? 'has' : 'have')]) }}</span>
        <button class="btn btn-ghost btn-sm">{{ __('Make in-store barcodes') }}</button>
      </form>
    @endif
    <table class="dtable" data-labels>
      <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Barcode') }}</th><th>{{ __('Price') }}</th><th style="width:90px">{{ __('Labels') }}</th></tr></thead>
      <tbody>
      @forelse ($items as $i)
        <tr>
          <td><b>{{ $i->name }}</b><br><small class="muted">{{ $cats[$i->category] ?? '' }}</small></td>
          <td>{{ $i->code ?: '—' }}</td>
          <td>{{ $i->sell_price_pence !== null ? Booking::money((int) $i->sell_price_pence) : '—' }}</td>
          <td>@if ($i->code)<input type="number" min="0" max="500" value="0" style="width:70px" data-label="{{ json_encode(['name' => $i->name, 'code' => $i->code, 'price' => $i->sell_price_pence !== null ? Booking::money((int) $i->sell_price_pence) : '']) }}">@endif</td>
        </tr>
      @empty
        <tr><td colspan="4" class="muted">{{ __('No products sold on the till yet. Tick “Sell it on the till” on a stock item to add one.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="card">
    <h2>{{ __('Print') }}</h2>
    <label class="field"><span>{{ __('Labels') }}</span><select data-sheet>
      <option value="a4">{{ __('A4 sheet, 24 labels (63.5 × 33.9 mm, e.g. Avery L7159)') }}</option>
      <option value="a4-65">{{ __('A4 sheet, 65 labels (38.1 × 21.2 mm, e.g. Avery L7651)') }}</option>
      <option value="roll">{{ __('Label printer roll (50 × 25 mm)') }}</option>
    </select></label>
    <label class="switch"><input type="checkbox" data-showprice checked> {{ __('Show the price') }}</label>
    <div class="row" style="gap:8px;margin-top:12px"><button type="button" class="btn btn-ghost" data-allone>{{ __('One of each') }}</button><button type="button" class="btn btn-primary" data-print>{{ __('Print labels') }}</button></div>
    <p class="muted" style="font-size:12.5px;margin-top:12px">{{ __('In the print window, set margins to “None” and scale to 100%. Barcodes starting with 2 are in-store codes that only your tills read.') }}</p>
  </div>
</div>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js" integrity="sha384-Kk5SjBOKprEnGfyBWfD2zROFd1Cu8kwOXxG2GIhYPcoDL2rBJS9P8Ud1ZMy4412a" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
(function () {
  var inputs = document.querySelectorAll('[data-label]');
  document.querySelector('[data-allone]').addEventListener('click', function () { inputs.forEach(function (i) { i.value = 1; }); });
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function fmt(code) { return /^\d{13}$/.test(code) ? 'EAN13' : (/^\d{8}$/.test(code) ? 'EAN8' : (/^\d{12}$/.test(code) ? 'UPC' : 'CODE128')); }
  document.querySelector('[data-print]').addEventListener('click', function () {
    if (!window.JsBarcode) { alert('The barcode maker didn’t load. Check the internet connection and try again.'); return; }
    var sheet = document.querySelector('[data-sheet]').value, price = document.querySelector('[data-showprice]').checked, labels = [];
    inputs.forEach(function (i) { var n = Math.min(500, +i.value || 0), d = JSON.parse(i.getAttribute('data-label')); for (var k = 0; k < n; k++) { labels.push(d); } });
    if (!labels.length) { alert('Choose how many labels to print.'); return; }
    var L = { 'a4': { cols: 3, w: 63.5, h: 33.9, gx: 2.5, top: 12.9, left: 7.2, bh: 34, fs: 9 }, 'a4-65': { cols: 5, w: 38.1, h: 21.2, gx: 2.5, top: 10.7, left: 4.7, bh: 20, fs: 6.5 }, 'roll': { cols: 1, w: 50, h: 25, gx: 0, top: 0, left: 0, bh: 26, fs: 7.5 } }[sheet];
    var html = labels.map(function (d) {
      var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      try { JsBarcode(svg, d.code, { format: fmt(d.code), height: L.bh, width: 1.4, fontSize: 11, margin: 0, displayValue: true }); } catch (e) { JsBarcode(svg, d.code, { format: 'CODE128', height: L.bh, width: 1.2, fontSize: 11, margin: 0 }); }
      return '<div class="lab"><div class="nm">' + esc(d.name) + (price && d.price ? ' <b>' + esc(d.price) + '</b>' : '') + '</div>' + svg.outerHTML + '</div>';
    }).join('');
    var page = sheet === 'roll' ? '@page{size:50mm 25mm;margin:0}' : '@page{size:A4;margin:0}';
    var css = page + 'body{margin:0;font-family:Arial,sans-serif}.wrap{display:grid;grid-template-columns:repeat(' + L.cols + ',' + L.w + 'mm);column-gap:' + L.gx + 'mm;grid-auto-rows:' + L.h + 'mm;padding:' + L.top + 'mm 0 0 ' + L.left + 'mm}' +
      '.lab{box-sizing:border-box;padding:1.2mm 2mm;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;page-break-inside:avoid}' +
      '.nm{font-size:' + L.fs + 'pt;line-height:1.15;text-align:center;max-height:2.4em;overflow:hidden;margin-bottom:.8mm}.lab svg{max-width:100%;height:auto;max-height:' + (L.h - 9) + 'mm}' +
      (sheet === 'roll' ? '.lab{width:50mm;height:25mm;page-break-after:always}' : '');
    var w = window.open('', '_blank');
    if (!w) { alert('Allow pop-ups for BookSuite to print labels.'); return; }
    w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Labels</title><style>' + css + '</style></head><body><div class="wrap">' + html + '</div><script>window.onload=function(){window.print();}<\/script></body></html>');
    w.document.close();
  });
})();
</script>
@endpush
