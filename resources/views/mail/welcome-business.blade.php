@extends('mail.layout', ['heading' => 'Your BookSuite account is ready', 'sender' => 'BookSuite'])
@section('body')
<p>Hi {{ \Illuminate\Support\Str::before($u->name, ' ') }},</p>
<p>We’ve set up <b>{{ $r->name }}</b> on BookSuite for you{{ $mods ? ', with ' . implode(', ', $mods) : '' }}.</p>
<p>Choose a password to log in. You’ll then see a short, step-by-step set-up guide for each part.</p>
<p><a href="{{ $link }}" style="display:inline-block;background:#5f6d52;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px">Choose my password</a></p>
<p style="font-size:13px;color:#6f7468">This link works once and lasts 14 days. After that, log in at {{ route('login') }} with {{ $u->email }}, or use “Forgotten your password?”.</p>
<p>If you need a hand, just reply to this email.</p>
<p>{{ $by->name }}<br>BookSuite</p>
@endsection
