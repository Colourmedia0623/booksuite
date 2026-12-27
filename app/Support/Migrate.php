<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayType;
use App\Models\Voucher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Moving to BookSuite from another system: a CSV export of guests, future table bookings, room stays, gift vouchers
 * or menu items. Columns are matched by their names (and by AI when it's available), the business checks a preview,
 * then everything is added without emailing anyone. The uploaded file is deleted once it's done.
 */
class Migrate
{
    public const MAX_ROWS = 20000;

    /** kind => [name, what it brings in, the module it needs (null: any)] */
    public const KINDS = [
        'guests' => ['Guests', 'Names, emails, phone numbers, allergies, birthdays, notes and marketing consent.', null],
        'bookings' => ['Table bookings', 'Bookings still to come: date, time, party size and the guest.', 'catering'],
        'stays' => ['Room and cottage stays', 'Stays still to come: arrival, departure, the room type and the guest.', 'accommodation'],
        'vouchers' => ['Gift vouchers', 'Vouchers not yet used up, with their codes and what’s left on them.', null],
        'menu' => ['Menu and products', 'Dishes or products with sections, prices, descriptions and dietary labels.', null],
    ];

    /** kind => field => [label, required, names it often goes by] */
    public const FIELDS = [
        'guests' => [
            'name' => ['Full name', false, ['name', 'full name', 'guest', 'guest name', 'customer', 'customer name', 'client', 'contact']],
            'first_name' => ['First name', false, ['first name', 'firstname', 'forename', 'given name', 'first']],
            'last_name' => ['Last name', false, ['last name', 'lastname', 'surname', 'family name', 'last']],
            'email' => ['Email', false, ['email', 'email address', 'e-mail', 'mail']],
            'phone' => ['Phone', false, ['phone', 'telephone', 'mobile', 'phone number', 'mobile number', 'tel', 'cell']],
            'allergies' => ['Allergies and dietary needs', false, ['allergies', 'allergy', 'dietary', 'dietary requirements', 'diet']],
            'notes' => ['Notes', false, ['notes', 'note', 'comments', 'guest notes', 'preferences']],
            'birthday' => ['Birthday', false, ['birthday', 'date of birth', 'dob', 'birth date']],
            'anniversary' => ['Anniversary', false, ['anniversary']],
            'town' => ['Town', false, ['town', 'city', 'location']],
            'tags' => ['Tags', false, ['tags', 'tag', 'labels', 'groups', 'segments']],
            'marketing' => ['Agreed to marketing emails', false, ['marketing', 'opt in', 'opted in', 'newsletter', 'subscribed', 'marketing consent', 'email opt in', 'consent']],
            'visits' => ['Number of visits', false, ['visits', 'visit count', 'bookings', 'total visits', 'number of visits']],
            'last_visit' => ['Last visit', false, ['last visit', 'last booking', 'last seen', 'last visit date']],
        ],
        'bookings' => [
            'date' => ['Date', true, ['date', 'booking date', 'reservation date', 'visit date', 'day']],
            'time' => ['Time', false, ['time', 'booking time', 'reservation time', 'arrival time', 'start time']],
            'party' => ['Party size', true, ['party', 'party size', 'covers', 'guests', 'people', 'pax', 'number of guests', 'size']],
            'name' => ['Guest name', false, ['name', 'guest name', 'customer', 'customer name', 'full name', 'booked by']],
            'first_name' => ['First name', false, ['first name', 'firstname', 'forename']],
            'last_name' => ['Last name', false, ['last name', 'lastname', 'surname']],
            'email' => ['Email', false, ['email', 'email address', 'e-mail']],
            'phone' => ['Phone', false, ['phone', 'telephone', 'mobile', 'phone number', 'tel']],
            'notes' => ['Notes and requests', false, ['notes', 'special requests', 'requests', 'comments', 'booking notes']],
            'status' => ['Status', false, ['status', 'booking status', 'state']],
            'ref' => ['Old booking reference', false, ['reference', 'ref', 'booking reference', 'booking ref', 'booking id', 'id', 'confirmation', 'confirmation number']],
        ],
        'stays' => [
            'arrival' => ['Arrival', true, ['arrival', 'arrival date', 'check in', 'checkin', 'check-in', 'from', 'start date']],
            'departure' => ['Departure', false, ['departure', 'departure date', 'check out', 'checkout', 'check-out', 'to', 'end date']],
            'nights' => ['Nights', false, ['nights', 'number of nights', 'length of stay']],
            'room' => ['Room type or property', false, ['room', 'room type', 'property', 'cottage', 'unit', 'accommodation', 'room name']],
            'adults' => ['Adults (or guests)', false, ['adults', 'guests', 'people', 'pax', 'number of guests']],
            'children' => ['Children', false, ['children', 'kids', 'child']],
            'name' => ['Guest name', false, ['name', 'guest name', 'lead guest', 'customer', 'full name']],
            'first_name' => ['First name', false, ['first name', 'firstname', 'forename']],
            'last_name' => ['Last name', false, ['last name', 'lastname', 'surname']],
            'email' => ['Email', false, ['email', 'email address', 'e-mail']],
            'phone' => ['Phone', false, ['phone', 'telephone', 'mobile', 'phone number', 'tel']],
            'total' => ['Total price', false, ['total', 'price', 'amount', 'total price', 'booking total', 'value']],
            'paid' => ['Amount paid', false, ['paid', 'amount paid', 'deposit paid', 'payments']],
            'notes' => ['Notes and requests', false, ['notes', 'requests', 'special requests', 'comments']],
            'status' => ['Status', false, ['status', 'booking status']],
            'ref' => ['Old booking reference', false, ['reference', 'ref', 'booking reference', 'booking ref', 'booking id', 'id', 'confirmation', 'confirmation number']],
        ],
        'vouchers' => [
            'code' => ['Voucher code', true, ['code', 'voucher code', 'gift card', 'gift card code', 'card number', 'voucher', 'number']],
            'value' => ['Original value', false, ['value', 'original value', 'amount', 'face value', 'initial value', 'price']],
            'balance' => ['Balance left', false, ['balance', 'remaining', 'balance remaining', 'remaining balance', 'left', 'current balance']],
            'expires' => ['Expiry date', false, ['expires', 'expiry', 'expiry date', 'expiration', 'valid until', 'expires on']],
            'title' => ['What it’s for', false, ['title', 'experience', 'description', 'product', 'type']],
            'buyer_name' => ['Bought by', false, ['buyer', 'buyer name', 'purchaser', 'purchased by', 'from', 'customer']],
            'buyer_email' => ['Buyer’s email', false, ['buyer email', 'purchaser email', 'email', 'customer email']],
            'recipient_name' => ['For', false, ['recipient', 'recipient name', 'to', 'for']],
            'recipient_email' => ['Recipient’s email', false, ['recipient email']],
        ],
        'menu' => [
            'name' => ['Dish or product name', true, ['name', 'item', 'item name', 'product', 'product name', 'dish', 'title']],
            'section' => ['Section or category', false, ['section', 'category', 'menu section', 'course', 'group', 'department']],
            'description' => ['Description', false, ['description', 'details', 'desc', 'info']],
            'price' => ['Price', false, ['price', 'cost', 'amount', 'sale price', 'selling price', 'retail price']],
            'dietary' => ['Dietary labels', false, ['dietary', 'diet', 'labels', 'tags', 'suitable for']],
            'allergens' => ['Allergens', false, ['allergens', 'allergen', 'contains', 'allergy info']],
        ],
    ];

    public static function kinds(Restaurant $r): array
    {
        return array_filter(self::KINDS, fn ($k) => ! $k[2] || Modules::on($r, $k[2]));
    }

    /* ---------- Reading the file ---------- */

    /** [headers, rows]: the header row and up to MAX_ROWS rows, each as a list of strings. */
    public static function read(string $path): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (str_starts_with($raw, "\xFF\xFE") || str_starts_with($raw, "\xFE\xFF")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', str_starts_with($raw, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE');
        } elseif (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($raw, "\n");
        $delim = collect([',', ';', "\t", '|'])->sortByDesc(fn ($d) => substr_count((string) $first, $d))->first();
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $headers = null;
        $rows = [];
        while (($row = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            $row = array_map(fn ($v) => trim((string) $v), $row);
            if (! array_filter($row, fn ($v) => $v !== '')) {
                continue;
            }
            if ($headers === null) {
                $headers = array_map(fn ($h, $i) => $h !== '' ? mb_substr($h, 0, 80) : 'Column ' . ($i + 1), $row, array_keys($row));
                continue;
            }
            $rows[] = array_pad(array_slice($row, 0, count($headers)), count($headers), '');
            if (count($rows) >= self::MAX_ROWS) {
                break;
            }
        }
        fclose($fh);
        return [$headers ?? [], $rows];
    }

    private static function norm(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($s)));
    }

    /** field => column index (or null), matching the column names to each field's usual names. */
    public static function guess(string $kind, array $headers): array
    {
        $out = [];
        $used = [];
        $heads = array_map([self::class, 'norm'], $headers);
        $fields = self::FIELDS[$kind];
        // Every field's exact names first, across all fields, then names inside longer headings ("Guest email address").
        foreach ([true, false] as $exact) {
            foreach ($fields as $f => [, , $names]) {
                if (isset($out[$f])) { continue; }
                $names = array_map([self::class, 'norm'], $names);
                foreach ($heads as $i => $h) {
                    if (isset($used[$i]) || $h === '') { continue; }
                    // A first or last name column is never the full name.
                    if ($f === 'name' && preg_match('/\b(first|last|sur|fore|given|family|user|file|company|business)/', $h)) { continue; }
                    $hit = $exact ? in_array($h, $names, true) : collect($names)->contains(fn ($n) => str_contains(' ' . $h . ' ', ' ' . $n . ' '));
                    if ($hit) { $out[$f] = $i; $used[$i] = true; break; }
                }
            }
        }
        return array_map(fn ($f) => $out[$f] ?? null, array_combine(array_keys($fields), array_keys($fields)));
    }

    /** With AI available, a second opinion on the matching, from the column names and a few rows. Falls back to $guess. */
    public static function aiGuess(string $kind, array $headers, array $sample, array $guess): array
    {
        if (! config('booksuite.ai.key')) {
            return $guess;
        }
        try {
            $fields = collect(self::FIELDS[$kind])->map(fn ($f, $k) => $k . ': ' . $f[0])->implode("\n");
            $cols = collect($headers)->map(fn ($h, $i) => $i . ': ' . $h . ' (e.g. ' . collect($sample)->pluck($i)->filter()->take(3)->map(fn ($v) => mb_substr($v, 0, 40))->implode(' | ') . ')')->implode("\n");
            $props = collect(self::FIELDS[$kind])->mapWithKeys(fn ($f, $k) => [$k => ['type' => ['integer', 'null'], 'description' => 'Column number for ' . $f[0] . ', or null if none']])->all();
            $res = Http::timeout(60)->withHeaders(['x-api-key' => config('booksuite.ai.key'), 'anthropic-version' => '2023-06-01'])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => config('booksuite.ai.model'),
                    'max_tokens' => 1500,
                    'tools' => [['name' => 'match_columns', 'description' => 'Which column of the file holds each field.', 'input_schema' => ['type' => 'object', 'properties' => $props]]],
                    'tool_choice' => ['type' => 'tool', 'name' => 'match_columns'],
                    'messages' => [['role' => 'user', 'content' => "A business is moving its " . self::KINDS[$kind][0] . " to a new system from a CSV export. Match each field to the column that holds it. Use each column once at most, and null where no column fits. Only use a full-name column for the name when there are no separate first and last name columns.\n\nFields:\n$fields\n\nColumns, with examples:\n$cols"]],
                ]);
            $in = collect($res->json('content'))->firstWhere('type', 'tool_use')['input'] ?? null;
            if (! $res->successful() || ! is_array($in)) {
                return $guess;
            }
            $out = [];
            foreach (self::FIELDS[$kind] as $f => $x) {
                $v = $in[$f] ?? null;
                $out[$f] = is_int($v) && isset($headers[$v]) ? $v : null;
            }
            return $out;
        } catch (\Throwable $e) {
            Log::info('Import column matching by AI skipped', ['error' => $e->getMessage()]);
            return $guess;
        }
    }

    /* ---------- Understanding values ---------- */

    /** dmy or mdy, from the values themselves; otherwise the business's own country. */
    public static function dateOrder(Restaurant $r, array $values): string
    {
        foreach ($values as $v) {
            if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-]\d{2,4}#', trim($v), $m)) {
                if ((int) $m[1] > 12) { return 'dmy'; }
                if ((int) $m[2] > 12) { return 'mdy'; }
            }
        }
        return (Region::of($r)['dates'] ?? 'dmy') === 'mdy' ? 'mdy' : 'dmy';
    }

    public static function date(?string $v, string $order): ?CarbonImmutable
    {
        $v = trim((string) $v);
        if ($v === '') { return null; }
        if (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})#', $v, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3]) : null;
        }
        if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2,4})#', $v, $m)) {
            [$d, $mo] = $order === 'mdy' ? [(int) $m[2], (int) $m[1]] : [(int) $m[1], (int) $m[2]];
            $y = (int) $m[3];
            $y = $y < 100 ? 2000 + $y : $y;
            return checkdate($mo, $d, $y) ? CarbonImmutable::create($y, $mo, $d) : null;
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {   // an Excel day number
            return CarbonImmutable::create(1899, 12, 30)->addDays((int) $v);
        }
        try {
            return CarbonImmutable::parse(preg_replace('/(\d)(st|nd|rd|th)\b/i', '$1', $v))->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /** "19:30", "7.30pm", "7pm". From a date column ($inDate), only a time written after the date. */
    public static function time(?string $v, bool $inDate = false): ?string
    {
        $v = strtolower(trim((string) $v));
        $pre = $inDate ? '(?:\s|t)' : '^';
        if (preg_match('/' . $pre . '(\d{1,2})(?:[:.](\d{2}))?(?::\d{2})?\s*(am|pm)\b/', $v, $m) || preg_match('/' . $pre . '(\d{1,2})[:.](\d{2})/', $v, $m)) {
            $h = (int) $m[1];
            $min = (int) ($m[2] ?? 0);
            $ap = $m[3] ?? '';
            if ($ap === 'pm' && $h < 12) { $h += 12; }
            if ($ap === 'am' && $h === 12) { $h = 0; }
            return $h < 24 && $min < 60 ? sprintf('%02d:%02d', $h, $min) : null;
        }
        return null;
    }

    /** Pence from "£12.50", "12,50 €", "1,200.00". */
    public static function money(?string $v): ?int
    {
        $v = trim(preg_replace('/[^\d.,\-]/', '', (string) $v));
        if ($v === '' || $v === '-') { return null; }
        if (preg_match('/,\d{2}$/', $v) && ! str_contains($v, '.')) { $v = str_replace(',', '.', $v); }
        $v = str_replace(',', '', $v);
        return is_numeric($v) ? (int) round((float) $v * 100) : null;
    }

    public static function yes(?string $v): bool
    {
        return in_array(self::norm((string) $v), ['yes', 'y', 'true', '1', 'opted in', 'opt in', 'subscribed', 'x', 'agreed', 'consented'], true);
    }

    /** One row as field => value, with first and last names joined when there's no full name. */
    public static function pick(array $map, array $row): array
    {
        $out = [];
        foreach ($map as $f => $i) {
            $out[$f] = $i !== null && $i !== '' && isset($row[(int) $i]) ? trim($row[(int) $i]) : '';
        }
        if (($out['name'] ?? '') === '' && (($out['first_name'] ?? '') !== '' || ($out['last_name'] ?? '') !== '')) {
            $out['name'] = trim(($out['first_name'] ?? '') . ' ' . ($out['last_name'] ?? ''));
        }
        return $out;
    }

    /* ---------- Checking and importing ---------- */

    /**
     * Each row checked and turned into what would be saved: [ok => [...], problems => [[row number, reason]]].
     * Saves nothing unless $save.
     */
    public static function process(Restaurant $r, string $kind, array $rows, array $map, array $opts = [], bool $save = false): array
    {
        $col = fn ($f) => isset($map[$f]) && $map[$f] !== null && $map[$f] !== '' ? (int) $map[$f] : null;
        $dateCols = array_filter(array_map($col, ['date', 'arrival', 'departure', 'birthday', 'expires', 'last_visit', 'anniversary']), fn ($c) => $c !== null);
        $order = self::dateOrder($r, collect($rows)->take(500)->flatMap(fn ($row) => array_map(fn ($c) => $row[$c] ?? '', $dateCols))->all());
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
        $ok = [];
        $problems = [];
        $counts = ['added' => 0, 'updated' => 0, 'skipped' => 0];
        $menu = null;
        $sections = [];
        $types = $kind === 'stays' ? $r->stayTypes()->get() : collect();
        foreach ($rows as $n => $row) {
            $line = $n + 2;   // as the spreadsheet numbers it, after the header row
            $v = self::pick($map, $row);
            try {
                $res = match ($kind) {
                    'guests' => self::guest($r, $v, $order, $save),
                    'bookings' => self::booking($r, $v, $order, $today, $opts, $save),
                    'stays' => self::stay($r, $v, $order, $today, $types, $opts, $save),
                    'vouchers' => self::voucher($r, $v, $order, $today, $save),
                    'menu' => self::menuItem($r, $v, $save, $menu, $sections, $opts),
                };
            } catch (\Throwable $e) {
                Log::warning('Import row failed', ['kind' => $kind, 'row' => $line, 'error' => $e->getMessage()]);
                $res = ['problem' => 'Couldn’t be added.'];
            }
            if (isset($res['problem'])) {
                $problems[] = [$line, $res['problem']];
                $counts['skipped']++;
                continue;
            }
            $counts[$res['did'] ?? 'added']++;
            if (count($ok) < 8) { $ok[] = $res['show']; }
        }
        return ['ok' => $ok, 'problems' => $problems, 'counts' => $counts, 'order' => $order];
    }

    private static function guest(Restaurant $r, array $v, string $order, bool $save): array
    {
        $name = $v['name'] ?? '';
        $email = filter_var($v['email'] ?? '', FILTER_VALIDATE_EMAIL) ? strtolower($v['email']) : null;
        $phone = mb_substr($v['phone'] ?? '', 0, 40) ?: null;
        if ($name === '' && ! $email && ! $phone) {
            return ['problem' => 'No name, email or phone.'];
        }
        $name = $name !== '' ? mb_substr($name, 0, 120) : ($email ? Str::before($email, '@') : 'Guest');
        $birthday = self::date($v['birthday'] ?? '', $order);
        $anniversary = self::date($v['anniversary'] ?? '', $order);
        $lastVisit = self::date($v['last_visit'] ?? '', $order);
        $show = [$name, $email ?: $phone ?: '', collect([($v['allergies'] ?? '') !== '' ? 'Allergies: ' . $v['allergies'] : null, $birthday ? 'Birthday ' . $birthday->format('j M') : null, self::yes($v['marketing'] ?? '') ? 'Marketing: yes' : null])->filter()->implode(' · ')];
        if (! $save) {
            return ['show' => $show];
        }
        $existing = Guest::where('restaurant_id', $r->id)->when($email, fn ($q) => $q->whereRaw('LOWER(email) = ?', [$email]), fn ($q) => $q->whereRaw('1 = 0'))->exists();
        $g = Guest::match($r, $name, $email, $phone);
        // Only fill what's empty: nothing the business already has is overwritten.
        $fill = [];
        foreach (['allergies' => mb_substr($v['allergies'] ?? '', 0, 500), 'notes' => mb_substr($v['notes'] ?? '', 0, 2000), 'town' => mb_substr($v['town'] ?? '', 0, 80)] as $k => $x) {
            if ($x !== '' && ! $g->$k) { $fill[$k] = $x; }
        }
        if ($birthday && ! $g->birthday) { $fill['birthday'] = $birthday->format('Y-m-d'); }
        if ($anniversary && ! $g->anniversary) { $fill['anniversary'] = $anniversary->format('Y-m-d'); }
        if ($lastVisit && (! $g->last_visit_at || $g->last_visit_at->lt($lastVisit))) { $fill['last_visit_at'] = $lastVisit; }
        if (($v['visits'] ?? '') !== '' && is_numeric($v['visits']) && (int) $v['visits'] > (int) $g->visits) { $fill['visits'] = min(10000, (int) $v['visits']); }
        if (self::yes($v['marketing'] ?? '')) { $fill['marketing_opt_in'] = true; }
        if (($v['tags'] ?? '') !== '') {
            $tags = collect(preg_split('/[,;|]/', $v['tags']))->map(fn ($t) => mb_substr(trim($t), 0, 40))->filter()->all();
            $fill['tags'] = array_values(array_unique(array_merge((array) $g->tags, $tags)));
        }
        if ($fill) { $g->fill($fill)->save(); }
        return ['show' => $show, 'did' => $existing ? 'updated' : 'added'];
    }

    private static function status(string $v): ?string
    {
        $s = self::norm($v);
        if ($s === '') { return null; }
        if (preg_match('/cancel|declin|reject|refund/', $s)) { return 'cancelled'; }
        if (preg_match('/no ?show/', $s)) { return 'no_show'; }
        return 'ok';
    }

    private static function booking(Restaurant $r, array $v, string $order, CarbonImmutable $today, array $opts, bool $save): array
    {
        $date = self::date($v['date'] ?? '', $order);
        if (! $date) {
            return ['problem' => 'No date we could read' . (($v['date'] ?? '') !== '' ? ' (“' . mb_substr($v['date'], 0, 30) . '”)' : '') . '.'];
        }
        $time = ($v['time'] ?? '') !== '' ? self::time($v['time']) : self::time($v['date'] ?? '', true);
        if (! $time) {
            return ['problem' => 'No time we could read.'];
        }
        $party = (int) preg_replace('/\D/', '', $v['party'] ?? '');
        if ($party < 1 || $party > 500) {
            return ['problem' => 'No party size.'];
        }
        if ($date->lt($today)) {
            return ['problem' => 'In the past, so not brought across.'];
        }
        if (self::status($v['status'] ?? '') === 'cancelled') {
            return ['problem' => 'Cancelled, so not brought across.'];
        }
        $name = mb_substr($v['name'] ?? '', 0, 120) ?: 'Guest';
        $email = filter_var($v['email'] ?? '', FILTER_VALIDATE_EMAIL) ? strtolower($v['email']) : null;
        $phone = mb_substr($v['phone'] ?? '', 0, 40) ?: null;
        $start = CarbonImmutable::parse($date->format('Y-m-d') . ' ' . $time);
        $show = [$name, $start->format('D j M Y, H:i') . ', ' . $party . ' ' . ($party === 1 ? 'person' : 'people'), mb_substr($v['notes'] ?? '', 0, 80)];
        if (! $save) {
            return ['show' => $show];
        }
        $ref = mb_substr($v['ref'] ?? '', 0, 40);
        $dupe = Booking::where('restaurant_id', $r->id)->where('starts_at', $start)->where('party', $party)->where('name', $name)->exists();
        if ($dupe) {
            return ['problem' => 'Already in BookSuite.'];
        }
        $guest = ($email || $phone || $name !== 'Guest') ? Guest::match($r, $name, $email, $phone) : null;
        $b = new Booking([
            'guest_id' => $guest?->id, 'starts_at' => $start, 'ends_at' => $start->addMinutes($r->durationFor($party)), 'party' => $party,
            'status' => 'confirmed', 'source' => 'import', 'name' => $name, 'email' => $email, 'phone' => $phone,
            'notes' => mb_substr($v['notes'] ?? '', 0, 2000) ?: null,
            'staff_notes' => 'Brought across from your old system' . ($ref !== '' ? ' (ref ' . $ref . ')' : '') . '. Choose a table.',
            'token' => Str::random(40), 'created_by' => auth()->id(),
        ]);
        $b->restaurant_id = $r->id;
        if (empty($opts['remind'])) {
            $b->reminded_at = now();   // the business chose not to send BookSuite's reminders for these
            $b->sms_reminded_at = now();
        }
        $b->save();
        return ['show' => $show];
    }

    private static function stay(Restaurant $r, array $v, string $order, CarbonImmutable $today, $types, array $opts, bool $save): array
    {
        $arrival = self::date($v['arrival'] ?? '', $order);
        if (! $arrival) {
            return ['problem' => 'No arrival date we could read.'];
        }
        $departure = self::date($v['departure'] ?? '', $order);
        if (! $departure && is_numeric($v['nights'] ?? '') && (int) $v['nights'] > 0) {
            $departure = $arrival->addDays(min(365, (int) $v['nights']));
        }
        if (! $departure || $departure->lte($arrival)) {
            return ['problem' => 'No departure date or number of nights.'];
        }
        if ($departure->lte($today)) {
            return ['problem' => 'Already over, so not brought across.'];
        }
        if (self::status($v['status'] ?? '') === 'cancelled') {
            return ['problem' => 'Cancelled, so not brought across.'];
        }
        $room = self::norm($v['room'] ?? '');
        $type = $room !== '' ? ($types->first(fn ($t) => self::norm($t->name) === $room) ?? $types->first(fn ($t) => str_contains(self::norm($t->name), $room) || str_contains($room, self::norm($t->name)))) : null;
        $type ??= ! empty($opts['room_type']) ? $types->firstWhere('id', (int) $opts['room_type']) : null;
        $type ??= $types->count() === 1 ? $types->first() : null;
        if (! $type) {
            return ['problem' => $room !== '' ? 'No room type called “' . mb_substr($v['room'], 0, 40) . '”. Add it, or choose one for rooms we can’t match.' : 'No room type.'];
        }
        $name = mb_substr($v['name'] ?? '', 0, 120) ?: 'Guest';
        $adults = max(1, min(40, (int) preg_replace('/\D/', '', $v['adults'] ?? '') ?: 2));
        $children = min(40, (int) preg_replace('/\D/', '', $v['children'] ?? ''));
        $total = self::money($v['total'] ?? '') ?? 0;
        $paid = min($total ?: PHP_INT_MAX, self::money($v['paid'] ?? '') ?? 0);
        $show = [$name, $type->name . ', ' . $arrival->format('j M') . ' – ' . $departure->format('j M Y'), $total ? Region::money($total, $r) . ($paid ? ', ' . Region::money($paid, $r) . ' paid' : '') : ''];
        if (! $save) {
            return ['show' => $show];
        }
        if (Stay::where('restaurant_id', $r->id)->where('stay_type_id', $type->id)->whereDate('arrival', $arrival->format('Y-m-d'))->whereDate('departure', $departure->format('Y-m-d'))->where('name', $name)->exists()) {
            return ['problem' => 'Already in BookSuite.'];
        }
        $email = filter_var($v['email'] ?? '', FILTER_VALIDATE_EMAIL) ? strtolower($v['email']) : null;
        $phone = mb_substr($v['phone'] ?? '', 0, 40) ?: null;
        $guest = Guest::match($r, $name, $email, $phone);
        $unit = app(\App\Services\StayEngine::class)->freeUnits($type, $arrival, $departure)->first();
        $ref = mb_substr($v['ref'] ?? '', 0, 40);
        $s = new Stay([
            'stay_type_id' => $type->id, 'stay_unit_id' => $unit?->id, 'guest_id' => $guest->id, 'status' => 'confirmed', 'source' => 'import',
            'name' => $name, 'email' => $email, 'phone' => $phone, 'adults' => $adults, 'children' => $children,
            'arrival' => $arrival->format('Y-m-d'), 'departure' => $departure->format('Y-m-d'),
            'room_pence' => $total, 'total_pence' => $total, 'paid_pence' => $paid, 'pay_mode' => 'arrival',
            'requests' => mb_substr($v['notes'] ?? '', 0, 5000) ?: null,
            'notes' => 'Brought across from your old system' . ($ref !== '' ? ' (ref ' . $ref . ')' : '') . '.' . ($unit ? '' : ' No free room for these dates: choose one.'),
        ]);
        $s->restaurant_id = $r->id;
        $s->save();
        return ['show' => $show];
    }

    private static function voucher(Restaurant $r, array $v, string $order, CarbonImmutable $today, bool $save): array
    {
        $code = strtoupper(mb_substr(preg_replace('/\s+/', '', $v['code'] ?? ''), 0, 20));
        if ($code === '') {
            return ['problem' => 'No voucher code.'];
        }
        $value = self::money($v['value'] ?? '');
        $balance = self::money($v['balance'] ?? '');
        $value ??= $balance;
        $balance ??= $value;
        if (! $value || $balance === null) {
            return ['problem' => 'No value or balance.'];
        }
        if ($balance <= 0) {
            return ['problem' => 'Used up, so not brought across.'];
        }
        $expires = self::date($v['expires'] ?? '', $order) ?? $today->addYear();
        if ($expires->lt($today)) {
            return ['problem' => 'Expired, so not brought across.'];
        }
        $show = [$code, Region::money($balance, $r) . ' left of ' . Region::money($value, $r), 'Until ' . $expires->format('j M Y')];
        if (! $save) {
            return ['show' => $show];
        }
        $taken = Voucher::where('code', $code)->first();
        if ($taken) {
            return ['problem' => $taken->restaurant_id === $r->id ? 'Already in BookSuite.' : 'That code is used by another business, so it can’t be kept.'];
        }
        $vo = Voucher::start($r);
        $vo->code = $code;   // the code on the guest's voucher still works
        $vo->fill([
            'title' => mb_substr($v['title'] ?? '', 0, 120) ?: null, 'value_pence' => max($value, $balance), 'balance_pence' => $balance, 'status' => 'active',
            'buyer_name' => mb_substr($v['buyer_name'] ?? '', 0, 120) ?: 'Bought before BookSuite',
            'buyer_email' => filter_var($v['buyer_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
            'recipient_name' => mb_substr($v['recipient_name'] ?? '', 0, 120) ?: null,
            'recipient_email' => filter_var($v['recipient_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
            'expires_on' => $expires->format('Y-m-d'), 'paid_by' => 'import', 'paid_at' => now(), 'sent_at' => now(), 'created_by' => auth()->id(),
        ]);
        $vo->save();
        return ['show' => $show];
    }

    private static function menuItem(Restaurant $r, array $v, bool $save, &$menu, array &$sections, array $opts): array
    {
        $name = mb_substr($v['name'] ?? '', 0, 120);
        if ($name === '') {
            return ['problem' => 'No name.'];
        }
        $price = self::money($v['price'] ?? '');
        $text = ' ' . self::norm(($v['dietary'] ?? '') . ' ' . $name) . ' ';
        $diet = [];
        foreach (['vegan' => ['vegan', 'vg', 'pb', 'plant based'], 'vegetarian' => ['vegetarian', 'v', 'veggie'], 'gluten_free' => ['gluten free', 'gf', 'coeliac'], 'dairy_free' => ['dairy free', 'df'], 'nut_free' => ['nut free', 'nf'], 'halal' => ['halal']] as $k => $words) {
            foreach ($words as $w) {
                if (str_contains(' ' . self::norm($v['dietary'] ?? '') . ' ', ' ' . $w . ' ') || (strlen($w) > 3 && str_contains($text, ' ' . $w . ' '))) { $diet[] = $k; break; }
            }
        }
        $all = self::norm($v['allergens'] ?? '');
        $allergens = array_values(array_filter(array_keys(MenuItem::ALLERGENS), fn ($k) => $all !== '' && (str_contains($all, str_replace('_', ' ', $k)) || ($k === 'gluten' && str_contains($all, 'wheat')) || ($k === 'nuts' && str_contains($all, 'nut')) || ($k === 'milk' && str_contains($all, 'dairy')))));
        $section = mb_substr($v['section'] ?? '', 0, 80) ?: 'Menu';
        $show = [$name, $section, ($price !== null ? Region::money($price, $r) : 'No price') . ($diet ? ' · ' . implode(', ', array_map(fn ($d) => MenuItem::DIETARY[$d][1], array_unique($diet))) : '')];
        if (! $save) {
            return ['show' => $show];
        }
        if (! $menu) {
            $menu = new \App\Models\Menu(['name' => mb_substr($opts['menu_name'] ?? '', 0, 80) ?: 'Imported menu', 'visible' => false, 'sort' => (int) $r->menus()->max('sort') + 1]);
            $menu->restaurant_id = $r->id;
            $menu->save();
        }
        $sections[$section] ??= $menu->sections()->create(['name' => $section, 'sort' => count($sections)]);
        $rate = (float) Region::of($r)['rate'];
        $item = new MenuItem([
            'kind' => 'dish', 'menu_section_id' => $sections[$section]->id, 'name' => $name,
            'description' => mb_substr($v['description'] ?? '', 0, 1000) ?: null,
            'price_pence' => $price !== null ? MenuItem::grossFromEntry($r, $price / 100, $rate) : null,
            'dietary' => array_values(array_unique($diet)), 'allergens' => $allergens, 'options' => [], 'vat_rate' => $rate, 'course' => 0,
            'available' => true, 'on_menu_page' => true, 'takeaway' => $r->allows('ordering'),
        ]);
        $item->restaurant_id = $r->id;
        $item->sort = $sections[$section]->items()->count();
        $item->save();
        return ['show' => $show];
    }

    /* ---------- Running an import in the background ---------- */

    public static function key(Restaurant $r, string $id): string
    {
        return 'migrate:' . $r->id . ':' . $id;
    }

    public static function dir(Restaurant $r): string
    {
        return storage_path('app/imports/' . $r->id);
    }

    public static function path(Restaurant $r, string $id): string
    {
        return self::dir($r) . '/' . $id . '.csv';
    }

    public static function run(Restaurant $r, string $id, int $userId): void
    {
        $st = Cache::get(self::key($r, $id));
        if (! $st || ($st['state'] ?? '') !== 'running') {
            return;
        }
        try {
            \Illuminate\Support\Facades\Auth::onceUsingId($userId);
            [, $rows] = self::read(self::path($r, $id));
            $res = self::process($r, $st['kind'], $rows, $st['map'], $st['opts'] ?? [], true);
            Cache::put(self::key($r, $id), array_merge($st, ['state' => 'done', 'counts' => $res['counts'], 'problems' => array_slice($res['problems'], 0, 200), 'problemCount' => count($res['problems']), 'finished' => now()->toIso8601String()]), now()->addDays(2));
        } catch (\Throwable $e) {
            Log::error('Import failed', ['restaurant' => $r->id, 'error' => $e->getMessage()]);
            Cache::put(self::key($r, $id), array_merge($st, ['state' => 'failed']), now()->addDays(2));
        } finally {
            @unlink(self::path($r, $id));   // the guests' data isn't kept once it's in
        }
    }
}
