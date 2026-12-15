<?php

namespace App\Support;

use App\Models\FunctionBooking;

/**
 * The couple's planning tools in their portal: a checklist by month, their suppliers by category, and a budget.
 * Stored on the booking's "planner": {budget, tasks: {key: done}, own: [{id, text, when, done}], suppliers: [...], meals: [...]}.
 */
class WeddingPlan
{
    /** Supplier categories, for the couple's own list and the venue's recommendations. */
    public const CATEGORIES = [
        'venue' => 'Venue', 'ceremony' => 'Registrar or celebrant', 'photo' => 'Photographer', 'video' => 'Videographer',
        'catering' => 'Catering', 'cake' => 'Cake', 'bar' => 'Mobile bar', 'flowers' => 'Flowers', 'styling' => 'Decor and styling',
        'music' => 'Band or DJ', 'entertainment' => 'Entertainment', 'photobooth' => 'Photo booth', 'toastmaster' => 'Toastmaster',
        'stationery' => 'Invitations and stationery', 'favours' => 'Favours', 'dress' => 'Wedding dress', 'bridesmaids' => 'Bridesmaid dresses',
        'suits' => 'Suits', 'accessories' => 'Accessories', 'rings' => 'Rings and jewellery', 'hair' => 'Hair and make-up',
        'transport' => 'Transport', 'rooms' => 'Rooms for guests', 'marquee' => 'Marquee', 'loos' => 'Toilet hire', 'planner' => 'Wedding planner',
        'stag' => 'Stag and hen', 'honeymoon' => 'Honeymoon', 'insurance' => 'Insurance', 'other' => 'Something else',
    ];

    public const STATUSES = ['looking' => 'Looking', 'booked' => 'Booked', 'paid' => 'Paid in full'];

    /** When a task of your own is best done, in months before the day. */
    public const WHEN = [12 => 'A year or more before', 9 => '9 months before', 6 => '6 months before', 3 => '3 months before', 1 => 'The month before', 0 => 'The last few weeks'];

    /** Groups for the budget, each with the categories in it and a colour for its card. */
    public const GROUPS = [
        'venue' => ['Venue and ceremony', '#eef3e8', ['venue', 'ceremony', 'marquee', 'loos', 'planner', 'insurance']],
        'attire' => ['Outfits, rings and beauty', '#f9e4e4', ['dress', 'bridesmaids', 'suits', 'accessories', 'rings', 'hair']],
        'photo' => ['Photos and film', '#fbeef3', ['photo', 'video', 'photobooth']],
        'decor' => ['Flowers and styling', '#fbf8e3', ['flowers', 'styling', 'favours']],
        'music' => ['Music and entertainment', '#f5e6f7', ['music', 'entertainment', 'toastmaster']],
        'stationery' => ['Stationery', '#f3e3df', ['stationery']],
        'food' => ['Food, drink and cake', '#eceef9', ['catering', 'cake', 'bar']],
        'travel' => ['Transport and rooms', '#e4e6f6', ['transport', 'rooms']],
        'after' => ['Honeymoon, stag and hen', '#f8e1e8', ['honeymoon', 'stag']],
        'other' => ['Everything else', '#e2efe6', ['other']],
    ];

    public static function groupOf(string $cat): string
    {
        foreach (self::GROUPS as $k => $g) { if (in_array($cat, $g[2], true)) { return $k; } }
        return 'other';
    }

    /** [key, task, months before, supplier category that completes it] */
    public const TASKS = [
        ['budget', 'Agree your overall budget', 13, null],
        ['estimate', 'Work out roughly how many guests', 13, null],
        ['venue', 'Book your venue', 13, 'venue'],
        ['theme', 'Pick your colours and a theme', 12, 'styling'],
        ['party', 'Ask your wedding party', 12, null],
        ['ceremony', 'Book your registrar or celebrant', 12, 'ceremony'],
        ['planner', 'Decide if you want a wedding planner', 12, 'planner'],
        ['insurance', 'Take out wedding insurance', 12, 'insurance'],
        ['photo', 'Book your photographer', 11, 'photo'],
        ['video', 'Book a videographer', 11, 'video'],
        ['music', 'Book your band or DJ', 10, 'music'],
        ['guests', 'Start your guest list', 10, null],
        ['savedate', 'Send save-the-dates', 10, null],
        ['shoot', 'Have an engagement photo shoot', 9, null],
        ['dress', 'Find your outfit', 9, 'dress'],
        ['rooms', 'Hold rooms for guests staying over', 9, 'rooms'],
        ['website', 'Set up a wedding website or page for guests', 9, null],
        ['flowers', 'Book your florist', 8, 'flowers'],
        ['cake', 'Order your cake', 8, 'cake'],
        ['hair', 'Book hair and make-up', 8, 'hair'],
        ['menu', 'Choose your menu with the venue', 7, null],
        ['transport', 'Book your transport', 6, 'transport'],
        ['stationery', 'Order invitations', 6, 'stationery'],
        ['honeymoon', 'Book your honeymoon', 6, 'honeymoon'],
        ['giftlist', 'Set up a gift list', 6, null],
        ['suits', 'Sort suits for the groom and groomsmen', 5, 'suits'],
        ['bridesmaids', 'Choose bridesmaid outfits', 5, 'bridesmaids'],
        ['accessories', 'Shoes and accessories', 4, 'accessories'],
        ['ceremonyplan', 'Plan the ceremony: readings and music', 4, null],
        ['rings', 'Buy your rings', 3, 'rings'],
        ['invites', 'Send invitations', 3, null],
        ['notice', 'Give notice of marriage at the register office', 3, null],
        ['favours', 'Choose favours and gifts for the wedding party', 3, 'favours'],
        ['stag', 'Enjoy your stag and hen', 2, 'stag'],
        ['rsvp', 'Chase replies and menu choices', 2, null],
        ['numbers', 'Give the venue your final numbers', 1, null],
        ['seating', 'Plan the seating', 1, null],
        ['placecards', 'Order the table plan and place cards', 1, 'stationery'],
        ['speeches', 'Plan the running order and speeches', 1, null],
        ['pay', 'Pay the balances due', 0, null],
        ['final', 'Final checks with your suppliers', 0, null],
        ['relax', 'Take a breath and enjoy it', 0, null],
    ];

    /** Wedding website themes: [name, header and buttons, page tint]. */
    public const THEMES = [
        'coast' => ['Coastal blue', '#367a92', '#dde9f1'], 'slate' => ['Slate', '#4f5675', '#eceef4'], 'sage' => ['Sage', '#6c8766', '#edf2ea'],
        'blush' => ['Blush', '#a8636c', '#f8ecee'], 'charcoal' => ['Charcoal', '#2f3034', '#f1f0ee'], 'gold' => ['Gold', '#94753a', '#f6f1e5'],
    ];

    /** A free web address for a couple's website, e.g. hannah-and-tom-2027. */
    public static function freeSlug(FunctionBooking $f): string
    {
        $base = \Illuminate\Support\Str::slug(str_replace(['&', '+'], ' and ', \Illuminate\Support\Str::limit($f->client_name, 40, '')) . ' ' . $f->date->format('Y')) ?: 'wedding-' . $f->date->format('Y');
        $slug = $base;
        $i = 2;
        while (FunctionBooking::where('site_slug', $slug)->whereKeyNot($f->id)->exists()) { $slug = $base . '-' . $i++; }
        return $slug;
    }

    public static function planner(FunctionBooking $f): array
    {
        return array_merge(['budget' => null, 'tasks' => [], 'own' => [], 'suppliers' => [], 'meals' => [], 'hidden' => []], (array) $f->planner);
    }

    /** The checklist with each task's state: ticked by hand, or done because of what's in BookSuite. */
    public static function checklist(FunctionBooking $f): array
    {
        $p = self::planner($f);
        $booked = collect($p['suppliers'])->whereIn('status', ['booked', 'paid'])->pluck('cat')->unique()->all();
        $guests = $f->relationLoaded('guestList') ? $f->guestList : $f->guestList()->get();
        $coming = $guests->where('rsvp', 'yes');
        $auto = [
            'venue' => (bool) $f->accepted_at,
            'guests' => $guests->count() > 0,
            'numbers' => $guests->count() > 0 && $guests->where('rsvp', 'waiting')->isEmpty(),
            'seating' => $coming->count() > 0 && $coming->whereNull('table_key')->isEmpty(),
            'budget' => ! empty($p['budget']),
            'pay' => $f->payments->count() > 0 && $f->due() === 0,
            'menu' => $guests->whereNotNull('meal')->count() > 0,
        ];
        $out = [];
        // Each task falls in a calendar month counted back from the day (never before this month).
        $now = $f->restaurant->wallNow()->startOfMonth();
        $month = function (int $before) use ($f, $now) { $m = $f->date->startOfMonth()->subMonthsNoOverflow($before); return ($m->lt($now) ? $now : $m)->format('Y-m'); };
        foreach (self::TASKS as [$k, $text, $when, $cat]) {
            if (in_array($k, (array) $p['hidden'], true)) { continue; }
            $done = ! empty($p['tasks'][$k]) || ! empty($auto[$k]) || ($cat && in_array($cat, $booked, true));
            $out[] = ['key' => $k, 'text' => $text, 'when' => $when, 'month' => $month($when), 'cat' => $cat, 'group' => $cat ? self::groupOf($cat) : 'plan', 'done' => $done, 'auto' => ! empty($auto[$k]) || ($cat && in_array($cat, $booked, true)), 'own' => false];
        }
        foreach ((array) $p['own'] as $t) {
            $out[] = ['key' => 'own:' . ($t['id'] ?? ''), 'text' => $t['text'] ?? '', 'when' => (int) ($t['when'] ?? 0), 'month' => $month((int) ($t['when'] ?? 0)), 'cat' => null, 'group' => 'plan', 'done' => ! empty($t['done']), 'auto' => false, 'own' => true];
        }
        return $out;
    }

    /** The budget: the venue (from the booking) and every supplier with a cost. */
    public static function budget(FunctionBooking $f): array
    {
        $p = self::planner($f);
        $lines = [['cat' => 'venue', 'group' => 'venue', 'name' => $f->restaurant->name, 'cost' => $f->total(), 'paid' => $f->paid(), 'venue' => true, 'row' => null]];
        foreach ((array) $p['suppliers'] as $s) {
            $lines[] = ['cat' => $s['cat'] ?? 'other', 'group' => self::groupOf($s['cat'] ?? 'other'), 'name' => $s['name'] ?? '', 'cost' => (int) ($s['cost'] ?? 0), 'paid' => (int) ($s['paid'] ?? 0), 'venue' => false, 'row' => $s];
        }
        return ['budget' => (int) ($p['budget'] ?? 0), 'lines' => $lines, 'cost' => array_sum(array_column($lines, 'cost')), 'paid' => array_sum(array_column($lines, 'paid'))];
    }
}
