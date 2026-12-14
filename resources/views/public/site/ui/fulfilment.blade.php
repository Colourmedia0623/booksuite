<div class="ui ui-board" aria-hidden="true">
  <div class="ui-head"><b>Orders</b><span>Live</span></div>
  <div class="ui-cols">
    @foreach (['New' => [['#214', 'Table 6', '2 items'], ['#215', 'Collection 18:30', '4 items']], 'Cooking' => [['#211', 'Delivery LA12', '3 items'], ['#212', 'Table 2', '5 items']], 'Ready' => [['#209', 'Collection', '2 items']]] as $col => $os)
      <div><small>{{ $col }}</small>@foreach ($os as [$n, $w, $c])<p><b>{{ $n }}</b><span>{{ $w }}</span><em>{{ $c }}</em></p>@endforeach</div>
    @endforeach
  </div>
</div>
