@extends('layouts.app')
@section('title', __('Design studio'))
@section('heading', __('Design studio'))
@php use App\Support\DesignKit; $r = $restaurant; @endphp
@section('content')
<p class="muted" style="margin-top:0">{{ __('Make everything guests see look like yours. Each design starts from a template; change the colours, fonts, words and which parts show.') }}</p>
<div class="ds-grid">
  <a class="card ds-card" href="{{ route('app.design.brand', $r) }}">@include('partials.icon', ['name' => 'image'])<b>{{ __('Brand kit') }}</b><span>{{ __('Logo, photo, colours and fonts used across your designs.') }}</span></a>
  <a class="card ds-card" href="{{ route('app.design.edit', [$r, 'booking']) }}">@include('partials.icon', ['name' => 'globe'])<b>{{ __('Booking page and widget') }}</b><span>{{ isset($saved['booking']) ? (DesignKit::TEMPLATES['booking'][$saved['booking']->template]['name'] ?? __('Custom')) . ' template' : __('Classic template') }}</span></a>
  <a class="card ds-card" href="{{ route('app.design.edit', [$r, 'email']) }}">@include('partials.icon', ['name' => 'mail'])<b>{{ __('Email look') }}</b><span>{{ __(':v1 · confirmations, reminders, thank-yous, vouchers.', ['v1' => (isset($saved['email']) ? (DesignKit::TEMPLATES['email'][$saved['email']->template]['name'] ?? 'Custom') . ' template' : 'Classic template')]) }}</span></a>
  <a class="card ds-card" href="{{ route('app.design.messages', $r) }}">@include('partials.icon', ['name' => 'type'])<b>{{ __('Emails & texts: the words') }}</b><span>{{ __('Subjects, headings and messages, and your text messages.') }}</span></a>
  <a class="card ds-card" href="{{ route('app.design.edit', [$r, 'voucher']) }}">@include('partials.icon', ['name' => 'gift'])<b>{{ __('Gift vouchers') }}</b><span>{{ __(':v1 · the voucher guests print or show.', ['v1' => (isset($saved['voucher']) ? (DesignKit::TEMPLATES['voucher'][$saved['voucher']->template]['name'] ?? 'Custom') . ' template' : 'Classic template')]) }}</span></a>
</div>
<h2 id="print" style="margin-top:26px">{{ __('Print and QR codes') }}</h2>
<div class="ds-grid">
  <a class="card ds-card" href="{{ route('app.menu.prints', $r) }}">@include('partials.icon', ['name' => 'utensils'])<b>{{ __('Printable menus') }}</b><span>{{ $prints ? $prints . ' saved ' . ($prints === 1 ? 'design' : 'designs') : __('12 templates to start from') }}.</span></a>
  <a class="card ds-card" href="{{ route('app.design.edit', [$r, 'qrcard']) }}">@include('partials.icon', ['name' => 'qr'])<b>{{ __('Table QR cards') }}</b><span>{{ __('Scan to order, see the menu or book again. One card per table.') }}</span></a>
</div>
<div class="card" style="margin-top:16px">
  <h3 style="margin-top:0">{{ __('Posters') }}</h3>
  @if ($posters->isNotEmpty())
    <div class="blist" style="margin-bottom:14px">
      @foreach ($posters as $p)
        <a class="brow" style="grid-template-columns:1fr auto" href="{{ route('app.design.poster', [$r, $p]) }}"><div><b>{{ $p->name }}</b><br><small class="muted">{{ DesignKit::PURPOSES['poster'][$p->style['purpose'] ?? 'book'] ?? '' }} · {{ DesignKit::TEMPLATES['poster'][$p->template]['name'] ?? '' }} · {{ $p->style['paper'] ?? 'A4' }}</small></div><span class="btn btn-ghost btn-sm">{{ __('Edit') }}</span></a>
      @endforeach
    </div>
  @endif
  <form method="post" action="{{ route('app.design.posters.store', $r) }}" class="row" style="gap:8px;flex-wrap:wrap;align-items:end">@csrf
    <label class="field" style="margin:0"><span>{{ __('New poster for') }}</span><select name="purpose">@foreach (DesignKit::PURPOSES['poster'] as $pk => $pl)<option value="{{ $pk }}" @disabled($pk === 'order' && ! $r->allows('ordering'))>{{ $pl }}</option>@endforeach</select></label>
    <label class="field" style="margin:0"><span>{{ __('Starting template') }}</span><select name="template">@foreach (DesignKit::TEMPLATES['poster'] as $tk => $t)<option value="{{ $tk }}">{{ $t['name'] }}</option>@endforeach</select></label>
    <button class="btn btn-primary">{{ __('Create poster') }}</button>
  </form>
</div>
@endsection
