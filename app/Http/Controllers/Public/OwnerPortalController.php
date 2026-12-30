<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\App\StayOwnersController;
use App\Http\Controllers\Controller;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayOwner;
use App\Support\OwnerStatement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * A property owner's own pages, at their private link: their properties' bookings (first name and initial only),
 * their statements, and blocking their own dates when the agency allows it.
 */
class OwnerPortalController extends Controller
{
    private function owner(string $token): StayOwner
    {
        $o = StayOwner::where('token', $token)->with('restaurant')->firstOrFail();
        if (! $o->last_seen_at || $o->last_seen_at->lt(now()->subMinutes(10))) {
            $o->forceFill(['last_seen_at' => now()])->save();
        }
        return $o;
    }

    /** Owners sign in from the agency's website: their private link by email (and on a demo, a look round). */
    public function login(\App\Models\Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('lets') || $restaurant->allows('stays'), 404);
        return view('public.owner-login', ['r' => $restaurant, 'demo' => self::demoOwner($restaurant, false) !== null]);
    }

    public function sendLink(Request $request, \App\Models\Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('lets') || $restaurant->allows('stays'), 404);
        if ($request->input('go') === 'demo' && ($o = self::demoOwner($restaurant, true))) {
            return redirect()->to($o->portalUrl());
        }
        $email = strtolower(trim((string) $request->validate(['email' => 'required|email|max:190'])['email']));
        $o = \App\Models\StayOwner::where('restaurant_id', $restaurant->id)->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($o) {
            app(\App\Services\Notifier::class)->mail($o->email, 'Your owner pages at ' . $restaurant->name, 'mail.owner-link', ['r' => $restaurant, 'o' => $o], $restaurant->email);
        }
        // The same answer either way, so the form can't be used to find out who's an owner.
        return back()->with('ok', __('If that email belongs to one of our owners, we’ve sent the link to your owner pages. It can take a minute to arrive.'));
    }

    /** The demo businesses' made-up owner, with a few of their places: for looking round the owner pages. */
    public static function demoOwner(\App\Models\Restaurant $r, bool $make): ?\App\Models\StayOwner
    {
        if (! \App\Support\DemoReset::has($r) && ! in_array($r->id, [16], true)) {
            return null;
        }
        $o = \App\Models\StayOwner::where('restaurant_id', $r->id)->where('email', 'demo-owner@booksuite.net')->first();
        if (! $o && $make) {
            $o = new \App\Models\StayOwner(['name' => 'Alex Morgan (demo owner)', 'email' => 'demo-owner@booksuite.net', 'can_block' => true]);
            $o->restaurant_id = $r->id;
            $o->save();
            $r->stayTypes()->whereNull('stay_owner_id')->orderBy('id')->limit(3)->update(['stay_owner_id' => $o->id]);
        }
        return $o ?? ($make ? null : new \App\Models\StayOwner());
    }

    /** Which booking holds each night, for the calendars: [type_id => [date => stay]]. */
    public static function staysAt(\Illuminate\Support\Collection $types, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $at = [];
        foreach (Stay::whereIn('stay_type_id', $types->pluck('id'))->whereIn('status', array_merge(Stay::HOLDING, ['checked_out']))
            ->where('arrival', '<', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->get(['id', 'stay_type_id', 'arrival', 'departure', 'name', 'source']) as $s) {
            for ($d = $s->arrival; $d->lt($s->departure); $d = $d->addDay()) { $at[$s->stay_type_id][$d->format('Y-m-d')] = $s; }
        }
        return $at;
    }

    /** A guest's name as owners see it: first name and initial ("Jo B."), or a family name as it is ("The Harper family"). */
    public static function who(string $name): string
    {
        $name = trim($name);
        if ($name === '') return 'Guest';
        if (preg_match('/^the\s/i', $name) || str_contains($name, ' and ')) return $name;
        $p = preg_split('/\s+/', $name);
        return count($p) > 1 ? $p[0] . ' ' . mb_substr(end($p), 0, 1) . '.' : $p[0];
    }

    public function home(Request $request, string $token)
    {
        $o = $this->owner($token);
        $r = $o->restaurant;
        $types = $o->types()->with('units')->get();
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
        $stays = Stay::whereIn('stay_type_id', $types->pluck('id'))->whereIn('status', ['awaiting_payment', 'confirmed', 'checked_in'])
            ->where('departure', '>=', $today->format('Y-m-d'))->orderBy('arrival')->limit(60)->get();
        $blocks = StayBlock::whereIn('stay_unit_id', $types->flatMap->units->pluck('id'))->where('date_to', '>=', $today->format('Y-m-d'))->orderBy('date_from')->get();
        [$from, $to] = StayOwnersController::period($request, $r);
        // The next twelve months: what's booked and what's free.
        $yf = $today->startOfMonth();
        $grid = \App\Http\Controllers\App\LetsMoneyController::yearGrid($types, $yf, $yf->addMonths(12));
        return response()->view('public.owner.home', ['o' => $o, 'r' => $r, 'types' => $types, 'stays' => $stays, 'blocks' => $blocks,
            'from' => $from, 'to' => $to, 's' => OwnerStatement::for($o, $from, $to), 'today' => $today, 'grid' => $grid, 'yf' => $yf, 'at' => self::staysAt($types, $yf, $yf->addMonths(12)),
            'payouts' => $o->payouts()->whereNotNull('paid_on')->limit(12)->get()])->header('X-Robots-Tag', 'noindex');
    }

    /** One property: its bookings, the year ahead, what it's earned, and adding a booking or blocking dates. */
    public function place(Request $request, string $token, int $type)
    {
        $o = $this->owner($token);
        $r = $o->restaurant;
        $t = $o->types()->with('units')->findOrFail($type);
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
        $stays = Stay::where('stay_type_id', $t->id)->whereIn('status', ['awaiting_payment', 'confirmed', 'checked_in'])
            ->where('departure', '>=', $today->format('Y-m-d'))->orderBy('arrival')->limit(60)->get();
        $past = Stay::where('stay_type_id', $t->id)->whereIn('status', ['checked_out', 'confirmed', 'checked_in'])->where('departure', '<', $today->format('Y-m-d'))
            ->where('departure', '>=', $today->startOfYear()->format('Y-m-d'))->get();
        $year = Stay::where('stay_type_id', $t->id)->whereNotIn('status', ['cancelled', 'expired', 'no_show', 'awaiting_payment'])
            ->where('arrival', '>=', $today->startOfYear()->format('Y-m-d'))->where('arrival', '<', $today->startOfYear()->addYear()->format('Y-m-d'))->get();
        $blocks = StayBlock::whereIn('stay_unit_id', $t->units->pluck('id'))->where('date_to', '>=', $today->format('Y-m-d'))->orderBy('date_from')->get();
        $yf = $today->startOfMonth();
        $grid = \App\Http\Controllers\App\LetsMoneyController::yearGrid(collect([$t]), $yf, $yf->addMonths(12));
        $pct = $o->commission();
        $jobs = \App\Models\StayJob::where('stay_type_id', $t->id)->where(fn ($q) => $q->where('status', '!=', 'done')->orWhere('done_at', '>', now()->subDays(60)))->latest()->limit(20)->get();
        return response()->view('public.owner.place', ['jobs' => $jobs, 'o' => $o, 'r' => $r, 't' => $t, 'stays' => $stays, 'blocks' => $blocks, 'today' => $today, 'grid' => $grid, 'yf' => $yf, 'at' => self::staysAt(collect([$t]), $yf, $yf->addMonths(12)),
            'stats' => ['bookings' => $year->count(), 'nights' => $year->sum(fn ($x) => $x->nightCount()),
                'earned' => $past->sum(fn ($x) => (int) $x->room_pence - (int) ($x->commission_pence ?? round($x->room_pence * $pct / 100))),
                'coming' => $stays->sum(fn ($x) => (int) $x->room_pence - (int) ($x->commission_pence ?? round($x->room_pence * $pct / 100)))]])->header('X-Robots-Tag', 'noindex');
    }

    /** One booking at the owner's property: dates, guests, and the money (accommodation, commission, theirs). */
    public function booking(string $token, int $stay)
    {
        $o = $this->owner($token);
        $r = $o->restaurant;
        $s = Stay::whereKey($stay)->whereIn('stay_type_id', $o->types()->pluck('id'))->with('type', 'unit', 'charges')->firstOrFail();
        $pct = $o->commission();
        $room = (int) $s->room_pence;
        $comm = (int) ($s->commission_pence ?? round($room * $pct / 100));
        return response()->view('public.owner.booking', ['o' => $o, 'r' => $r, 's' => $s, 'room' => $room, 'comm' => $comm, 'pct' => $pct,
            'today' => CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC')])->header('X-Robots-Tag', 'noindex');
    }

    /** The owner cancels a booking they added themselves (before it starts). */
    public function cancel(string $token, int $stay)
    {
        $o = $this->owner($token);
        $r = $o->restaurant;
        $s = Stay::whereKey($stay)->whereIn('stay_type_id', $o->types()->pluck('id'))->where('source', 'owner')->with('type')->firstOrFail();
        abort_unless($s->holds() && $s->arrival->gt($r->wallNow()->startOfDay()) && (int) $s->paid_pence === 0, 403);
        $s->update(['status' => 'cancelled', 'cancel_reason' => 'Cancelled by the owner']);
        if ($r->email) {
            app(\App\Services\Notifier::class)->mail($r->email, 'Owner cancelled: ' . $s->type?->name . ', ' . $s->dates(), 'mail.stay', ['s' => $s->fresh(['type', 'unit']), 'r' => $r, 'kind' => 'venue'], null);
        }
        return redirect()->route('owner.place', [$o->token, $s->stay_type_id])->with('ok', 'Cancelled: ' . $s->name . ', ' . $s->dates() . '. Those dates are free again.');
    }

    /** The owner adds a booking: a guest who pays (the agency takes payment as usual), or friends and family at no charge. */
    public function book(Request $request, string $token, int $type)
    {
        $o = $this->owner($token);
        abort_unless($o->can_block, 403);
        $r = $o->restaurant;
        $t = $o->types()->findOrFail($type);
        $d = $request->validate(['arrival' => 'required|date_format:Y-m-d', 'departure' => 'required|date_format:Y-m-d|after:arrival', 'adults' => 'required|integer|min:1|max:30',
            'children' => 'nullable|integer|min:0|max:30', 'name' => 'required|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40',
            'paying' => 'required|in:guest,free', 'requests' => 'nullable|string|max:1000']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $d['departure'], 'UTC');
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
        if ($from->lt($today) || $from->diffInDays($to) > 60) {
            return back()->withErrors(['arrival' => 'Choose dates from today, for up to 60 nights.'])->withInput();
        }
        if ((int) $d['adults'] + (int) ($d['children'] ?? 0) > (int) $t->sleeps) {
            return back()->withErrors(['adults' => $t->name . ' sleeps ' . $t->sleeps . '.'])->withInput();
        }
        if ($d['paying'] === 'guest' && empty($d['email'])) {
            return back()->withErrors(['email' => 'Add the guest’s email, so we can send them the booking and how to pay.'])->withInput();
        }
        $engine = app(\App\Services\StayEngine::class);
        $unit = $t->units()->where('active', true)->get()->first(fn ($u) => $engine->unitFree($u, $from, $to));
        if (! $unit) {
            return back()->withErrors(['arrival' => 'Those dates aren’t free. Please choose others, or contact ' . $r->name . '.'])->withInput();
        }
        $quote = $engine->quote($t->setRelation('restaurant', $r), $from, $to, (int) $d['adults'], (int) ($d['children'] ?? 0));
        if ($d['paying'] === 'free') {
            $quote['room'] = 0; $quote['total'] = 0; $quote['extras'] = []; $quote['extras_total'] = 0;
            $quote['nights'] = array_map(fn ($n) => ['pence' => 0] + $n, $quote['nights']);
        }
        $note = 'Added by the owner, ' . $o->name . ($d['paying'] === 'free' ? ': friends or family, no charge.' : ': the guest pays ' . $r->name . '.');
        try {
            $s = $engine->book($t, $from, $to, ['name' => $d['name'], 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null, 'adults' => (int) $d['adults'],
                'children' => (int) ($d['children'] ?? 0), 'requests' => $d['requests'] ?? null, 'notes' => $note], $quote, 'owner', $unit, 'arrival');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        $mail = app(\App\Services\StayMail::class);
        if ($s->email && $d['paying'] === 'guest') {
            $mail->confirmed($s);
        }
        if ($r->email) {
            app(\App\Services\Notifier::class)->mail($r->email, 'Owner booking: ' . $t->name . ', ' . $s->dates(), 'mail.stay', ['s' => $s->fresh(['type', 'unit']), 'r' => $r, 'kind' => 'venue'], $s->email);
        }
        return redirect()->route('owner.place', [$o->token, $t->id])->with('ok', 'Booked: ' . $t->name . ' for ' . $s->name . ', ' . $s->dates() . '.' . ($d['paying'] === 'guest' ? ' We’ve emailed them the booking and how to pay.' : ''));
    }

    /** The owner reports a job at their property (a repair, something to check). */
    public function job(Request $request, string $token, int $type)
    {
        $o = $this->owner($token);
        $t = $o->types()->findOrFail($type);
        $d = $request->validate(['title' => 'required|string|max:120', 'body' => 'nullable|string|max:3000', 'urgency' => 'required|in:now,soon,when']);
        $j = new \App\Models\StayJob(['stay_type_id' => $t->id, 'stay_owner_id' => $o->id, 'title' => $d['title'], 'body' => $d['body'] ?? null, 'urgency' => $d['urgency']]);
        $j->restaurant_id = $o->restaurant_id;
        $j->save();
        $r = $o->restaurant;
        if ($r->email) {
            app(\App\Services\Notifier::class)->mail($r->email, 'Job reported at ' . $t->name . ': ' . $d['title'], 'mail.lets-job', ['r' => $r, 'j' => $j->load('type', 'owner')], $o->email);
        }
        return redirect()->to(route('owner.place', [$o->token, $t->id]) . '#jobs')->with('ok', 'Thanks — ' . $r->name . ' has the job and will keep you posted here.');
    }

    /** Block dates for the owner's own use or maintenance. */
    public function block(Request $request, string $token)
    {
        $o = $this->owner($token);
        abort_unless($o->can_block, 403);
        $d = $request->validate(['type' => 'required|integer', 'date_from' => 'required|date_format:Y-m-d', 'date_to' => 'required|date_format:Y-m-d|after:date_from', 'reason' => 'nullable|string|max:120']);
        $t = $o->types()->findOrFail((int) $d['type']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['date_from'], 'UTC');
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $d['date_to'], 'UTC');
        $engine = app(\App\Services\StayEngine::class);
        $free = $t->units()->where('active', true)->get()->filter(fn ($u) => $engine->unitFree($u, $from, $to));
        if ($free->isEmpty()) {
            return back()->withErrors(['date_from' => 'There’s a booking in those dates. Please contact ' . $o->restaurant->name . '.'])->withInput();
        }
        foreach ($t->units()->where('active', true)->get() as $u) {
            if (! $free->contains('id', $u->id)) continue;
            StayBlock::create(['stay_unit_id' => $u->id, 'date_from' => $d['date_from'], 'date_to' => $d['date_to'], 'source' => 'owner', 'summary' => 'Owner' . (($d['reason'] ?? '') !== '' ? ': ' . $d['reason'] : '')]);
        }
        return back()->with('ok', $t->name . ' blocked from ' . $from->format('j M') . ' to ' . $to->format('j M Y') . '.');
    }

    public function unblock(string $token, StayBlock $block)
    {
        $o = $this->owner($token);
        abort_unless($o->can_block && $block->source === 'owner' && $o->types()->whereHas('units', fn ($q) => $q->whereKey($block->stay_unit_id))->exists(), 404);
        $block->delete();
        return back()->with('ok', 'Dates opened again.');
    }
}
