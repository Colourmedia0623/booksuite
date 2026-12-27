@php
  $who = $co['legal'] ? $co['legal'] . ($co['trading'] !== $co['legal'] ? __(', trading as ') . $co['trading'] : '') : $co['trading'];
  $bits = [];
  if ($co['number']) { $bits[] = __('a company registered in England and Wales (number ') . $co['number'] . ')'; }
  if ($co['address']) { $bits[] = __('registered office ') . $co['address']; }
  $line = $who . ($bits ? ', ' . implode(', ', $bits) : '') . '.';
  if ($co['ico']) { $line .= __(' We are registered with the Information Commissioner’s Office, registration number ') . $co['ico'] . '.'; }
@endphp
<p>{{ __(':v1 Email:', ['v1' => ($line)]) }} <a href="mailto:{{ $co['privacy_email'] }}">{{ $co['privacy_email'] }}</a>.</p>
