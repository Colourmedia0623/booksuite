<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\SmsMessage;
use App\Services\Bookings;
use App\Services\Notifier;
use Aws\Sns\Message;
use Aws\Sns\MessageValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Guests' replies to reminder texts, delivered by AWS End User Messaging through Amazon SNS.
 * "Y" confirms, "C" cancels (the table is freed and offered to the waitlist).
 * Every message's signature is checked before anything is trusted.
 */
class SmsInboundController extends Controller
{
    public function __invoke(Request $request, Bookings $svc, Notifier $notify)
    {
        $data = json_decode($request->getContent(), true);
        if (! is_array($data)) {
            return response('Bad request', 400);
        }
        try {
            $message = new Message($data);
            if (! (new MessageValidator())->isValid($message)) {
                return response('Invalid signature', 403);
            }
        } catch (\Throwable) {
            return response('Invalid message', 400);
        }
        $topic = (string) config('booksuite.sms_inbound_topic');
        if ($topic === '' || ! hash_equals($topic, (string) $message['TopicArn'])) {
            return response('Unknown topic', 403);
        }
        if ($message['Type'] === 'SubscriptionConfirmation') {
            $url = (string) $message['SubscribeURL'];
            if (preg_match('#^https://sns\.[a-z0-9-]+\.amazonaws\.com/#', $url)) {
                Http::timeout(10)->get($url);
            }
            return response('OK');
        }
        if ($message['Type'] !== 'Notification') {
            return response('OK');
        }
        $n = json_decode((string) $message['Message'], true) ?: [];
        $this->handle((string) ($n['originationNumber'] ?? ''), (string) ($n['messageBody'] ?? ''), $svc, $notify);
        return response('OK');
    }

    /** Public so it can be tested without AWS. */
    public function handle(string $from, string $body, Bookings $svc, Notifier $notify): string
    {
        $from = Notifier::e164($from) ?? '';
        $word = strtoupper(trim(preg_replace('/[^A-Za-z]/', ' ', $body)));
        $word = explode(' ', $word)[0] ?? '';
        $action = match (true) {
            in_array($word, ['Y', 'YES', 'YEP', 'CONFIRM', 'OK'], true) => 'confirm',
            in_array($word, ['C', 'CANCEL', 'NO', 'N'], true) => 'cancel',
            default => 'none',
        };
        // The booking this reply is about: the latest one we texted this number about, still to come.
        $booking = null;
        if ($from !== '') {
            $ids = SmsMessage::where('to', $from)->whereNotNull('booking_id')->where('created_at', '>', now()->subDays(4))->orderByDesc('id')->pluck('booking_id');
            $booking = Booking::with('restaurant')->whereIn('id', $ids)->whereIn('status', ['confirmed', 'pending'])->get()
                ->filter(fn ($b) => $b->starts_at->gt($b->restaurant->wallNow()))->sortBy('starts_at')->first();
        }
        DB::table('sms_inbound')->insert([
            'restaurant_id' => $booking?->restaurant_id, 'booking_id' => $booking?->id, 'from' => mb_substr($from, 0, 40),
            'body' => mb_substr($body, 0, 1000), 'action' => $booking ? $action : 'unmatched', 'created_at' => now(), 'updated_at' => now(),
        ]);
        if (! $booking || $action === 'none') {
            Log::info('SMS reply not acted on', ['action' => $action, 'matched' => (bool) $booking]);
            if ($booking && $from !== '') {
                // Anything else a guest texts back goes to the restaurant's inbox (and the assistant, if it answers texts).
                $inbox = app(\App\Services\Inbox::class);
                $inbox->fromGuest($inbox->forPhone($booking->restaurant, $from, $booking->guest), $body);
                return 'inbox';
            }
            return $booking ? 'none' : 'unmatched';
        }
        $r = $booking->restaurant;
        if ($action === 'confirm') {
            $booking->update(['guest_confirmed_at' => now()]);
            $notify->smsTo($r, $from, 'reply', \App\Support\Wording::sms($r, 'reply_yes', \App\Support\Wording::bookingVars($booking)));
            return 'confirmed';
        }
        $svc->setStatus($booking, 'cancelled', 'diner');
        $notify->smsTo($r, $from, 'reply', \App\Support\Wording::sms($r, 'reply_cancel', \App\Support\Wording::bookingVars($booking)));
        return 'cancelled';
    }
}
