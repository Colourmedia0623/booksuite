{{-- On a plan that includes every module (Pro): the modules, listed. Needs $key, the plan's key. --}}
@if (\App\Support\Addons::coversAll($key))
  <div class="plan-mods">
    <b>Every module and feature included</b>
    <div class="pm-list">@foreach (\App\Support\Modules::LIST as [$mName])<span>{{ $mName }}</span>@endforeach @foreach ((array) config('booksuite.addons.all_with_also', []) as $mName)<span>{{ $mName }}</span>@endforeach</div>
  </div>
  @once
  <style>
  .plan-mods { margin: -8px 0 22px; padding: 14px; border-radius: 14px; background: #f1f4ec; }
  .plan-mods b { display: block; font-size: 14px; margin-bottom: 8px; }
  .pm-list { display: flex; flex-wrap: wrap; gap: 6px; }
  .pm-list span { font-size: 12.5px; line-height: 1; padding: 6px 9px; border-radius: 999px; background: #fff; border: 1px solid #dfe5d6; color: #3b4a2e; }
  </style>
  @endonce
@endif
