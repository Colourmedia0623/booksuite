@extends('mail.layout', ['heading' => ($kind === 'cancelled' ? 'Booking cancelled' : ($b->status === 'pending' ? 'Booking to confirm' : 'New booking')), 'sender' => 'BookSuite'])
@section('body')
<p style="font-size:18px;font-weight:700">{{ $b->name }} · {{ $b->who() }}<br>{{ $b->when() }}</p>
<p>{{ $b->table ? 'Table ' . $b->table->name : 'No table assigned yet' }} · {{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</p>
<p>@if ($b->phone)Phone: {{ $b->phone }}<br>@endif @if ($b->email)Email: {{ $b->email }}@endif</p>
@if ($b->notes)<p style="background:#fcf5e8;padding:10px 14px;border-radius:10px">✎ {{ $b->notes }}</p>@endif
@if ($b->deposit_pence)<p>Deposit {{ \App\Models\Booking::money($b->deposit_pence) }}: {{ $b->paid ?: 'not paid' }}</p>@endif
<p><a href="{{ route('app.diary', [$r, 'day' => $b->starts_at->format('Y-m-d'), 'open' => $b->id]) }}" style="display:inline-block;background:#5f6d52;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px">{{ $b->status === 'pending' ? 'Confirm or decline' : 'Open the diary' }}</a></p>
@endsection
