@extends('layouts.app')
@section('title', __('Offers & packages'))
@section('heading', __('Offers & packages'))
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $d = fn ($x) => $x?->format('Y-m-d'); @endphp
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">{{ __('Special offers come off automatically for any stay that fits. Promo codes only apply when a guest types the code. Packages are a room with extras at one price, shown as a choice next to the room on your booking page.') }}</p>

<div class="card">
  <h2>{{ __('Special offers and promo codes') }}</h2>
  @forelse ($promos as $p)
    @php $u = $used->get($p->id); @endphp
    <details class="unitrow"><summary><b>{{ $p->name }}</b> · {{ $p->summary() }} · {!! $p->code ? 'code <code>' . e($p->code) . '</code>' : '<span class="badge">Automatic</span>' !!}@if (! $p->active) <span class="badge">{{ __('Off') }}</span>@endif <small class="muted">{{ __('· used :v1:v2:v3', ['v1' => ($p->uses), 'v2' => ($p->max_uses ? ' of ' . $p->max_uses : ''), 'v3' => ($u ? ' · ' . $m($u->total) . ' booked' : '')]) }}</small></summary>
      <form method="post" action="{{ route('app.stays.promo.save', [$r, $p]) }}" style="padding:10px 0">@csrf @include('app.stays.promo-fields', ['p' => $p])
        <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">{{ __('Save') }}</button><button class="btn btn-ghost btn-sm" formaction="{{ route('app.stays.promo.delete', [$r, $p]) }}" onclick="return confirm('Delete this offer?')">{{ __('Delete') }}</button></div>
      </form>
    </details>
  @empty
    <p class="muted">{{ __('None yet. Try “January sale, 15% off”, or a code like WELCOME10 for your newsletter.') }}</p>
  @endforelse
  <details style="margin-top:10px" @if ($errors->any() && old('kind')) open @endif><summary class="btn btn-ghost btn-sm">{{ __('+ Add an offer or code') }}</summary>
    <form method="post" action="{{ route('app.stays.promo.add', $r) }}" style="margin-top:10px">@csrf @include('app.stays.promo-fields', ['p' => new \App\Models\StayPromo(['kind' => 'percent', 'min_nights' => 1, 'active' => true])])<button class="btn btn-primary btn-sm">{{ __('Add') }}</button></form>
  </details>
</div>

<div class="card" id="packages">
  <div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><h2 style="margin:0">{{ __('Packages') }}</h2>@if ($r->allows('packages'))<a class="btn btn-ghost btn-sm" href="{{ route('public.packages', $r) }}" target="_blank" rel="noopener">{{ __('Packages page') }}</a>@endif</div>
  @forelse ($packages as $p)
    @php $u = $pkgUsed->get($p->id); @endphp
    <details class="unitrow"><summary>@if ($p->photo)<img src="{{ asset('storage/' . $p->photo) }}" alt="" style="width:36px;height:24px;object-fit:cover;border-radius:4px;vertical-align:middle;margin-right:6px">@endif<b>{{ $p->name }}</b>{{ $p->discount ? ' · save ' . rtrim(rtrim(number_format($p->discount, 2), '0'), '.') . '%' : '' }}@if (! $p->active) <span class="badge">{{ __('Off') }}</span>@endif <small class="muted">{{ $u ? '· ' . $u->n . ' booked, ' . $m($u->total) : '' }}</small></summary>
      <form method="post" enctype="multipart/form-data" action="{{ route('app.stays.package.save', [$r, $p]) }}" style="padding:10px 0">@csrf @include('app.stays.package-fields', ['p' => $p])
        <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">{{ __('Save') }}</button><button class="btn btn-ghost btn-sm" formaction="{{ route('app.stays.package.delete', [$r, $p]) }}" onclick="return confirm('Delete this package?')">{{ __('Delete') }}</button></div>
      </form>
    </details>
  @empty
    <p class="muted">{{ __('None yet. Try “Dinner, bed & breakfast” (dinner each evening plus breakfast, save 10%) or a romantic break with champagne and flowers.') }}</p>
  @endforelse
  <details style="margin-top:10px"><summary class="btn btn-ghost btn-sm">{{ __('+ Add a package') }}</summary>
    <form method="post" enctype="multipart/form-data" action="{{ route('app.stays.package.add', $r) }}" style="margin-top:10px">@csrf @include('app.stays.package-fields', ['p' => new \App\Models\StayPackage(['min_nights' => 1, 'discount' => 10, 'active' => true])])<button class="btn btn-primary btn-sm">{{ __('Add') }}</button></form>
  </details>
</div>
@endsection
