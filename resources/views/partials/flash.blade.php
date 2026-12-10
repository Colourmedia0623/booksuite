@if (session('ok'))<div class="notice notice-ok">@include('partials.icon', ['name' => 'check']) <span>{{ session('ok') }}</span></div>@endif
@if (session('warn'))<div class="notice notice-warn"><span>{{ session('warn') }}</span></div>@endif
@if ($errors->any())<div class="notice notice-err"><span>{{ $errors->first() }}</span></div>@endif
