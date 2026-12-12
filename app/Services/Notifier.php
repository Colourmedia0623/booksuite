<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails and text messages to diners and restaurants.
 */
class Notifier
{
    public function newBooking(Booking $b): void
    {
        $this->diner($b, $b->status === 'pending' ? 'requested' : 'confirmed');
        $this->venue($b, 'new');
    }

    /** Email (and, for reminders, text) to the diner. */
    public function diner(Booking $b, string $kind): void
    {
        $r = $b->restaurant;
        $subjects = [
            'confirmed' => "Booking confirmed: {$r->name}, " . $b->starts_at->format('D j M, g:ia'),
            'requested' => "Booking request sent to {$r->name}",
            'reminder' => "Reminder: {$r->name}, " . $b->starts_at->format('D j M, g:ia'),
            'cancelled_by_you' => "Booking cancelled: {$r->name}",
            'cancelled_by_venue' => "{$r->name} has cancelled your booking",
            'thanks' => "Thanks for visiting {$r->name}",
            'waitlist' => "A table has come up at {$r->name}",
        ];
        if (! isset($subjects[$kind])) {
            return;
        }
        if ($b->email && ($kind !== 'reminder' || $r->setting('email_reminders'))) {
            $this->mail($b->email, $subjects[$kind], 'mail.diner', ['b' => $b->fresh(['restaurant']), 'r' => $r, 'kind' => $kind], $r->setting('notify_email') ?: $r->email);
        }
        if ($kind === 'reminder' && $r->setting('sms_reminders') && $b->phone) {
            $ask = config('booksuite.sms_two_way') ? 'Reply Y to confirm or C to cancel.' : 'Confirm or cancel: ' . $b->manageUrl() . '?confirm=1';
            $this->sms($b, 'reminder', "{$r->name}: see you " . $b->starts_at->format('D j M \a\t g:ia') . " (table for {$b->party}). {$ask}");
        }
        if ($kind === 'confirmed' && $r->setting('sms_reminders') && $b->phone && in_array($b->source, Booking::ONLINE, true)) {
            $this->sms($b, 'confirm', "{$r->name}: you're booked for {$b->party} on " . $b->starts_at->format('D j M \a\t g:ia') . '. Manage: ' . $b->manageUrl());
        }
    }

    /** Order received: a receipt to the guest if they gave an email. */
    public function orderPlaced(\App\Models\Order $o): void
    {
        if ($o->email) {
            $r = $o->restaurant;
            $this->mail($o->email, "Order #{$o->number} at {$r->name}", 'mail.order', ['o' => $o->load('items'), 'r' => $r, 'kind' => 'placed'], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** Collection order ready: text if we can, otherwise email. */
    public function orderReady(\App\Models\Order $o): void
    {
        if ($o->type !== 'collection') {
            return;
        }
        $r = $o->restaurant;
        $text = "{$r->name}: your order #{$o->number} is ready to collect.";
        if ($o->phone && $r->allows('sms') && self::e164($o->phone)) {
            $this->smsTo($r, $o->phone, 'order_ready', $text);
            return;
        }
        if ($o->email) {
            $this->mail($o->email, "Your order #{$o->number} is ready", 'mail.order', ['o' => $o, 'r' => $r, 'kind' => 'ready'], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** New group enquiry: tell the restaurant, and let the guest know it arrived. */
    public function enquiryReceived(\App\Models\Enquiry $e): void
    {
        $r = $e->restaurant;
        $to = $r->setting('notify_email') ?: $r->email;
        if ($to) {
            $this->mail($to, "Group enquiry: {$e->party} people, " . $e->date->format('D j M') . " ({$e->name})", 'mail.enquiry', ['e' => $e, 'r' => $r, 'kind' => 'venue'], $e->email);
        }
        $this->mail($e->email, "We’ve got your enquiry, {$r->name}", 'mail.enquiry', ['e' => $e, 'r' => $r, 'kind' => 'ack'], $to);
    }

    /** Staff reply to an enquiry. The guest's reply goes straight to the restaurant. */
    public function enquiryReply(\App\Models\Enquiry $e, string $text, ?\App\Models\Menu $menu = null): void
    {
        $r = $e->restaurant;
        $this->mail($e->email, "Your group booking at {$r->name}", 'mail.enquiry', ['e' => $e, 'r' => $r, 'kind' => 'reply', 'text' => $text, 'menu' => $menu], $r->setting('notify_email') ?: $r->email);
    }

    /** Ask the organiser to choose everyone's food. */
    public function preorderRequest(Booking $b): void
    {
        if (! $b->email || ! $b->menu) {
            return;
        }
        $r = $b->restaurant;
        $this->mail($b->email, "Choose your food for {$r->name}, " . $b->starts_at->format('D j M'), 'mail.diner', ['b' => $b, 'r' => $r, 'kind' => 'preorder'], $r->setting('notify_email') ?: $r->email);
    }

    /** After payment (or issuing in person): the voucher to whoever should have it now, and a receipt to the buyer. */
    public function voucherIssued(\App\Models\Voucher $v): void
    {
        $r = $v->restaurant;
        $reply = $r->setting('notify_email') ?: $r->email;
        $later = $v->send_on && $v->send_on->isFuture() && $v->recipient_email;
        if ($v->recipient_email && ! $later) {
            $this->voucherSend($v);
        }
        if ($v->buyer_email) {
            $kind = $v->recipient_email ? ($later ? 'receipt_later' : 'receipt_sent') : 'receipt_own';
            $this->mail($v->buyer_email, $kind === 'receipt_own' ? "Your gift voucher for {$r->name}" : "Thanks for buying a gift voucher for {$r->name}", 'mail.voucher', ['v' => $v, 'r' => $r, 'kind' => $kind], $reply);
        }
        if (! $v->recipient_email) {
            $v->forceFill(['sent_at' => now()])->save();
        }
        $to = $r->setting('notify_email') ?: $r->email;
        if ($to && $v->paid_by === 'online') {
            $this->mail($to, "Gift voucher sold: {$v->value()} ({$v->code})", 'mail.voucher', ['v' => $v, 'r' => $r, 'kind' => 'venue']);
        }
    }

    /** The gift itself, to the recipient. */
    public function voucherSend(\App\Models\Voucher $v): void
    {
        $r = $v->restaurant;
        $this->mail($v->recipient_email, ($v->buyer_name ? $v->buyer_name . ' has sent you' : 'You’ve been sent') . " a gift voucher for {$r->name}", 'mail.voucher', ['v' => $v, 'r' => $r, 'kind' => 'gift'], $r->setting('notify_email') ?: $r->email);
        $v->forceFill(['sent_at' => now()])->save();
    }

    public function venue(Booking $b, string $kind): void
    {
        $r = $b->restaurant;
        $to = $r->setting('notify_email') ?: $r->email ?: $r->stripeEmail();
        if (! $to) {
            return;
        }
        $prefix = $kind === 'cancelled' ? 'Cancelled' : ($b->status === 'pending' ? 'To confirm' : 'New booking');
        $this->mail($to, "{$prefix}: {$b->name}, {$b->party}, " . $b->starts_at->format('D j M g:ia'), 'mail.venue', ['b' => $b, 'r' => $r, 'kind' => $kind]);
    }

    public function mail(string $to, string $subject, string $view, array $data, ?string $replyTo = null): void
    {
        try {
            Mail::send($view, $data, function ($m) use ($to, $subject, $replyTo) {
                $m->to($to)->subject($subject);
                if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                    $m->replyTo($replyTo);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('Email failed: ' . $e->getMessage(), ['to' => $to]);
        }
    }

    /** A text to any number on a restaurant's behalf (e.g. a waitlist offer). */
    public function smsTo(Restaurant $r, ?string $phone, string $kind, string $text): void
    {
        $to = self::e164($phone);
        if (! $to || ! $r->allows('sms')) {
            return;
        }
        $log = SmsMessage::create(['restaurant_id' => $r->id, 'booking_id' => null, 'to' => $to, 'kind' => $kind, 'body' => $text, 'status' => 'queued']);
        try {
            $sns = new \Aws\Sns\SnsClient(['region' => config('booksuite.sns_region', 'eu-west-2'), 'version' => '2010-03-31']);
            $res = $sns->publish([
                'PhoneNumber' => $to,
                'Message' => $text,
                'MessageAttributes' => self::smsAttributes(),
            ]);
            $log->update(['status' => 'sent', 'provider_id' => $res['MessageId'] ?? null]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }

    /** Sends a text through AWS SNS and logs it. */
    public function sms(Booking $b, string $kind, string $text): void
    {
        $to = self::e164($b->phone);
        if (! $to || ! $b->restaurant->allows('sms')) {
            return;
        }
        $log = SmsMessage::create(['restaurant_id' => $b->restaurant_id, 'booking_id' => $b->id, 'to' => $to, 'kind' => $kind, 'body' => $text, 'status' => 'queued']);
        try {
            $sns = new \Aws\Sns\SnsClient(['region' => config('booksuite.sns_region', 'eu-west-2'), 'version' => '2010-03-31']);
            $res = $sns->publish([
                'PhoneNumber' => $to,
                'Message' => $text,
                'MessageAttributes' => self::smsAttributes(),
            ]);
            $log->update(['status' => 'sent', 'provider_id' => $res['MessageId'] ?? null]);
            if ($kind === 'reminder') {
                $b->update(['sms_reminded_at' => now()]);
            }
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => substr($e->getMessage(), 0, 250)]);
        }
    }

    /** UK-first phone number to +44… form. */
    public static function e164(?string $phone): ?string
    {
        $p = preg_replace('/[^\d+]/', '', (string) $phone);
        if ($p === '') {
            return null;
        }
        if (str_starts_with($p, '+')) {
            return strlen($p) >= 11 ? $p : null;
        }
        if (str_starts_with($p, '00')) {
            return '+' . substr($p, 2);
        }
        if (str_starts_with($p, '0')) {
            return '+44' . substr($p, 1);
        }
        return strlen($p) >= 10 ? '+' . $p : null;
    }

    /** Sender: the two-way number when there is one (so guests can reply), otherwise the BookSuite name. */
    public static function smsAttributes(): array
    {
        $a = ['AWS.SNS.SMS.SMSType' => ['DataType' => 'String', 'StringValue' => 'Transactional']];
        if ($n = config('booksuite.sms_two_way_number')) {
            $a['AWS.MM.SMS.OriginationNumber'] = ['DataType' => 'String', 'StringValue' => $n];
        } else {
            $a['AWS.SNS.SMS.SenderID'] = ['DataType' => 'String', 'StringValue' => substr(preg_replace('/[^A-Za-z0-9]/', '', config('booksuite.sns_sender', 'BookSuite')), 0, 11)];
        }
        return $a;
    }
}
