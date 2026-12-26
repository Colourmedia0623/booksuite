<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The AI assistant: answers a guest from the restaurant's own details, checks real table times and rooms,
 * and gives ready-filled booking links. It never makes or changes bookings itself, and hands over to staff
 * when it can't help. Runs on Anthropic's API (key in config booksuite.ai.key).
 */
class Assistant
{
    public function __construct(private StayEngine $stays) {}

    public function ready(Restaurant $r): bool
    {
        return (bool) config('booksuite.ai.key') && ($r->allows('assistant') || \App\Support\SiteChat::is($r));
    }

    /**
     * A reply to the conversation so far, or null if the assistant can't (no key, an error).
     * Returns ['text' => …, 'handover' => bool, 'links' => [...]].
     */
    public function reply(Conversation $c): ?array
    {
        $r = $c->restaurant;
        if (! $this->ready($r)) {
            return null;
        }
        $messages = [];
        foreach ($c->messages()->reorder('id', 'desc')->limit(20)->get()->reverse() as $m) {
            $role = $m->from === 'guest' ? 'user' : 'assistant';
            $text = $m->from === 'staff' ? '[A member of the team replied:] ' . $m->body : $m->body;
            if ($messages && end($messages)['role'] === $role) {
                $messages[count($messages) - 1]['content'] .= "\n\n" . $text;
            } else {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }
        if (! $messages || $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }
        if (! $messages) {
            return null;
        }
        $handover = false;
        $links = [];
        for ($turn = 0; $turn < 4; $turn++) {
            $res = $this->call($r, $messages);
            if (! $res) {
                return null;
            }
            $blocks = $res['content'] ?? [];
            if (($res['stop_reason'] ?? '') !== 'tool_use') {
                $text = trim(implode("\n", array_map(fn ($b) => $b['text'] ?? '', array_filter($blocks, fn ($b) => ($b['type'] ?? '') === 'text'))));
                return $text === '' && ! $handover ? null : ['text' => $text ?: 'Thanks, I’ve passed this to the team and someone will reply soon.', 'handover' => $handover, 'links' => $links];
            }
            $results = [];
            foreach ($blocks as $b) {
                if (($b['type'] ?? '') !== 'tool_use') {
                    continue;
                }
                [$out, $link] = $this->tool($r, (string) $b['name'], (array) ($b['input'] ?? []));
                if ($b['name'] === 'hand_over_to_staff') {
                    $handover = true;
                }
                if ($link) {
                    $links[] = $link;
                }
                $results[] = ['type' => 'tool_result', 'tool_use_id' => $b['id'], 'content' => json_encode($out)];
            }
            $messages[] = ['role' => 'assistant', 'content' => $blocks];
            $messages[] = ['role' => 'user', 'content' => $results];
        }
        return ['text' => 'Thanks, I’ve passed this to the team and someone will reply soon.', 'handover' => true, 'links' => $links];
    }

    private function call(Restaurant $r, array $messages): ?array
    {
        try {
            $res = Http::timeout(30)->withHeaders([
                'x-api-key' => config('booksuite.ai.key'), 'anthropic-version' => '2023-06-01',
            ])->post('https://api.anthropic.com/v1/messages', [
                'model' => config('booksuite.ai.model'), 'max_tokens' => 700,
                'system' => $this->system($r), 'messages' => $messages, 'tools' => $this->tools($r),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Assistant call failed: ' . $e->getMessage());
            return null;
        }
        if (! $res->successful()) {
            Log::warning('Assistant call refused', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
            return null;
        }
        return $res->json();
    }

    private function tools(Restaurant $r): array
    {
        if (\App\Support\SiteChat::is($r)) {
            return [['name' => 'hand_over_to_staff', 'description' => 'Pass the conversation to the BookSuite team: quotes, guided demos, moving from another system, anything you are not sure about, or when they ask for a person.',
                'input_schema' => ['type' => 'object', 'properties' => ['reason' => ['type' => 'string']], 'required' => ['reason']]]];
        }
        $t = [
            ['name' => 'check_table_times', 'description' => 'Free table times on a date for a party size. Use before telling a guest a time is free.',
                'input_schema' => ['type' => 'object', 'properties' => ['date' => ['type' => 'string', 'description' => 'YYYY-MM-DD'], 'party' => ['type' => 'integer']], 'required' => ['date', 'party']]],
            ['name' => 'hand_over_to_staff', 'description' => 'Pass the conversation to the team: complaints, special or large requests, serious allergies, changes to an existing booking, anything you are not sure about.',
                'input_schema' => ['type' => 'object', 'properties' => ['reason' => ['type' => 'string']], 'required' => ['reason']]],
        ];
        if ($r->allows('stays') && $r->setting('stays_on')) {
            $t[] = ['name' => 'check_rooms', 'description' => 'Rooms free for given dates and guests, with prices. Use before saying a room is free.',
                'input_schema' => ['type' => 'object', 'properties' => ['arrival' => ['type' => 'string', 'description' => 'YYYY-MM-DD'], 'nights' => ['type' => 'integer'], 'adults' => ['type' => 'integer'], 'children' => ['type' => 'integer']], 'required' => ['arrival', 'nights', 'adults']]];
        }
        return $t;
    }

    /** Runs a tool. Returns [result for the model, booking link offered or null]. */
    public function tool(Restaurant $r, string $name, array $in): array
    {
        try {
            if ($name === 'check_table_times') {
                $date = (string) ($in['date'] ?? '');
                $party = max(1, min(40, (int) ($in['party'] ?? 2)));
                if ($party > (int) $r->setting('max_party')) {
                    return [['error' => 'Parties over ' . $r->setting('max_party') . ' are booked by the team: hand over or give the group enquiry link.', 'link' => route('public.groups', [$r, 'party' => $party])], null];
                }
                $slots = (new Availability($r))->slots($date, $party);
                $ok = collect($slots['slots'])->where('ok', true)->pluck('time')->values()->all();
                $link = route('public.book', [$r, 'date' => $date, 'party' => $party]);
                return [['date' => $date, 'party' => $party, 'free_times' => $ok, 'message' => $slots['message'] ?? '', 'booking_link' => $link], $ok ? $link : null];
            }
            if ($name === 'check_rooms') {
                $a = CarbonImmutable::createFromFormat('!Y-m-d', (string) ($in['arrival'] ?? ''), 'UTC');
                $nights = max(1, min(28, (int) ($in['nights'] ?? 1)));
                $adults = max(1, min(12, (int) ($in['adults'] ?? 2)));
                $children = max(0, min(8, (int) ($in['children'] ?? 0)));
                $rooms = $this->stays->search($r, $a, $a->addDays($nights), $adults, $children)->filter(fn ($x) => ! $x['quote']['problem'])
                    ->map(fn ($x) => ['room' => $x['type']->name, 'sleeps' => $x['type']->sleeps, 'total' => \App\Support\Region::money($x['quote']['total'], $r), 'free' => $x['free'],
                        'booking_link' => route('public.stay.show', [$r, $x['type'], 'arrival' => $a->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children])])->values()->all();
                return [['arrival' => $a->format('Y-m-d'), 'nights' => $nights, 'rooms' => $rooms, 'search_link' => route('public.stay.search', [$r, 'arrival' => $a->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children])], $rooms ? $rooms[0]['booking_link'] : null];
            }
            if ($name === 'hand_over_to_staff') {
                return [['ok' => true, 'tell_guest' => 'Say a member of the team will reply here as soon as they can.'], null];
            }
        } catch (\Throwable $e) {
            return [['error' => 'Could not check that: ' . $e->getMessage()], null];
        }
        return [['error' => 'Unknown tool'], null];
    }

    /** What the assistant knows: the restaurant's own details, written out fresh each time. */
    public function system(Restaurant $r): string
    {
        if (\App\Support\SiteChat::is($r)) {
            return \App\Support\SiteChat::system();
        }
        $now = $r->wallNow();
        $name = $r->setting('assistant_name') ?: $r->name;
        $days = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $hours = $r->periods()->get()->groupBy('weekday')->map(fn ($ps, $d) => $days[$d] . ': ' . $ps->map(fn ($p) => ($p->name ? $p->name . ' ' : '') . substr($p->first_booking, 0, 5) . '–' . substr($p->last_booking, 0, 5))->implode(', '))->implode("\n");
        $menus = $r->menus()->where('visible', true)->with('sections.items')->get()->map(function ($m) use ($r) {
            return '## ' . $m->name . "\n" . $m->sections->map(fn ($s) => $s->name . ': ' . $s->items->map(fn ($i) => $i->name . ($i->price_pence ? ' ' . \App\Support\Region::money($i->price_pence, $r) : '') . ($i->dietary ? ' [' . implode(', ', (array) $i->dietary) . ']' : '') . ($i->allergens ? ' (allergens: ' . implode(', ', (array) $i->allergens) . ')' : ''))->implode('; '))->implode("\n");
        })->implode("\n");
        $rooms = '';
        if ($r->allows('stays') && $r->setting('stays_on')) {
            $rooms = "\n# Rooms\n" . $r->stayTypes()->where('active', true)->get()->map(fn ($t) => $t->name . ': sleeps ' . $t->sleeps . ', from ' . \App\Support\Region::money($t->price_pence, $r) . ' a night' . ($t->pets ? ', dogs welcome' : '') . ($t->breakfast === 'included' ? ', breakfast included' : ''))->implode("\n")
                . "\nCheck-in from " . $r->setting('stays_checkin') . ', check-out by ' . $r->setting('stays_checkout') . '. ' . $r->setting('stays_policy') . ' ' . $r->setting('stays_rules');
        }
        $notes = trim((string) $r->setting('assistant_notes'));
        return mb_substr(<<<TXT
You are {$name}, the friendly assistant for {$r->name}, answering guests in a chat on its website or by text message.
Today is {$now->format('l j F Y')}, and the time is {$now->format('H:i')} where the restaurant is.

How to answer:
- Short, warm and helpful: two to four sentences. Write in the language the guest uses.
- Only use the facts below and what the tools tell you. If you don't know, say so and offer to pass it to the team.
- To check a table or room, use the tools; never guess availability. Give the booking link from the tool so the guest can book themselves. You can't make, change or cancel bookings yourself.
- Never ask for or accept card details. Never promise discounts or anything not written below.
- Use hand_over_to_staff for complaints, changes to an existing booking, groups bigger than online booking allows, serious allergies, or anything you're unsure about.

# {$r->name}
Address: {$r->address}, {$r->town} {$r->postcode}
Phone: {$r->phone}
Website: {$r->website}
Table bookings: {$r->publicUrl()}

# Opening and booking times
{$hours}

# Menus
{$menus}
{$rooms}

# From the team
{$notes}
TXT, 0, 24000);
    }
}
