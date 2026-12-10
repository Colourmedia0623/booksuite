@extends('mail.layout', ['heading' => 'Welcome to BookSuite', 'sender' => $r->name])
@section('body')
<p>Hi,</p>
<p>{{ $by->name }} has added you to <b>{{ $r->name }}</b> on BookSuite as {{ $role === 'owner' ? 'an owner' : 'a ' . $role }}.</p>
<p>{{ $new ? 'Choose a password to get started:' : 'Log in with your usual details:' }}</p>
<p><a href="{{ $link }}" style="display:inline-block;background:#6d4aff;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px">{{ $new ? 'Set my password' : 'Log in' }}</a></p>
@endsection
