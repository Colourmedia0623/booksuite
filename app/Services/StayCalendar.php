<?php

namespace App\Services;

use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayUnit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Calendar sync (iCal) with Airbnb, Booking.com, Vrbo and others. Each unit has its own link to give
 * them (our bookings and closed dates), and takes their links in (their bookings block our dates).
 * Only dates travel this way, not prices or guest details.
 */
class StayCalendar
{
    /** Our calendar for one unit, for other sites to read. Their own bookings aren't sent back to them. */
    public function export(StayUnit $u): string
    {
        $r = $u->type->restaurant;
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'booksuite.net';
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//BookSuite//Stays//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . $this->esc($r->name . ' · ' . $u->name)];
        $stamp = gmdate('Ymd\THis\Z');
        $from = CarbonImmutable::now()->subDays(30)->format('Y-m-d');
        foreach (Stay::where('stay_unit_id', $u->id)->whereIn('status', Stay::HOLDING)->where('departure', '>=', $from)->get() as $s) {
            $lines = array_merge($lines, $this->event('stay-' . $s->id . '@' . $host, $s->arrival, $s->departure, 'Booked', $stamp));
        }
        foreach (StayBlock::where('stay_unit_id', $u->id)->where('source', 'manual')->where('date_to', '>=', $from)->get() as $b) {
            $lines = array_merge($lines, $this->event('block-' . $b->id . '@' . $host, CarbonImmutable::parse($b->date_from), CarbonImmutable::parse($b->date_to), 'Not available', $stamp));
        }
        $lines[] = 'END:VCALENDAR';
        return implode("\r\n", array_map([$this, 'fold'], $lines)) . "\r\n";
    }

    /** Reads every linked calendar for a unit and replaces its blocks from them. Returns a problem, or null. */
    public function import(StayUnit $u): ?string
    {
        $problems = [];
        $feeds = collect((array) $u->ical_imports)->filter(fn ($f) => ! empty($f['url']));
        $seen = [];
        foreach ($feeds as $f) {
            $name = mb_substr(trim($f['name'] ?? '') ?: $this->guessName($f['url']), 0, 50);
            $source = 'ical:' . $name;
            try {
                $res = Http::timeout(20)->withHeaders(['User-Agent' => 'BookSuite calendar sync'])->get($f['url']);
            } catch (\Throwable) {
                $problems[] = $name . ': couldn’t be reached';
                continue;
            }
            if (! $res->successful() || ! str_contains($res->body(), 'BEGIN:VCALENDAR')) {
                $problems[] = $name . ': not a calendar link (error ' . $res->status() . ')';
                continue;
            }
            $events = $this->parse($res->body());
            DB::transaction(function () use ($u, $source, $events) {
                StayBlock::where('stay_unit_id', $u->id)->where('source', $source)->delete();
                $today = CarbonImmutable::now()->subDays(1)->format('Y-m-d');
                foreach ($events as $e) {
                    if ($e['to'] <= $today || $e['to'] <= $e['from']) {
                        continue;
                    }
                    // Our own bookings coming back round from their side are skipped.
                    if (preg_match('/^(stay|block)-\d+@/', $e['uid'])) {
                        continue;
                    }
                    StayBlock::create(['stay_unit_id' => $u->id, 'date_from' => $e['from'], 'date_to' => $e['to'], 'source' => $source, 'uid' => mb_substr($e['uid'], 0, 255), 'summary' => mb_substr($e['summary'], 0, 255)]);
                }
            });
            $seen[] = $source;
        }
        // Feeds that have been removed: their blocks go too.
        StayBlock::where('stay_unit_id', $u->id)->where('source', 'like', 'ical:%')->whereNotIn('source', $seen ?: ['-'])->when($problems, fn ($q) => $q->whereRaw('1 = 0'))->delete();
        $u->forceFill(['ical_synced_at' => now(), 'ical_error' => $problems ? mb_substr(implode('; ', $problems), 0, 255) : null])->save();
        return $problems ? implode('; ', $problems) : null;
    }

    /** Clashes: a stay of ours on dates another site has booked (made before the sync caught up). */
    public function clashes(StayUnit $u): array
    {
        $out = [];
        foreach (StayBlock::where('stay_unit_id', $u->id)->where('source', 'like', 'ical:%')->get() as $b) {
            $s = Stay::where('stay_unit_id', $u->id)->whereIn('status', Stay::HOLDING)->where('arrival', '<', $b->date_to->format('Y-m-d'))->where('departure', '>', $b->date_from->format('Y-m-d'))->first();
            if ($s) {
                $out[] = [$s, $b];
            }
        }
        return $out;
    }

    /** [{uid, from, to, summary}] with dates as Y-m-d; to is the end date (exclusive, like a departure). */
    public function parse(string $ics): array
    {
        $ics = preg_replace("/\r\n[ \t]/", '', str_replace(["\r\n", "\r"], ["\r\n", "\r\n"], $ics));
        $ics = preg_replace("/\n[ \t]/", '', $ics);
        $out = [];
        if (! preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $m)) {
            return $out;
        }
        foreach ($m[1] as $block) {
            $get = function (string $key) use ($block) {
                return preg_match('/^' . $key . '(?:;[^:\r\n]*)?:(.*)$/mi', $block, $x) ? trim($x[1]) : null;
            };
            $start = $this->date($get('DTSTART'));
            $end = $this->date($get('DTEND'));
            if (! $start) {
                continue;
            }
            if (! $end || $end <= $start) {
                $end = CarbonImmutable::parse($start)->addDay()->format('Y-m-d');
            }
            $out[] = ['uid' => (string) ($get('UID') ?? md5($block)), 'from' => $start, 'to' => $end, 'summary' => str_replace(['\\,', '\\;', '\\n'], [',', ';', ' '], (string) ($get('SUMMARY') ?? ''))];
        }
        return $out;
    }

    private function date(?string $v): ?string
    {
        if (! $v || ! preg_match('/^(\d{4})(\d{2})(\d{2})/', $v, $x)) {
            return null;
        }
        return $x[1] . '-' . $x[2] . '-' . $x[3];
    }

    private function event(string $uid, CarbonImmutable $from, CarbonImmutable $to, string $summary, string $stamp): array
    {
        return ['BEGIN:VEVENT', 'UID:' . $uid, 'DTSTAMP:' . $stamp, 'DTSTART;VALUE=DATE:' . $from->format('Ymd'), 'DTEND;VALUE=DATE:' . $to->format('Ymd'), 'SUMMARY:' . $summary, 'END:VEVENT'];
    }

    private function guessName(string $url): string
    {
        $h = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (['airbnb' => 'Airbnb', 'booking.com' => 'Booking.com', 'vrbo' => 'Vrbo', 'homeaway' => 'Vrbo', 'expedia' => 'Expedia', 'tripadvisor' => 'Tripadvisor', 'google' => 'Google', 'pitchup' => 'Pitchup', 'hipcamp' => 'Hipcamp', 'sykes' => 'Sykes', 'canopy' => 'Canopy & Stars'] as $k => $n) {
            if (str_contains($h, $k)) {
                return $n;
            }
        }
        return $h ?: 'Calendar';
    }

    private function esc(string $s): string { return str_replace([',', ';', "\n"], ['\\,', '\\;', '\\n'], $s); }

    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }
        $out = '';
        while (strlen($line) > 75) {
            $out .= substr($line, 0, 75) . "\r\n ";
            $line = substr($line, 75);
        }
        return $out . $line;
    }
}
