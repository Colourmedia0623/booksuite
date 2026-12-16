@extends('layouts.app')
@section('title', 'Devices')
@section('heading', 'Devices')
@php
  use App\Models\Device;
  $r = $restaurant;
  $provName = \App\Services\CardMachines\CardMachines::PROVIDERS;
@endphp
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">Card machines, receipt printers and cash drawers, and kitchen and bar printers. Barcode scanners need no setting up: they type into the till like a keyboard.</p>

<div class="card">
  <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px"><h2 style="margin:0">Card machines</h2><a class="btn btn-ghost btn-sm" href="{{ route('app.cards', $r) }}">Set up card machines</a></div>
  <p class="muted" style="font-size:13.5px">The till sends the amount to the card machine, and the bill is marked paid when the guest taps their card. Stripe Terminal, SumUp and Dojo.</p>
  @forelse ($readers as $cr)
    <div class="dev-row"><span class="dev-ic">@include('partials.icon', ['name' => 'card'])</span><span><b>{{ $cr->name }}</b><small>{{ $provName[$cr->provider] ?? ucfirst($cr->provider) }} · {{ $cr->till?->name ?? 'Any till' }}</small></span></div>
  @empty
    <p class="muted" style="margin:0">None yet.</p>
  @endforelse
  <details class="dev-more"><summary>Taking cards on an iPhone</summary>
    <p>Tap to Pay on iPhone needs the card provider’s own app for now: take the card in the Stripe, SumUp or Dojo app, then choose “Card machine” on the till to record it. Or let the guest pay on their own phone: on the till, choose “Guest pays on their phone” and they scan the code.</p>
  </details>
</div>

<div class="card">
  <h2>Printers and cash drawers</h2>
  <p class="muted" style="font-size:13.5px;max-width:780px">A receipt printer for each till (or one they all share), with the cash drawer plugged into it. Kitchen and bar printers get each order as it’s sent; drinks go to the bar printer if there is one. With an Epson or Star network printer, BookSuite prints straight away and opens the drawer by itself. Any other printer prints through the device’s normal printing.</p>
  @forelse ($devices as $d)
    <details class="dev-row dev-edit" data-device='@json($d->forTill())'>
      <summary>
        <span class="dev-ic">@include('partials.icon', ['name' => $d->kind === 'receipt' ? 'print' : ($d->kind === 'bar' ? 'utensils' : 'kitchen')])</span>
        <span><b>{{ $d->name }}</b><small>{{ Device::KINDS[$d->kind] }} · {{ $d->kind === 'receipt' ? ($d->till?->name ?? 'Every till') : 'Every till' }} · {{ $d->connection === 'browser' ? 'Normal printing' : ucfirst($d->connection) . ' at ' . $d->address }}{{ $d->drawer ? ' · Cash drawer' : '' }}</small></span>
        <span class="dev-acts">
          <button type="button" class="btn btn-ghost btn-sm" data-test>Print a test</button>
          @if ($d->drawer && $d->connection !== 'browser')<button type="button" class="btn btn-ghost btn-sm" data-drawer>Open drawer</button>@endif
          <span class="btn btn-ghost btn-sm">Edit</span>
        </span>
      </summary>
      <p class="dev-msg" data-msg hidden></p>
      @if ($d->connection !== 'browser')<p class="muted" style="font-size:13px;margin:8px 0">First time on this tablet or PC? <a href="https://{{ $d->address }}/" target="_blank" rel="noopener">Open the printer’s page</a> and accept its security certificate, then come back and print a test.</p>@endif
      <form method="post" action="{{ route('app.settings.devices.update', [$r, $d]) }}" class="dev-form">@csrf
        @include('app.settings.device-form', ['d' => $d, 'tills' => $tills])
        <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">Save</button></div>
      </form>
      <form method="post" action="{{ route('app.settings.devices.remove', [$r, $d]) }}" data-confirm="Remove {{ $d->name }}?" style="margin-top:8px">@csrf<button class="btn btn-ghost btn-sm">Remove</button></form>
    </details>
  @empty
    <p class="muted" style="margin:0 0 6px">No printers yet. Without one, receipts and kitchen tickets print through the device’s normal printing.</p>
  @endforelse
</div>

<form class="card" method="post" action="{{ route('app.settings.devices.store', $r) }}">@csrf
  <h2>Add a printer</h2>
  @include('app.settings.device-form', ['d' => null, 'tills' => $tills])
  <button class="btn btn-primary">Add printer</button>
</form>

<div class="card">
  <h2>On the till</h2>
  <ul class="muted" style="font-size:13.5px;margin:0;padding-left:18px;line-height:1.7">
    <li>Paying by cash opens the drawer when staff press Paid.</li>
    <li>“No sale” at the top of the till opens the drawer without a sale. It needs a manager, and it’s noted in the <a href="{{ route('app.till.audit', $r) }}">till audit</a>.</li>
    <li>Choose whether to print a receipt every time, ask, or never, on each till in <a href="{{ route('app.tills', $r) }}">Tills &amp; cash-up</a>.</li>
  </ul>
</div>
<script src="{{ asset('assets/devices.js') }}?v={{ @filemtime(public_path('assets/devices.js')) }}"></script>
<script>
(function () {
  function msg(box, text, bad) { var m = box.querySelector('[data-msg]'); m.hidden = false; m.textContent = text; m.className = 'dev-msg ' + (bad ? 'bad' : 'good'); }
  var name = @json($r->name);
  document.querySelectorAll('[data-device]').forEach(function (box) {
    var d = JSON.parse(box.getAttribute('data-device'));
    var t = box.querySelector('[data-test]'), dr = box.querySelector('[data-drawer]');
    t && t.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation(); box.open = true;
      var html = '<h1>' + name.replace(/[<&]/g, '') + '</h1><div class="c">Test print</div><hr><div class="r"><span>' + d.name.replace(/[<&]/g, '') + '</span><span>' + new Date().toTimeString().slice(0, 5) + '</span></div><div class="r b big"><span>Total</span><span>£0.00</span></div><hr><div class="c">If you can read this, it works.</div>';
      msg(box, 'Printing…');
      BSPrint.send(d, html).then(function () { msg(box, d.connection === 'browser' ? 'Sent to this device’s printing.' : 'Printed. Check the printer.'); }).catch(function (er) { msg(box, er.message, true); });
    });
    dr && dr.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation(); box.open = true;
      msg(box, 'Opening…');
      BSPrint.drawer(d).then(function () { msg(box, 'The drawer should be open.'); }).catch(function (er) { msg(box, er.message, true); });
    });
  });
  document.querySelectorAll('.dev-fields').forEach(function (f) {
    function upd() {
      var kind = f.querySelector('[name=kind]').value, conn = f.querySelector('[name=connection]').value;
      f.querySelectorAll('[data-receipt]').forEach(function (x) { x.hidden = kind !== 'receipt'; });
      f.querySelectorAll('[data-net]').forEach(function (x) { x.hidden = conn === 'browser'; });
      var dw = f.querySelector('[data-drawer-note]'); if (dw) { dw.hidden = !(kind === 'receipt' && conn === 'browser'); }
    }
    f.addEventListener('change', upd); upd();
  });
})();
</script>
@endsection
