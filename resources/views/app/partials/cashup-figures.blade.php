@php $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
<div class="zgrid">
  <section>
    <h3>{{ __('Payments taken') }}</h3>
    <table class="dtable ztable">
      @foreach ($methods as $k => $label)
        @php $x = $f['methods'][$k] ?? ['count' => 0, 'amount' => 0, 'tips' => 0]; @endphp
        <tr><td>{{ $label }} <small class="muted">× {{ $x['count'] }}</small></td><td>{{ $m($x['amount']) }}</td></tr>
        @if ($x['tips'])<tr class="sub"><td>{{ __('Tips by :v1', ['v1' => (strtolower($label))]) }}</td><td>{{ $m($x['tips']) }}</td></tr>@endif
      @endforeach
      <tr class="tot"><td>{{ __('Total taken') }}</td><td>{{ $m($f['taken']) }}</td></tr>
      <tr><td>{{ __('Tips (all)') }}</td><td>{{ $m($f['tips']) }}</td></tr>
    </table>
  </section>
  <section>
    <h3>{{ __('Sales') }}</h3>
    <table class="dtable ztable">
      <tr><td>{{ __('Bills closed') }}</td><td>{{ $f['sales']['bills'] }}</td></tr>
      <tr><td>{{ __('Covers') }}</td><td>{{ $f['sales']['covers'] }}</td></tr>
      <tr><td>{{ __('Gross sales') }}</td><td>{{ $m($f['sales']['gross']) }}</td></tr>
      <tr><td>{{ __('Discounts') }}</td><td>−{{ $m($f['sales']['discounts']) }}</td></tr>
      <tr><td>{{ __('Service charge') }}</td><td>{{ $m($f['sales']['service']) }}</td></tr>
      <tr class="tot"><td>{{ __('Net sales') }}</td><td>{{ $m($f['sales']['net']) }}</td></tr>
      @if ($f['sales']['per_cover'])<tr><td>{{ __('Average per cover') }}</td><td>{{ $m($f['sales']['per_cover']) }}</td></tr>@endif
    </table>
  </section>
  <section>
    <h3>{{ __('VAT') }}</h3>
    <table class="dtable ztable">
      <tr class="head"><td>{{ __('Rate') }}</td><td>{{ __('Sales inc. VAT') }}</td><td>{{ __('VAT') }}</td></tr>
      @forelse ($f['vat'] as $rate => $pair)
        <tr><td>{{ $rate }}%</td><td>{{ $m($pair[0]) }}</td><td>{{ $m($pair[1]) }}</td></tr>
      @empty
        <tr><td colspan="3" class="muted">{{ __('No sales.') }}</td></tr>
      @endforelse
    </table>
    <h3 style="margin-top:14px">{{ __('Voids') }}</h3>
    <table class="dtable ztable">
      <tr><td>{{ __('Items voided') }} <small class="muted">× {{ $f['voids']['count'] }}</small></td><td>{{ $m($f['voids']['amount']) }}</td></tr>
      <tr><td>{{ __('Bills cancelled') }}</td><td>{{ $f['cancelled'] }}</td></tr>
    </table>
  </section>
  <section>
    <h3>{{ __('Best sellers') }}</h3>
    <table class="dtable ztable">
      @forelse ($f['top'] as $t)
        <tr><td>{{ $t['qty'] }}× {{ $t['name'] }}</td><td>{{ $m($t['amount']) }}</td></tr>
      @empty
        <tr><td class="muted">{{ __('Nothing sold yet.') }}</td></tr>
      @endforelse
    </table>
    @isset($f['orders'])
      <h3 style="margin-top:14px">{{ __('Paid through BookSuite') }} <small class="muted">{{ __('(not in this till)') }}</small></h3>
      <table class="dtable ztable">
        <tr><td>{{ __('Online orders') }} <small class="muted">× {{ $f['orders']['online']['count'] }}</small></td><td>{{ $m($f['orders']['online']['amount']) }}</td></tr>
        <tr><td>{{ __('Kiosk orders') }} <small class="muted">× {{ $f['orders']['kiosk']['count'] }}</small></td><td>{{ $m($f['orders']['kiosk']['amount']) }}</td></tr>
      </table>
    @endisset
  </section>
</div>
