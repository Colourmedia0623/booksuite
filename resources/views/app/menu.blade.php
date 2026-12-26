@extends('layouts.app')
@section('title', 'Menu')
@section('heading', 'Menu')
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.menu.prints', $r) }}">@include('partials.icon', ['name' => 'list']) Printable menus</a>
  @if ($r->menuItems()->exists())<a class="btn btn-ghost" href="{{ $r->menuUrl() }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) View public menu</a>@endif
  @if ($mgr)
    <details class="mini"><summary class="btn btn-ghost">Page layout</summary>
      <div class="mini-pop" style="right:0;left:auto">
        <form method="post" action="{{ route('app.menu.layout', $r) }}">@csrf
          <p class="lbl" style="margin:0 0 6px">Your public menu page</p>
          <label class="check"><input type="radio" name="menu_layout" value="modern" @checked($r->setting('menu_layout') !== 'classic')> Photo beside the menu, like your shop (default)</label>
          <label class="check"><input type="radio" name="menu_layout" value="classic" @checked($r->setting('menu_layout') === 'classic')> Plain card</label>
          <button class="btn btn-primary btn-sm" style="margin-top:8px">Save</button>
        </form>
      </div>
    </details>
  @endif
@endsection
@section('content')
@if ($menus->isEmpty())
  <div class="card" style="text-align:center;padding:40px">
    <h2>Put your menu online</h2>
    <p class="muted" style="max-width:560px;margin:0 auto 18px">Dishes, prices, vegan and gluten-free labels and the 14 allergens, on a page that works on any phone. Guests can see it when they book, and you can print a QR code for the tables. Mark dishes sold out in one tap during service.</p>
    @if ($mgr)<form method="post" action="{{ route('app.menu.starter', $r) }}">@csrf<button class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) Start my menu</button></form>@endif
  </div>
  @if ($mgr)<div class="card" style="margin-top:16px">@include('app.partials.menu-import-form')</div>@endif
@else
  <div class="menu-tabs">
    @foreach ($menus as $m)
      <a href="{{ route('app.menu', [$r, 'menu' => $m->id]) }}" class="{{ $menu && $m->id === $menu->id ? 'on' : '' }}">{{ $m->name }}@if ($m->is_set) <small>(set{{ $m->set_price_pence ? ', ' . \App\Models\Booking::money($m->set_price_pence) : '' }})</small>@endif @unless ($m->visible) <small>(hidden)</small>@endunless</a>
    @endforeach
    @if ($mgr)
      <form method="post" action="{{ route('app.menu.store', $r) }}" class="menu-add">@csrf<input name="name" class="input" placeholder="New menu, e.g. Drinks" required maxlength="80"><button class="btn btn-ghost btn-sm">Add menu</button></form>
    @endif
  </div>
  @if ($mgr)
    <details class="card menu-import-box" style="margin-bottom:16px" @if ($errors->has('file')) open @endif>
      <summary style="cursor:pointer;font-weight:700">Upload a menu as a PDF or photo</summary>
      <div style="margin-top:12px">@include('app.partials.menu-import-form')</div>
    </details>
  @endif

  <div class="menu-layout">
    <div>
      @if ($mgr)
        <details class="card menu-settings">
          <summary><b>{{ $menu->name }}</b> settings</summary>
          <form method="post" action="{{ route('app.menu.update', [$r, $menu]) }}" style="margin-top:12px">@csrf
            <div class="grid-2">
              <label class="field"><span>Name</span><input name="name" value="{{ $menu->name }}" required maxlength="80"></label>
              <label class="field"><span>Note <small>(e.g. when it’s served)</small></span><input name="note" value="{{ $menu->note }}" maxlength="200" placeholder="Monday to Friday, 12 till 3"></label>
            </div>
            <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="visible" value="1" @checked($menu->visible)> Show on the public menu</label>
            <div class="grid-2" style="align-items:end">
              <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="is_set" value="1" @checked($menu->is_set)> Set menu: guests choose one dish from each section (for groups, events and pre-orders)</label>
              <label class="field"><span>Price per person (@cur)</span><input type="number" name="set_price" min="0" max="1000" step="0.5" value="{{ $menu->set_price_pence ? number_format($menu->set_price_pence / 100, 2, '.', '') : '' }}" placeholder="e.g. 35"></label>
            </div>
            <div class="row" style="justify-content:space-between">
              <span class="row"><button class="btn btn-primary btn-sm">Save</button>
                <button class="btn btn-ghost btn-sm" form="mv-up-{{ $menu->id }}">← Move left</button><button class="btn btn-ghost btn-sm" form="mv-dn-{{ $menu->id }}">Move right →</button></span>
              <button class="btn btn-danger btn-sm" form="del-menu">Delete menu</button>
            </div>
          </form>
          <form id="mv-up-{{ $menu->id }}" method="post" action="{{ route('app.menu.move', $r) }}">@csrf<input type="hidden" name="type" value="menu"><input type="hidden" name="id" value="{{ $menu->id }}"><input type="hidden" name="dir" value="up"></form>
          <form id="mv-dn-{{ $menu->id }}" method="post" action="{{ route('app.menu.move', $r) }}">@csrf<input type="hidden" name="type" value="menu"><input type="hidden" name="id" value="{{ $menu->id }}"><input type="hidden" name="dir" value="down"></form>
          <form id="del-menu" method="post" action="{{ route('app.menu.destroy', [$r, $menu]) }}" data-confirm="Delete {{ $menu->name }} and every dish on it?">@csrf</form>
        </details>
      @endif

      @foreach ($menu->sections as $sec)
        <div class="card menu-sec" id="section-{{ $sec->id }}">
          <div class="menu-sec-head">
            <div><h2 style="margin:0">{{ $sec->name }}</h2>@if ($sec->note)<small class="muted">{{ $sec->note }}</small>@endif</div>
            @if ($mgr)
              <div class="row">
                <a class="btn btn-primary btn-sm" href="{{ route('app.menu.items.create', [$r, 'section' => $sec->id]) }}">@include('partials.icon', ['name' => 'plus']) Add dish</a>
                <form method="post" action="{{ route('app.menu.move', $r) }}">@csrf<input type="hidden" name="type" value="section"><input type="hidden" name="id" value="{{ $sec->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move section up">↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move section down">↓</button></form>
                <details class="mini"><summary class="btn btn-ghost btn-sm">Edit</summary>
                  <div class="mini-pop">
                    <form method="post" action="{{ route('app.menu.sections.update', [$r, $sec]) }}" enctype="multipart/form-data">@csrf
                      <label class="field"><span>Section name</span><input name="name" value="{{ $sec->name }}" required maxlength="80"></label>
                      <label class="field"><span>Note</span><input name="note" value="{{ $sec->note }}" maxlength="200" placeholder="e.g. All served with bread"></label>
                      <div class="field"><span>Photo <small class="muted">(a wide picture shown above this section on your menu and order pages)</small></span>
                        @if ($sec->photoUrl())<img src="{{ $sec->photoUrl() }}" alt="" style="width:100%;max-height:120px;object-fit:cover;border-radius:10px;margin-bottom:6px"><label class="check" style="margin-bottom:6px"><input type="checkbox" name="remove_photo" value="1"> Remove photo</label>@endif
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></div>
                      <button class="btn btn-primary btn-sm">Save</button>
                    </form>
                    <form method="post" action="{{ route('app.menu.sections.destroy', [$r, $sec]) }}" data-confirm="Delete {{ $sec->name }} and its {{ $sec->items->count() }} dishes?" style="margin-top:8px">@csrf<button class="btn btn-danger btn-sm">Delete section</button></form>
                  </div>
                </details>
              </div>
            @endif
          </div>
          @if ($mgr && $sec->items->isNotEmpty() && $allSections->count() > 1)
            <details class="add-from">
              <summary class="btn btn-ghost btn-sm">@include('partials.icon', ['name' => 'copy']) Copy dishes to another menu</summary>
              <form method="post" action="{{ route('app.menu.items.copy', $r) }}" class="add-from-box">@csrf
                <label class="field"><span>Copy to</span><select name="section_id">@foreach ($allSections as $sx)@if ($sx->id !== $sec->id)<option value="{{ $sx->id }}">{{ $sx->menu->name }} › {{ $sx->name }}</option>@endif @endforeach</select></label>
                <div class="row" style="gap:10px;margin:4px 0 6px"><button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('form').querySelectorAll('input[type=checkbox]').forEach(function (c) { c.checked = true; })">Tick all</button></div>
                <div class="add-from-list">
                  @foreach ($sec->items as $o)
                    <label class="add-from-row"><input type="checkbox" name="items[]" value="{{ $o->id }}"> <span><b>{{ $o->name }}</b> <small class="muted">{{ $o->price() }}</small></span></label>
                  @endforeach
                </div>
                <div class="row" style="gap:8px;margin-top:10px;align-items:center"><button class="btn btn-primary btn-sm">Copy ticked dishes</button><small class="muted">Copies keep price, options, allergens, photo and stock recipe.</small></div>
              </form>
            </details>
          @endif
          @if ($mgr && $others->isNotEmpty())
            <details class="add-from">
              <summary class="btn btn-ghost btn-sm">@include('partials.icon', ['name' => 'plus']) Add dishes from your other menus</summary>
              <form method="post" action="{{ route('app.menu.items.copy', $r) }}" class="add-from-box" data-add-from>@csrf
                <input type="hidden" name="section_id" value="{{ $sec->id }}">
                <input class="input" type="search" placeholder="Search dishes…" data-add-search aria-label="Search dishes" style="margin-bottom:8px">
                <div class="add-from-list">
                  @foreach ($others as $group => $list)
                    <div class="add-from-group" data-group><div class="add-from-h">{{ $group }}</div>
                      @foreach ($list as $o)
                        <label class="add-from-row" data-name="{{ strtolower($o->name . ' ' . $o->description) }}"><input type="checkbox" name="items[]" value="{{ $o->id }}"> <span><b>{{ $o->name }}</b>@if ($o->description)<small class="muted"> · {{ \Illuminate\Support\Str::limit($o->description, 70) }}</small>@endif</span><span class="muted">{{ $o->price() }}</span></label>
                      @endforeach
                    </div>
                  @endforeach
                </div>
                <div class="row" style="gap:8px;margin-top:10px;align-items:center"><button class="btn btn-primary btn-sm">Add ticked dishes to {{ $sec->name }}</button><small class="muted">Copies keep price, options, allergens, photo and stock recipe. Change them here without affecting the original.</small></div>
              </form>
            </details>
          @endif
          @forelse ($sec->items as $it)
            <div class="dish {{ $it->available ? '' : 'soldout' }}">
              @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" class="dish-img" loading="lazy">@endif
              <div class="dish-main">
                <div class="dish-top"><b>{{ $it->name }}</b>
                  @foreach ($it->dietary ?? [] as $dk)<span class="diet" title="{{ \App\Models\MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ \App\Models\MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach
                  @unless ($it->available)<span class="badge badge-cancelled">Sold out</span>@endunless
                  @if ($it->on_menu_page === false)<span class="badge" title="Not shown on your website menu page">Not on menu page</span>@endif
                  @if ($it->takeaway === false && $r->allows('ordering'))<span class="badge" title="Can’t be ordered for collection or delivery">No takeaway</span>@endif
                </div>
                @if ($it->description)<div class="muted dish-desc">{{ $it->description }}</div>@endif
                <div class="dish-meta">
                  @if ($it->allergens)<span>Contains: {{ collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') }}</span>@else<span class="muted">No allergens ticked</span>@endif
                  @if ($it->options)<span>· {{ count($it->options) }} {{ count($it->options) === 1 ? 'option' : 'options' }}</span>@endif
                </div>
              </div>
              <div class="dish-price">{{ $it->price() }}</div>
              <div class="dish-acts">
                <form method="post" action="{{ route('app.menu.items.toggle', [$r, $it]) }}">@csrf<button class="btn btn-sm {{ $it->available ? 'btn-ghost' : 'btn-primary' }}">{{ $it->available ? 'Sold out' : 'Back on' }}</button></form>
                @if ($mgr)
                  <a class="btn btn-ghost btn-sm" href="{{ route('app.menu.items.edit', [$r, $it]) }}">Edit</a>
                  <form method="post" action="{{ route('app.menu.items.destroy', [$r, $it]) }}" data-confirm="Delete {{ $it->name }}? This can’t be undone.">@csrf<button class="btn btn-ghost btn-sm dish-del" aria-label="Delete {{ $it->name }}" title="Delete">@include('partials.icon', ['name' => 'trash'])</button></form>
                  @if ($allSections->count() > 1)
                    <details class="mini"><summary class="btn btn-ghost btn-sm">Copy to…</summary>
                      <div class="mini-pop">
                        <form method="post" action="{{ route('app.menu.items.copy', $r) }}">@csrf<input type="hidden" name="items[]" value="{{ $it->id }}">
                          <label class="field"><span>Also put {{ $it->name }} on</span><select name="section_id">@foreach ($allSections as $sx)@if ($sx->id !== $it->menu_section_id)<option value="{{ $sx->id }}">{{ $sx->menu->name }} › {{ $sx->name }}</option>@endif @endforeach</select></label>
                          <button class="btn btn-primary btn-sm">Copy</button>
                          <p class="muted" style="font-size:12.5px;margin:8px 0 0">The copy keeps the price, options, allergens, photo and stock. Change either one without touching the other.</p>
                        </form>
                      </div>
                    </details>
                  @endif
                  <form method="post" action="{{ route('app.menu.move', $r) }}">@csrf<input type="hidden" name="type" value="item"><input type="hidden" name="id" value="{{ $it->id }}"><button class="btn btn-ghost btn-sm" name="dir" value="up" aria-label="Move up">↑</button><button class="btn btn-ghost btn-sm" name="dir" value="down" aria-label="Move down">↓</button></form>
                @endif
              </div>
            </div>
          @empty
            <p class="muted" style="margin:6px 0 0">No dishes yet.</p>
          @endforelse
        </div>
      @endforeach
      @if ($mgr)
        <form class="card row" method="post" action="{{ route('app.menu.sections.store', [$r, $menu]) }}">@csrf<input class="input" name="name" placeholder="New section, e.g. Small plates" required maxlength="80" style="max-width:320px"><button class="btn btn-ghost">Add section</button></form>
      @endif
    </div>

    <aside>
      <div class="card">
        <h2>Share your menu</h2>
        <p class="muted" style="font-size:14px">Your menu page is linked from your booking page. Print the QR code for tables and the window.</p>
        <div class="row"><input class="input" readonly value="{{ $r->menuUrl() }}" onclick="this.select()" aria-label="Menu link"><button class="btn btn-ghost btn-sm" type="button" data-copy="{{ $r->menuUrl() }}">Copy</button></div>
        <div class="qr-box" data-qr="{{ $r->menuUrl() }}"></div>
        <button class="btn btn-ghost btn-sm" type="button" data-qr-print>Print QR code</button>
      </div>
      <div class="card">
        <h2>Allergens</h2>
        <p class="muted" style="font-size:14px;margin:0">Tick the allergens for every dish. Guests can hide dishes with an allergen on the public menu. The page also tells them to speak to staff before ordering, because recipes and suppliers change.</p>
      </div>
    </aside>
  </div>
@endif
<script>
document.querySelectorAll('[data-add-from]').forEach(function (f) {
  var q = f.querySelector('[data-add-search]');
  q.addEventListener('input', function () {
    var t = q.value.trim().toLowerCase();
    f.querySelectorAll('[data-name]').forEach(function (row) { row.hidden = !!t && row.getAttribute('data-name').indexOf(t) < 0; });
    f.querySelectorAll('[data-group]').forEach(function (g) { g.hidden = !g.querySelector('[data-name]:not([hidden])'); });
  });
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
});
</script>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
  (function () {
    var box = document.querySelector('[data-qr]');
    if (!box || !window.qrcode) { return; }
    var q = qrcode(0, 'M'); q.addData(box.getAttribute('data-qr')); q.make();
    box.innerHTML = q.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
    var btn = document.querySelector('[data-qr-print]');
    btn && btn.addEventListener('click', function () {
      var w = window.open('', '_blank');
      if (!w) { return; }
      w.document.write('<!doctype html><title>Menu QR code</title><style>body{font-family:system-ui,sans-serif;text-align:center;padding:40px}svg{width:320px;height:320px}h1{margin:0 0 6px}p{color:#555}</style><h1>' + @json($r->name) + '</h1><p>Scan to see our menu</p>' + box.innerHTML + '<p>' + box.getAttribute('data-qr') + '</p>');
      w.document.close(); w.focus(); setTimeout(function () { w.print(); }, 300);
    });
  })();
</script>
@endpush
