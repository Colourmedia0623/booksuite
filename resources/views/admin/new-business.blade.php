@extends('layouts.bare')
@section('title', 'Add a business · Admin')
@section('content')
<div style="max-width:760px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px"><a class="brand" href="{{ route('admin.index') }}">@include('partials.logo') BookSuite admin</a><a class="btn btn-ghost" href="{{ route('admin.index') }}">← All businesses</a></div>
  <form class="card" method="post" action="{{ route('admin.business.store') }}">@csrf
    <h1 style="margin-top:0">Add a business</h1>
    <p class="muted" style="margin-top:0">Set up a customer’s business and email the owner a link to choose a password. They’ll then see a step-by-step set-up guide for each module you switch on.</p>
    @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif
    <div class="grid-2">
      <label class="field"><span>Business name</span><input name="name" value="{{ old('name') }}" required maxlength="120" autofocus></label>
      <label class="field"><span>Town</span><input name="town" value="{{ old('town') }}" maxlength="80"></label>
      <label class="field"><span>Owner’s name</span><input name="owner_name" value="{{ old('owner_name') }}" required maxlength="120"></label>
      <label class="field"><span>Owner’s email <small class="muted">(their login)</small></span><input type="email" name="owner_email" value="{{ old('owner_email') }}" required maxlength="190"></label>
      <label class="field"><span>Phone <small class="muted">(optional)</small></span><input name="phone" value="{{ old('phone') }}" maxlength="40"></label>
    </div>
    <h2 style="margin:18px 0 6px">Modules</h2>
    <p class="muted" style="margin:0 0 10px;font-size:13.5px">Tables is always included. Tick what else they’ve bought. You can change this later under Modules.</p>
    <div class="nb-mods">
      @foreach (\App\Support\Modules::LIST as $k => $m)
        <label class="nb-mod {{ $k === 'catering' ? 'fixed' : '' }}"><input type="checkbox" name="modules[]" value="{{ $k }}" @checked($k === 'catering' || in_array($k, old('modules', []), true)) @disabled($k === 'catering')><span><b>{{ $m[0] }}</b><small>{{ \Illuminate\Support\Str::limit($m[1], 90) }}</small></span></label>
      @endforeach
    </div>
    <label class="check" style="margin-top:14px"><input type="checkbox" name="comped" value="1" @checked(old('comped'))> Free access (no subscription needed)</label>
    <label class="check" style="margin-top:6px"><input type="checkbox" name="send" value="1" @checked(old('send', true))> Email the owner their login link now</label>
    <button class="btn btn-primary btn-lg" style="margin-top:16px">Add business</button>
  </form>
</div>
<style>.nb-mods { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; } .nb-mod { display: flex; gap: 10px; align-items: flex-start; border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; cursor: pointer; background: #fff; } .nb-mod.fixed { opacity: .75; } .nb-mod span { display: grid; gap: 2px; } .nb-mod small { color: var(--ink-3); font-size: 12px; line-height: 1.35; } .nb-mod input { margin-top: 3px; }</style>
@endsection
