<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Models\SpaService;
use App\Services\Memberships;
use App\Services\Notifier;
use App\Services\SpaDiary;
use App\Support\Leisure;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Booking the spa, golf, courts and other activities online: the same page as table booking (photo on the left,
 * what / who / when, a week of dates, times, notes and a Reserve bar), then a checkout step.
 */
class LeisureController extends Controller
{
    public function __construct(private SpaDiary $diary) {}

    /** Areas taking bookings online. */
    private function areas(Restaurant $r): array
    {
        abort_unless($r->allows('leisure'), 404);
        $off = (array) ($r->setting('leisure_offline') ?: []);
        return array_values(array_filter(Leisure::enabled($r), fn ($k) => ! in_array($k, $off, true)));
    }

    private function services(Restaurant $r, string $area)
    {
        return $r->spaServices()->where('area', $area)->where('active', true)->orderBy('category')->orderBy('sort')->orderBy('name')->get();
    }

    public function page(Request $request, Restaurant $restaurant, ?string $area = null)
    {
        $areas = $this->areas($restaurant);
        abort_if(! $areas, 404);
        $A = Leisure::area($restaurant, in_array($area, $areas, true) ? $area : $areas[0]);
        $services = $this->services($restaurant, $A['key']);
        $photos = (array) ($restaurant->setting('leisure_photos') ?: []);
        $photo = $photos[$A['key']] ?? $restaurant->setting('stays_hero');
        $today = $restaurant->wallNow()->startOfDay();
        $ahead = app(Memberships::class)->bookAhead($restaurant, null, $A['key']);
        // Back from paying on this page: check the payment with Stripe, then show the booking as done.
        $paid = null;
        if ($request->filled('paid') && $request->filled('session_id')) {
            $a = \App\Models\SpaAppointment::where('restaurant_id', $restaurant->id)->where('token', (string) $request->query('paid'))->first();
            if ($a && ! $a->paid && $a->stripe_session === $request->query('session_id')) {
                try {
                    app(\App\Services\Payments::class)->markLeisurePaid(app(\App\Services\Payments::class)->stripe($restaurant)->checkout->sessions->retrieve($a->stripe_session));
                } catch (\Throwable $e) {
                    report($e);
                }
                $a->refresh();
            }
            $paid = $a ? $a->load('service', 'staff') : null;
        }
        return view('public.leisure', ['r' => $restaurant, 'A' => $A, 'areas' => $areas, 'services' => $services, 'paid' => $paid,
            'photo' => $photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($photo) : null,
            'min' => $today->format('Y-m-d'), 'max' => $today->addDays($ahead)->format('Y-m-d'),
            'start' => $services->firstWhere('id', (int) $request->query('service')) ?? $services->first(),
            'members' => $restaurant->allows('members'), 'embed' => (bool) $request->query('embed')]);
    }

    /** Free times for one thing on one day, and the next day with any if there are none. */
    public function slots(Request $request, Restaurant $restaurant)
    {
        $areas = $this->areas($restaurant);
        $s = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)->findOrFail($request->integer('service'));
        $people = max(1, min(max(1, (int) $s->max_people), $request->integer('people') ?: 1));
        $today = $restaurant->wallNow()->startOfDay();
        $last = $today->addDays(app(Memberships::class)->bookAhead($restaurant, null, $s->area));
        try { $day = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('date'), 'UTC'); } catch (\Throwable) { $day = $today; }
        $day = $day->lt($today) ? $today : $day;
        $slots = $day->gt($last) ? [] : $this->diary->slots($restaurant, $s, $day->format('Y-m-d'), $people);
        $out = ['slots' => $slots, 'minutes' => (int) $s->duration_min, 'price' => (int) $s->price_pence * ($s->per_person ? $people : 1)];
        if (! $slots) {
            for ($d = $day->addDay(); $d->lte($last); $d = $d->addDay()) {
                if ($this->diary->slots($restaurant, $s, $d->format('Y-m-d'), $people)) {
                    $out['next'] = $d->format('Y-m-d');
                    break;
                }
            }
            $out['message'] = $s->members_only ? 'This is for members. Sign in to your account to book it.' : 'Nothing free that day.';
        }
        // Free times are public: a venue's website on its own domain reads them to draw its booking page.
        return response()->json($out)->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    public function book(Request $request, Restaurant $restaurant)
    {
        $areas = $this->areas($restaurant);
        if ($request->filled('website')) {
            return response()->json(['ok' => true]); // a bot
        }
        $d = $request->validate(['service' => 'required|integer', 'start' => 'required|date_format:Y-m-d H:i', 'people' => 'nullable|integer|min:1|max:50', 'staff_id' => 'nullable|integer',
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'required|string|max:40', 'notes' => 'nullable|string|max:1000', 'medical' => 'nullable|string|max:500', 'marketing' => 'nullable|boolean']);
        $s = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)->findOrFail((int) $d['service']);
        $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC');
        $people = max(1, min(max(1, (int) $s->max_people), (int) ($d['people'] ?? 1)));
        $ok = collect($this->diary->slots($restaurant, $s, $at->format('Y-m-d'), $people))->firstWhere('time', $at->format('H:i'));
        if (! $ok) {
            throw ValidationException::withMessages(['start' => 'Sorry, that time has just gone. Please choose another.']);
        }
        $staff = $s->needs === 'facility' ? null : (collect($ok['staff'])->firstWhere('id', (int) ($d['staff_id'] ?? 0)) ?? ($ok['staff'][0] ?? null));
        $g = Guest::match($restaurant, $d['name'], $d['email'], $d['phone']);
        if ($request->boolean('marketing') && ! $g->marketing_opt_in) {
            $g->update(['marketing_opt_in' => true]);
        }
        $a = $this->diary->book($restaurant, $s, ['start' => $d['start'], 'staff_id' => $staff['id'] ?? null, 'people' => $people, 'name' => $d['name'], 'email' => $d['email'],
            'phone' => $d['phone'], 'guest_id' => $g->id, 'notes' => $d['notes'] ?? null, 'medical' => $d['medical'] ?? null], null, 'online');
        $a->load('service', 'staff', 'room');
        // Paid online, on this page: the time is held while they pay, and the emails go once it's paid.
        if ($a->price_pence > 0 && ! $a->paid && \App\Support\Leisure::paysOnline($restaurant, $s->area)) {
            $el = app(\App\Services\Payments::class)->leisureElements($a, route('public.leisure', [$restaurant, $s->area]));
            if ($el) {
                return response()->json(['pay' => $el + ['amount' => \App\Models\Booking::money((int) $a->price_pence, $restaurant)]]);
            }
        }
        \App\Support\LeisureMail::booked($a);
        $f = \App\Support\Region::fmt('l j F');
        return response()->json(['ok' => true, 'ref' => $a->ref, 'title' => 'You’re booked in',
            'text' => $s->name . ($a->people > 1 ? ' for ' . $a->people : '') . ' on ' . $a->starts_at->format($f) . ' at ' . $a->starts_at->format('H:i') . ($a->staff ? ' with ' . $a->staff->name : '') . '. We’ve emailed you the details.'
                . ($a->price_pence ? ' Pay when you arrive.' : '')]);
    }
}
