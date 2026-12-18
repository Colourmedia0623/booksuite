@extends('layouts.bare')
@section('title', 'Modules · ' . $r->name)
@section('content')
@php
  use App\Models\Restaurant;
  $planKey = $r->plan(); $planName = config('booksuite.plans.' . $planKey . '.name');
  $fo = $r->features ?? [];
@endphp
<div style="max-width:980px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px"><a class="brand" href="{{ route('admin.index') }}">@include('partials.logo') BookSuite admin</a><a class="btn btn-ghost" href="{{ route('admin.index') }}">All businesses</a></div>
  @include('partials.flash')
  <h1 style="margin:0 0 4px">{{ $r->name }}</h1>
  <p class="muted" style="margin:0 0 18px">{{ $r->town }} · on the <b>{{ $planName }}</b> plan{{ $r->trial_ends_at?->isFuture() ? ' (free trial to ' . $r->trial_ends_at->format('j M') . ')' : '' }}{{ $r->comped ? ' · free access' : '' }}.
    “Follow plan” uses whatever the plan includes; “On” and “Off” override the plan for this business only, and stay in place if they change plan.</p>
  @php $demoAt = \App\Support\DemoReset::savedAt($r); @endphp
  <div class="card row" style="gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:18px">
    <div style="flex:1;min-width:260px"><b>Demo business</b><br><small class="muted">@if ($demoAt)Starting point saved {{ $demoAt->timezone('Europe/London')->format('j M Y, H:i') }}. Its team see a “Reset demo” button that puts everything back to this point.@else Save how this business looks now as a starting point. Its team then get a “Reset demo” button, for sales demos.@endif</small></div>
    <form method="post" action="{{ route('admin.demo.save', $r) }}" data-confirm="Save {{ $r->name }} as it is now as the demo starting point?">@csrf<button class="btn btn-sm {{ $demoAt ? 'btn-ghost' : 'btn-primary' }}">{{ $demoAt ? 'Save again from now' : 'Make it a demo' }}</button></form>
    @if ($demoAt)<form method="post" action="{{ route('admin.demo.forget', $r) }}">@csrf<button class="btn btn-ghost btn-sm">Stop being a demo</button></form>@endif
    @php $isTest = (bool) $r->setting('stripe_test'); @endphp
    <div style="flex-basis:100%;height:1px;background:var(--line)"></div>
    <div style="flex:1;min-width:260px"><b>Test property</b> @if ($isTest)<span class="badge badge-pending">Test payments</span>@endif<br><small class="muted">Takes test card payments only (card 4242 4242 4242 4242), through the shared demo Stripe account, even when BookSuite is live. Demos are test properties automatically.</small></div>
    <form method="post" action="{{ route('admin.demo.test', $r) }}">@csrf<input type="hidden" name="on" value="{{ $isTest ? 0 : 1 }}"><button class="btn btn-sm {{ $isTest ? 'btn-ghost' : 'btn-primary' }}">{{ $isTest ? 'Stop test payments' : 'Make it a test property' }}</button></form>
  </div>
  <form method="post" action="{{ route('admin.features.save', $r) }}">@csrf
    <div class="card" style="padding:8px 18px">
      <table class="dtable afeat">
        <thead><tr><th>Module and feature</th><th>Plan includes it</th><th>Setting</th><th>Result</th></tr></thead>
        @php
          $groups = collect(\App\Support\Modules::LIST)->map(fn ($m, $mk) => ['name' => $m[0], 'desc' => $m[1], 'keys' => $m[3]]);
          $used = $groups->pluck('keys')->flatten()->all();
          $groups['extras'] = ['name' => 'Extras', 'desc' => 'Sold on their own.', 'keys' => array_values(array_diff(array_keys(Restaurant::FEATURES), $used))];
        @endphp
        @foreach ($groups as $gk => $grp)
          <tr class="afeat-mod"><td colspan="4"><b>{{ $grp['name'] }}</b>@if ($gk !== 'extras') <span class="pill {{ \App\Support\Modules::on($r, $gk) ? 'pill-ok' : 'pill-off' }}">{{ \App\Support\Modules::on($r, $gk) ? 'Module on' : 'Module off' }}</span>@endif<div class="muted" style="font-size:12.5px;font-weight:400">{{ $grp['desc'] }}</div></td></tr>
        @if ($gk === 'catering')
          <tr>
            <td><b>Table bookings</b><div class="muted" style="font-size:13px">Switch off for a business that doesn’t take table bookings, such as a takeaway. Its calendar, floor plan and table booking page are hidden.</div></td>
            <td>—</td>
            <td><div class="seg seg-sm" role="radiogroup" aria-label="Table bookings">
              @foreach (['on' => 'On', 'off' => 'Off'] as $v => $t)<label><input type="radio" name="tables" value="{{ $v }}" @checked(($r->takesTables() ? 'on' : 'off') === $v)> {{ $t }}</label>@endforeach
            </div></td>
            <td>@if ($r->takesTables())<span class="pill pill-ok">On</span>@else<span class="pill pill-off">Off</span>@endif</td>
          </tr>
        @endif
        @foreach (array_intersect_key(Restaurant::FEATURES, array_flip($grp['keys'])) as $k => [$label, $desc])
          @php $state = $r->featureState($k); $inPlan = $r->planAllows($k); @endphp
          <tr>
            <td><b>{{ $label }}</b><div class="muted" style="font-size:13px">{{ $desc }}</div></td>
            <td>{{ $inPlan ? 'Yes' : 'No' }}</td>
            <td><div class="seg seg-sm" role="radiogroup" aria-label="{{ $label }}">
              @foreach (['plan' => 'Follow plan', 'on' => 'On', 'off' => 'Off'] as $v => $t)
                <label><input type="radio" name="f[{{ $k }}]" value="{{ $v }}" @checked($state === $v)> {{ $t }}</label>
              @endforeach
            </div></td>
            <td>@if ($r->allows($k))<span class="pill pill-ok">On</span>@else<span class="pill pill-off">Off</span>@endif</td>
          </tr>
        @endforeach
        @endforeach
      </table>
    </div>
    <div class="card" style="margin-top:16px">
      <h2>Limits</h2>
      <p class="muted" style="font-size:13px;margin-top:-4px">Leave blank to follow the plan. Enter 0 for unlimited.</p>
      <div class="grid-2" style="max-width:520px">
        <label class="field"><span>Tables <small>(plan: {{ config('booksuite.plans.' . $planKey . '.limits.tables') ?? 'unlimited' }})</small></span><input type="number" name="limits[tables]" min="0" max="1000" value="{{ $fo['limits']['tables'] ?? '' }}"></label>
        <label class="field"><span>Staff logins <small>(plan: {{ config('booksuite.plans.' . $planKey . '.limits.staff') ?? 'unlimited' }})</small></span><input type="number" name="limits[staff]" min="0" max="1000" value="{{ $fo['limits']['staff'] ?? '' }}"></label>
        <label class="field"><span>Tills <small>(plan: {{ config('booksuite.plans.' . $planKey . '.limits.tills') ?? 'unlimited' }})</small></span><input type="number" name="limits[tills]" min="0" max="1000" value="{{ $fo['limits']['tills'] ?? '' }}"></label>
      </div>
      <label class="field"><span>Note <small>(only BookSuite staff see this, e.g. why a feature was switched on)</small></span><input name="note" maxlength="500" value="{{ $fo['note'] ?? '' }}"></label>
      @if (! empty($fo['by']))<p class="muted" style="font-size:13px">Last changed by {{ $fo['by'] }} on {{ \Illuminate\Support\Carbon::parse($fo['at'])->format('j M Y, H:i') }}.</p>@endif
      <div class="row" style="gap:8px"><button class="btn btn-primary">Save features</button><button type="button" class="btn btn-ghost" onclick="this.form.querySelectorAll('input[value=plan]').forEach(function(i){i.checked=true});this.form.querySelectorAll('input[type=number]').forEach(function(i){i.value=''})">Reset everything to the plan</button></div>
    </div>
  </form>
  @php $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST); @endphp
  <form class="card" method="post" action="{{ route('admin.subdomain', $r) }}" id="address">@csrf
    <h2>Web address</h2>
    <p class="muted" style="margin-top:0">The venue’s own BookSuite address. Its booking page shows at the address itself, its menu at /menu, takeaway at /order, and so on.</p>
    <div class="row" style="gap:6px;align-items:center;flex-wrap:nowrap"><span>https://</span><input class="input" name="subdomain" value="{{ old('subdomain', $r->setting('subdomain')) }}" maxlength="40" pattern="[a-z0-9-]{2,40}" placeholder="e.g. saffronandember" style="max-width:260px"><span>.{{ $base }}</span></div>
    @error('subdomain')<p class="err">{{ $message }}</p>@enderror
    @if ($r->ownAddress())<p style="margin:10px 0 0">Now: <a href="{{ $r->ownAddress() }}" target="_blank" rel="noopener">{{ $r->ownAddress() }}</a></p>@endif
    <p class="muted" style="font-size:13px">Before it works: the name needs a DNS record pointing to the server (a * record covers every venue), and a security certificate on the server. Leave empty to remove the address.</p>
    <button class="btn btn-primary">Save address</button>
  </form>
</div>
@endsection
