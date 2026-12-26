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
        if ((\App\Support\Wording::EMAILS[$kind]['fills'] ?? null) !== 'booking') {
            return;
        }
        $vars = \App\Support\Wording::bookingVars($b);
        $w = \App\Support\Wording::email($r, $kind, $vars);
        if ($b->email && ($kind !== 'reminder' || $r->setting('email_reminders'))) {
            $this->mail($b->email, $w['subject'], 'mail.diner', ['b' => $b->fresh(['restaurant']), 'r' => $r, 'kind' => $kind, 'w' => $w], $r->setting('notify_email') ?: $r->email);
        }
        if ($kind === 'reminder' && $r->setting('sms_reminders') && $b->phone) {
            $ask = config('booksuite.sms_two_way') ? 'Reply Y to confirm or C to cancel.' : 'Confirm or cancel: ' . $b->manageUrl() . '?confirm=1';
            $this->sms($b, 'reminder', \App\Support\Wording::sms($r, 'reminder', $vars + ['reply' => $ask]));
        }
        if ($kind === 'confirmed' && $r->setting('sms_reminders') && $b->phone && in_array($b->source, Booking::ONLINE, true)) {
            $this->sms($b, 'confirm', \App\Support\Wording::sms($r, 'confirm', $vars + ['link' => $b->manageUrl()]));
        }
    }

    /** Order received: a receipt to the guest if they gave an email. */
    public function orderPlaced(\App\Models\Order $o): void
    {
        try {
            \App\Support\Push::venue($o->restaurant, 'New order #' . $o->number . ($o->shop_id ? ' (shop)' : ''), trim($o->name . ' · ' . $o->total()), ['type' => $o->shop_id || $o->type === 'post' ? 'shop-order' : 'order', 'id' => $o->id]);
        } catch (\Throwable $e) {
            report($e);
        }
        if ($o->email) {
            $r = $o->restaurant;
            $w = \App\Support\Wording::email($r, 'order_placed', ['name' => $o->name, 'number' => $o->number, 'restaurant' => $r->name]);
            $this->mail($o->email, $w['subject'], 'mail.order', ['o' => $o->load('items'), 'r' => $r, 'kind' => 'placed', 'w' => $w], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** A shop order sent by post: an email with the tracking. */
    public function orderSent(\App\Models\Order $o): void
    {
        if ($o->email) {
            $r = $o->restaurant;
            $w = \App\Support\Wording::email($r, 'order_sent', ['number' => $o->number, 'restaurant' => $r->name]);
            $this->mail($o->email, $w['subject'], 'mail.order', ['o' => $o->load('items'), 'r' => $r, 'kind' => 'sent', 'w' => $w], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** One sub-order of a split order sent: which items, where to and the tracking. */
    public function parcelSent(\App\Models\Order $o, \App\Models\OrderParcel $p): void
    {
        if ($o->email) {
            $r = $o->restaurant;
            $w = \App\Support\Wording::email($r, 'order_sent', ['number' => $p->number(), 'restaurant' => $r->name]);
            $this->mail($o->email, $w['subject'], 'mail.order', ['o' => $o->load('items'), 'r' => $r, 'kind' => 'sent', 'w' => $w, 'parcel' => $p], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** A shop checkout left unpaid: their basket, a link back, once. */
    public function shopReminder(\App\Models\Order $o): void
    {
        $r = $o->restaurant;
        $this->mail($o->email, 'Your basket at ' . $r->name . ' is still waiting', 'mail.shop-note', ['r' => $r, 'o' => $o, 'kind' => 'basket',
            'heading' => 'You left something in your basket', 'text' => 'Your order from ' . ($o->shop?->name ?? $r->name) . ' isn’t paid for yet, so it hasn’t been sent to us. Everything’s still here if you’d like it.',
            'button' => ['Finish my order', route('public.shop.resume', [$r, $o->token])]], $r->setting('notify_email') ?: $r->email);
    }

    /** "It's back": a sold-out product they asked about can be bought again. */
    public function backInStock(\App\Models\StockAlert $a, \App\Models\MenuItem $p): void
    {
        $r = $p->restaurant;
        $shop = \App\Models\Shop::where('restaurant_id', $r->id)->where('visible', true)->get()->first(fn ($s) => $p->collections()->whereIn('collections.id', $s->collectionIds())->exists());
        $url = $shop ? route('public.shop.product', [$r, $shop->slug, $p->id]) : route('public.shop', $r);
        $this->mail($a->email, $p->name . ' is back at ' . $r->name, 'mail.shop-note', ['r' => $r, 'o' => null, 'kind' => 'back',
            'heading' => $p->name . ' is back in stock', 'text' => 'You asked us to tell you. It’s back in our shop now, while it lasts.', 'button' => ['See it in the shop', $url], 'photo' => $p->photoUrl()],
            $r->setting('notify_email') ?: $r->email);
    }

    public function orderRefunded(\App\Models\Order $o): void
    {
        if ($o->email) {
            $r = $o->restaurant;
            $w = \App\Support\Wording::email($r, 'order_refunded', ['number' => $o->number, 'restaurant' => $r->name]);
            $this->mail($o->email, $w['subject'], 'mail.order', ['o' => $o->load('items'), 'r' => $r, 'kind' => 'refunded', 'w' => $w], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** Collection order ready: text if we can, otherwise email. */
    public function orderReady(\App\Models\Order $o): void
    {
        if (! in_array($o->type, ['collection', 'delivery', 'kiosk'], true)) {
            return;
        }
        $r = $o->restaurant;
        $key = $o->type === 'delivery' ? 'order_out' : 'order_ready';
        $text = \App\Support\Wording::sms($r, $key, ['restaurant' => $r->name, 'number' => $o->number]);
        if ($o->phone && $r->allows('sms') && self::e164($o->phone, \App\Support\Region::dial($r))) {
            $this->smsTo($r, $o->phone, $key, $text);
            return;
        }
        if ($o->email) {
            $w = \App\Support\Wording::email($r, $key, ['number' => $o->number, 'restaurant' => $r->name]);
            $this->mail($o->email, $w['subject'], 'mail.order', ['o' => $o, 'r' => $r, 'kind' => 'ready', 'w' => $w], $r->setting('notify_email') ?: $r->email);
        }
    }

    /** New group enquiry: tell the restaurant, and let the guest know it arrived. */
    public function enquiryReceived(\App\Models\Enquiry $e): void
    {
        $r = $e->restaurant;
        try {
            \App\Support\Push::venue($r, 'New enquiry: ' . $e->name, ($e->kind && $e->kind !== 'dining' ? ucfirst($e->kind) . ', ' : '') . $e->party . ' people, ' . $e->date->format(\App\Support\Region::fmt('D j M')), ['type' => 'enquiry', 'id' => $e->id]);
        } catch (\Throwable $ex) {
            report($ex);
        }
        $to = $r->setting('notify_email') ?: $r->email;
        if ($to) {
            $this->mail($to, ($e->kind && $e->kind !== 'dining' ? ucfirst($e->kind) . ' enquiry: ' : 'Group enquiry: ') . "{$e->party} people, " . $e->date->format(\App\Support\Region::fmt('D j M')) . " ({$e->name})", 'mail.enquiry-venue', ['e' => $e, 'r' => $r, 'kind' => 'venue'], $e->email);
        }
        $w = \App\Support\Wording::email($r, 'enquiry_ack', ['name' => $e->name, 'party' => $e->party, 'date' => $e->date->format(\App\Support\Region::fmt('l j F')), 'restaurant' => $r->name]);
        $this->mail($e->email, $w['subject'], 'mail.enquiry', ['e' => $e, 'r' => $r, 'kind' => 'ack', 'w' => $w], $to);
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
        $w = \App\Support\Wording::email($r, 'preorder', \App\Support\Wording::bookingVars($b));
        $this->mail($b->email, $w['subject'], 'mail.diner', ['b' => $b, 'r' => $r, 'kind' => 'preorder', 'w' => $w], $r->setting('notify_email') ?: $r->email);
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
            $w = $kind === 'receipt_own' ? \App\Support\Wording::email($r, 'voucher_own', ['name' => $v->buyer_name, 'restaurant' => $r->name, 'value' => $v->value()]) : null;
            $this->mail($v->buyer_email, $w ? $w['subject'] : "Thanks for buying a gift voucher for {$r->name}", 'mail.voucher', ['v' => $v, 'r' => $r, 'kind' => $kind, 'w' => $w], $reply);
        }
        if (! $v->recipient_email) {
            $v->forceFill(['sent_at' => now()])->save();
        }
        $to = $r->setting('notify_email') ?: $r->email;
        if ($to && $v->paid_by === 'online') {
            $this->mail($to, "Gift voucher sold: {$v->value()} ({$v->code})", 'mail.voucher-venue', ['v' => $v, 'r' => $r, 'kind' => 'venue']);
        }
    }

    /** The gift itself, to the recipient. */
    public function voucherSend(\App\Models\Voucher $v): void
    {
        $r = $v->restaurant;
        $w = \App\Support\Wording::email($r, 'voucher_gift', ['name' => $v->recipient_name ?: 'there', 'from' => $v->buyer_name ?: 'Someone', 'restaurant' => $r->name, 'value' => $v->value()]);
        $this->mail($v->recipient_email, $w['subject'], 'mail.voucher', ['v' => $v, 'r' => $r, 'kind' => 'gift', 'w' => $w], $r->setting('notify_email') ?: $r->email);
        $v->forceFill(['sent_at' => now()])->save();
    }

    public function venue(Booking $b, string $kind): void
    {
        $r = $b->restaurant;
        try {
            \App\Support\Push::venue($r, ($kind === 'cancelled' ? 'Cancelled: ' : ($b->status === 'pending' ? 'To confirm: ' : 'New booking: ')) . $b->name,
                $b->who() . ', ' . $b->starts_at->format(\App\Support\Region::fmt('D j M g:ia')), ['type' => 'booking', 'id' => $b->id]);
        } catch (\Throwable $e) {
            report($e);
        }
        $to = $r->setting('notify_email') ?: $r->email ?: $r->stripeEmail();
        if (! $to) {
            return;
        }
        $prefix = $kind === 'cancelled' ? 'Cancelled' : ($b->status === 'pending' ? 'To confirm' : 'New booking');
        $this->mail($to, "{$prefix}: {$b->name}, {$b->party}, " . $b->starts_at->format(\App\Support\Region::fmt('D j M g:ia')), 'mail.venue', ['b' => $b, 'r' => $r, 'kind' => $kind]);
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
        $to = self::e164($phone, \App\Support\Region::dial($r));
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
        $to = self::e164($b->phone, \App\Support\Region::dial($b->restaurant));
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
    /** A phone number in international form. Numbers starting 0 get the restaurant's country code (+44, +353…). */
    public static function e164(?string $phone, ?string $dial = null): ?string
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
            return '+' . ($dial ?? \App\Support\Region::dial()) . substr($p, 1);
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
