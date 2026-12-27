@extends('layouts.app')
@section('title', __('Gift vouchers'))
@section('heading', __('Gift vouchers'))
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); @endphp
@section('actions')
  @if ($r->showsVouchers())<a class="btn btn-ghost" href="{{ route('public.vouchers', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'globe']) {{ __('Gift voucher page') }}</a>@endif
@endsection
@section('content')
<form method="get" class="card vfind">
  <label class="field" style="margin:0;flex:1"><span>{{ __('Redeem a voucher: type the code, or search by name or email') }}</span>
    <input name="q" value="{{ $q }}" class="input" placeholder="{{ __('e.g. ABCD-EFGH') }}" autofocus autocomplete="off" style="font-size:18px;letter-spacing:.06em"></label>
  <button class="btn btn-primary">{{ __('Find') }}</button>
</form>
<div class="stats" style="margin-top:16px">
  <div class="stat stat-1"><b>{{ \App\Models\Booking::money($stats['sold']) }}</b><span>{{ __('Vouchers sold') }}</span></div>
  <div class="stat stat-3"><b>{{ \App\Models\Booking::money($stats['redeemed']) }}</b><span>{{ __('Spent so far') }}</span></div>
  <div class="stat stat-2"><b>{{ \App\Models\Booking::money($stats['outstanding']) }}</b><span>{{ __('Still to be spent') }}</span></div>
  <div class="stat stat-4"><b>{{ $stats['active'] }}</b><span>{{ __('Active vouchers') }}</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card" style="padding:8px">
    @if ($list->isEmpty())
      <p class="muted" style="padding:14px;margin:0">{{ $q ? 'No vouchers match “' . $q . '”.' : __('No vouchers yet.') }}</p>
    @else
      <table class="dtable">
        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('For') }}</th><th>{{ __('Left') }}</th><th>{{ __('Status') }}</th></tr></thead>
        @foreach ($list as $v)
          <tr>
            <td><a href="{{ route('app.vouchers.show', [$r, $v]) }}"><b style="letter-spacing:.05em">{{ $v->code }}</b></a><div class="muted" style="font-size:12.5px">{{ $v->label() }} · {{ $v->created_at->format(\App\Support\Region::fmt('j M Y')) }}</div></td>
            <td>{{ $v->recipient_name ?: $v->buyer_name }}</td>
            <td>{{ $v->balance() }}</td>
            <td><span class="badge badge-{{ ['active' => 'confirmed', 'used' => 'completed', 'expired' => 'expired', 'cancelled' => 'cancelled'][$v->status] ?? 'pending' }}">{{ $v->statusLabel() }}</span></td>
          </tr>
        @endforeach
      </table>
      <div class="pager">{{ $list->links('partials.pager') }}</div>
    @endif
  </div>
  <div>
    <form class="card" method="post" action="{{ route('app.vouchers.store', $r) }}">@csrf
      <h2>{{ __('Sell a voucher in person') }}</h2>
      @if ($errors->any() && ! $errors->has('voucher_amounts'))<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
      <div class="grid-2">
        <label class="field"><span>{{ __('Value (') }}@cur)</span><input type="number" name="amount" min="1" max="2000" step="0.01" value="{{ old('amount', 50) }}" required></label>
        <label class="field"><span>{{ __('Paid by') }}</span><select name="paid_by"><option value="card">{{ __('Card at the till') }}</option><option value="cash">{{ __('Cash') }}</option><option value="free">{{ __('Free (gift from us)') }}</option></select></label>
      </div>
      <label class="field"><span>{{ __('Experience') }} <small>{{ __('(optional, e.g. Afternoon tea for two)') }}</small></span><input name="title" value="{{ old('title') }}" maxlength="120"></label>
      <div class="grid-2">
        <label class="field"><span>{{ __('Bought by') }}</span><input name="buyer_name" value="{{ old('buyer_name') }}" required maxlength="120"></label>
        <label class="field"><span>{{ __('Their email') }} <small>{{ __('(for a copy)') }}</small></span><input type="email" name="buyer_email" value="{{ old('buyer_email') }}" maxlength="190"></label>
        <label class="field"><span>{{ __('For') }} <small>{{ __('(optional)') }}</small></span><input name="recipient_name" value="{{ old('recipient_name') }}" maxlength="120"></label>
        <label class="field"><span>{{ __('Send to') }} <small>{{ __('(optional email)') }}</small></span><input type="email" name="recipient_email" value="{{ old('recipient_email') }}" maxlength="190"></label>
      </div>
      <label class="field"><span>{{ __('Message') }} <small>{{ __('(optional)') }}</small></span><input name="message" value="{{ old('message') }}" maxlength="500"></label>
      <button class="btn btn-primary">{{ __('Create voucher') }}</button>
    </form>
    @if ($mgr)
      <form class="card" method="post" action="{{ route('app.vouchers.settings', $r) }}" enctype="multipart/form-data">@csrf
        <h2>{{ __('Sell vouchers online') }}</h2>
        @unless ($stripeReady)<div class="notice notice-info">{{ __('Connect Stripe in') }} <a href="{{ route('app.settings.deposits', $r) }}">{{ __('Deposits') }}</a> {{ __('first: voucher payments go straight to your Stripe account.') }}</div>@endunless
        @if ($errors->has('voucher_amounts'))<div class="notice notice-warn">{{ $errors->first('voucher_amounts') }}</div>@endif
        <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="vouchers_on" value="1" @checked($s['vouchers_on'])> {{ __('Sell gift vouchers on my booking page') }}</label>
        <div class="grid-2">
          <label class="field"><span>{{ __('Amounts (') }}@cur)</span><input name="voucher_amounts" value="{{ $s['voucher_amounts'] }}" placeholder="25, 50, 75, 100"></label>
          <label class="field"><span>{{ __('Valid for') }}</span><select name="voucher_months">@foreach ([6, 12, 18, 24, 36] as $m)<option value="{{ $m }}" @selected((int) $s['voucher_months'] === $m)>{{ __(':v1 months', ['v1' => ($m)]) }}</option>@endforeach</select></label>
        </div>
        <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="voucher_custom" value="1" @checked($s['voucher_custom'])> {{ __('Let buyers choose their own amount (:v1 to :v2)', ['v1' => (\App\Support\Region::money(1000)), 'v2' => (\App\Support\Region::money(50000))]) }}</label>
        <label class="field"><span>{{ __('Experiences') }} <small>{{ __('(one per line: name | price)') }}</small></span><textarea name="voucher_experiences" rows="3" maxlength="2000" placeholder="{{ __('Afternoon tea for two | 45
Tasting menu for two | 120') }}">{{ $s['voucher_experiences'] }}</textarea></label>
        @php $vPhoto = $r->setting('voucher_photo') ? \Illuminate\Support\Facades\Storage::disk('public')->url($r->setting('voucher_photo')) : null; @endphp
        <div class="field"><span>{{ __('Photo on your gift voucher page') }} <small>{{ __('(optional: otherwise your booking page photo)') }}</small></span>
          <div class="row" style="gap:12px;align-items:center;flex-wrap:wrap">
            @if ($vPhoto)<img src="{{ $vPhoto }}" alt="" style="width:72px;height:84px;object-fit:cover;border-radius:10px">@endif
            <input type="file" name="voucher_photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif">
            @if ($vPhoto)<label class="check" style="margin:0"><input type="checkbox" name="remove_voucher_photo" value="1"> {{ __('Remove it') }}</label>@endif
          </div>
          @if ($errors->has('voucher_photo'))<small style="color:#b3141f">{{ $errors->first('voucher_photo') }}</small>@endif
        </div>
        <button class="btn btn-primary">{{ __('Save') }}</button>
        @if ($r->showsVouchers())<p class="muted" style="font-size:13px;margin:12px 0 0">{{ __('Your shop:') }} <a href="{{ route('public.vouchers', $r) }}" target="_blank" rel="noopener">{{ route('public.vouchers', $r) }}</a></p>@endif
      </form>
    @endif
  </div>
</div>
@endsection
