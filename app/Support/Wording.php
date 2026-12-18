<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * The words in guest emails and text messages. Restaurants can change them in Design → Emails & texts;
 * fill-ins like {name} are swapped for the real details when the message is sent.
 */
class Wording
{
    public const BOOKING_FILLS = ['name' => 'Guest’s name', 'restaurant' => 'Your restaurant', 'date' => 'Date, e.g. Sat 14 Dec', 'time' => 'Time, e.g. 7:30pm', 'party' => 'Number of people', 'who' => 'e.g. Table for 4', 'when' => 'e.g. Saturday 14 December at 7:30pm'];

    /** Emails: subject, heading (the big line) and text (the paragraph under it). */
    public const EMAILS = [
        'confirmed' => ['label' => 'Booking confirmed', 'when' => 'When a booking is made or confirmed', 'fills' => 'booking',
            'subject' => 'Booking confirmed: {restaurant}, {date}, {time}', 'heading' => 'You’re booked! {who}, {when}.', 'text' => ''],
        'requested' => ['label' => 'Booking request received', 'when' => 'When you approve bookings yourself', 'fills' => 'booking',
            'subject' => 'Booking request sent to {restaurant}', 'heading' => 'Request sent: {who}, {when}.', 'text' => '{restaurant} will confirm by email. Until then it isn’t final.'],
        'reminder' => ['label' => 'Reminder', 'when' => 'Before the booking (set in Booking rules)', 'fills' => 'booking',
            'subject' => 'Reminder: {restaurant}, {date}, {time}', 'heading' => 'See you soon: {who}, {when}.', 'text' => 'Please let us know you’re still coming. If your plans have changed, cancel so someone else can have the table.'],
        'preorder' => ['label' => 'Choose your food', 'when' => 'Set menu bookings', 'fills' => 'booking',
            'subject' => 'Choose your food for {restaurant}, {date}', 'heading' => 'Please choose your food: {who}, {when}.', 'text' => 'Choose a dish from each course for everyone in your group, so the kitchen can have it ready. You can change it until 24 hours before.'],
        'cancelled_by_you' => ['label' => 'Guest cancelled', 'when' => 'When a guest cancels', 'fills' => 'booking',
            'subject' => 'Booking cancelled: {restaurant}', 'heading' => 'Your booking for {when} is cancelled.', 'text' => 'We hope to see you another time.'],
        'cancelled_by_venue' => ['label' => 'You cancelled', 'when' => 'When you cancel a booking', 'fills' => 'booking',
            'subject' => '{restaurant} has cancelled your booking', 'heading' => 'Sorry, we’ve had to cancel your booking for {when}.', 'text' => 'Please get in touch if you’d like to rebook.'],
        'thanks' => ['label' => 'Thank you', 'when' => 'The day after a visit', 'fills' => 'booking',
            'subject' => 'Thanks for visiting {restaurant}', 'heading' => 'Thank you for coming in.', 'text' => 'We hope you enjoyed it and we’d love to see you again.'],
        'waitlist' => ['label' => 'Table available (waitlist)', 'when' => 'When a table comes up for someone on the waitlist', 'fills' => ['name' => 'Guest’s name', 'restaurant' => 'Your restaurant', 'party' => 'Number of people', 'when' => 'Day and time'],
            'subject' => 'A table has come up at {restaurant}', 'heading' => 'Good news: a table for {party} has come up on {when}.', 'text' => 'You were on our waitlist. Tables go to whoever books first, so if you’d still like it, book now.'],
        'voucher_gift' => ['label' => 'Gift voucher received', 'when' => 'The voucher, to the person it’s for', 'fills' => ['name' => 'Their name', 'from' => 'Who it’s from', 'restaurant' => 'Your restaurant', 'value' => 'Value, e.g. £50'],
            'subject' => '{from} has sent you a gift voucher for {restaurant}', 'heading' => '{from} has sent you a gift voucher for {restaurant}.', 'text' => ''],
        'voucher_own' => ['label' => 'Gift voucher bought', 'when' => 'To the buyer, when they keep the voucher themselves', 'fills' => ['name' => 'Buyer’s name', 'restaurant' => 'Your restaurant', 'value' => 'Value'],
            'subject' => 'Your gift voucher for {restaurant}', 'heading' => 'Thank you. Here’s your gift voucher for {restaurant}.', 'text' => 'Print it or forward this email to the lucky person.'],
        'order_placed' => ['label' => 'Order received', 'when' => 'Table and collection orders', 'fills' => ['name' => 'Guest’s name', 'number' => 'Order number', 'restaurant' => 'Your restaurant'],
            'subject' => 'Order #{number} at {restaurant}', 'heading' => 'Thanks! Order #{number} is in.', 'text' => ''],
        'order_ready' => ['label' => 'Order ready', 'when' => 'Collection orders, if there’s no mobile number', 'fills' => ['number' => 'Order number', 'restaurant' => 'Your restaurant'],
            'subject' => 'Your order #{number} is ready', 'heading' => 'Order #{number} is ready to collect.', 'text' => ''],
        'order_out' => ['label' => 'Delivery on its way', 'when' => 'Delivery orders, if there’s no mobile number', 'fills' => ['number' => 'Order number', 'restaurant' => 'Your restaurant'],
            'subject' => 'Your order #{number} is on its way', 'heading' => 'Order #{number} is on its way.', 'text' => ''],
        'order_sent' => ['label' => 'Shop order sent', 'when' => 'Shop orders sent by post', 'fills' => ['number' => 'Order number', 'restaurant' => 'Your restaurant'],
            'subject' => 'Your order #{number} from {restaurant} is on its way', 'heading' => 'Order #{number} is on its way.', 'text' => 'It’s packed and with the courier. Here’s how to track it.'],
        'order_refunded' => ['label' => 'Order refunded', 'when' => 'When you refund a shop order', 'fills' => ['number' => 'Order number', 'restaurant' => 'Your restaurant'],
            'subject' => 'Refund for order #{number}, {restaurant}', 'heading' => 'We’ve refunded order #{number}.', 'text' => 'Card refunds take a few days to reach your account. Anything paid by gift voucher is back on the voucher.'],
        'enquiry_ack' => ['label' => 'Group enquiry received', 'when' => 'When someone sends a group enquiry', 'fills' => ['name' => 'Their name', 'party' => 'Number of people', 'date' => 'Date', 'restaurant' => 'Your restaurant'],
            'subject' => 'We’ve got your enquiry, {restaurant}', 'heading' => 'Thanks for your enquiry for {party} on {date}.', 'text' => 'We’ll check what we can do and email you back soon. If anything changes, just reply to this email.'],
    ];

    /** Texts. need = fill-ins that must stay (the link or reply instructions). */
    public const SMS = [
        'confirm' => ['label' => 'Booking confirmed', 'when' => 'Online bookings, if text messages are on', 'fills' => ['restaurant' => 'Your restaurant', 'party' => 'People', 'date' => 'Date', 'time' => 'Time', 'link' => 'Link to manage the booking'], 'need' => ['link'],
            'text' => "{restaurant}: you're booked for {party} on {date} at {time}. Manage: {link}"],
        'reminder' => ['label' => 'Reminder', 'when' => 'Before the booking', 'fills' => ['restaurant' => 'Your restaurant', 'party' => 'People', 'date' => 'Date', 'time' => 'Time', 'reply' => 'How to confirm or cancel'], 'need' => ['reply'],
            'text' => "{restaurant}: see you {date} at {time} (table for {party}). {reply}"],
        'waitlist' => ['label' => 'Table available (waitlist)', 'when' => 'When a table comes up', 'fills' => ['restaurant' => 'Your restaurant', 'party' => 'People', 'when' => 'Day and time', 'link' => 'Link to book'], 'need' => ['link'],
            'text' => "{restaurant}: a table for {party} has come up on {when}. First to book gets it: {link}"],
        'order_ready' => ['label' => 'Order ready', 'when' => 'Collection orders', 'fills' => ['restaurant' => 'Your restaurant', 'number' => 'Order number'], 'need' => [],
            'text' => "{restaurant}: your order #{number} is ready to collect."],
        'order_out' => ['label' => 'Delivery on its way', 'when' => 'Delivery orders', 'fills' => ['restaurant' => 'Your restaurant', 'number' => 'Order number'], 'need' => [],
            'text' => "{restaurant}: your order #{number} is on its way."],
        'reply_yes' => ['label' => 'Reply: confirmed', 'when' => 'When a guest texts back Y', 'fills' => ['restaurant' => 'Your restaurant', 'date' => 'Date', 'time' => 'Time'], 'need' => [],
            'text' => "{restaurant}: thanks, you're confirmed for {date} at {time}."],
        'reply_cancel' => ['label' => 'Reply: cancelled', 'when' => 'When a guest texts back C', 'fills' => ['restaurant' => 'Your restaurant', 'date' => 'Date', 'time' => 'Time'], 'need' => [],
            'text' => "{restaurant}: your booking for {date} at {time} is cancelled. Thanks for letting us know."],
    ];

    public static function fillsFor(array $def): array
    {
        return $def['fills'] === 'booking' ? self::BOOKING_FILLS : $def['fills'];
    }

    /** One email's words (subject, heading, text) with fill-ins swapped. */
    public static function email(Restaurant $r, string $key, array $vars): array
    {
        $def = self::EMAILS[$key];
        $mine = ((array) ($r->setting('wording') ?? []))[$key] ?? [];
        $out = [];
        foreach (['subject', 'heading', 'text'] as $part) {
            if ($part === 'text') {
                $t = array_key_exists('text', $mine) ? (string) $mine['text'] : $def['text'];
            } else {
                $t = isset($mine[$part]) && trim((string) $mine[$part]) !== '' ? (string) $mine[$part] : $def[$part];
            }
            $out[$part] = self::fill($t, $vars);
        }
        return $out;
    }

    public static function sms(Restaurant $r, string $key, array $vars): string
    {
        $mine = ((array) ($r->setting('sms_wording') ?? []))[$key] ?? '';
        $t = trim((string) $mine) !== '' ? (string) $mine : self::SMS[$key]['text'];
        return self::plain(trim(preg_replace('/\s+/', ' ', self::fill($t, $vars))));
    }

    public static function fill(string $text, array $vars): string
    {
        $map = [];
        foreach ($vars as $k => $v) {
            $map['{' . $k . '}'] = (string) $v;
        }
        return strtr($text, $map);
    }

    /** Curly quotes and dashes make a text cost more (it switches to Unicode), so send plain ones. */
    public static function plain(string $s): string
    {
        return strtr($s, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...', "\u{00A0}" => ' ']);
    }

    /** Variables for an email or text about a booking. */
    public static function bookingVars(\App\Models\Booking $b): array
    {
        return ['name' => $b->name, 'restaurant' => $b->restaurant->name, 'date' => $b->starts_at->format(\App\Support\Region::fmt('D j M', $b->restaurant)), 'time' => $b->starts_at->format('g:ia'), 'party' => $b->party, 'who' => $b->who(), 'when' => $b->when()];
    }

    /** GSM-7 characters (the cheap kind). */
    private const GSM = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€";

    /** [characters, texts it will take, unicode?] */
    public static function segments(string $s): array
    {
        $uni = false;
        foreach (mb_str_split($s) as $ch) {
            if (mb_strpos(self::GSM, $ch) === false) {
                $uni = true;
                break;
            }
        }
        $len = $uni ? mb_strlen($s) : mb_strlen($s) + preg_match_all('/[\^{}\\\\\[~\]|€]/u', $s);
        $parts = $uni ? ($len <= 70 ? 1 : (int) ceil($len / 67)) : ($len <= 160 ? 1 : (int) ceil($len / 153));
        return [$len, max(1, $parts), $uni];
    }

    /** How to greet someone by name: "Chris" for "Chris Marshall", but a group or titled name in full ("The Nakamura party", "Dr Patel"). */
    public static function greetName(string $name): string
    {
        $name = trim($name);
        $words = preg_split('/\s+/', $name);
        if (count($words) < 2) {
            return $name;
        }
        $first = mb_strtolower(rtrim($words[0], '.'));
        if (in_array($first, ['the', 'mr', 'mrs', 'ms', 'miss', 'mx', 'dr', 'prof', 'sir', 'lady', 'lord'], true) || preg_match('/\b(party|family|group|team|ltd|limited|club)\b/i', $name) || str_contains($name, '&')) {
            return $name;
        }
        return $words[0];
    }
}
