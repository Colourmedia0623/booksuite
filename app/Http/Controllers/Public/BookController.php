<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Restaurant;
use App\Services\Availability;
use App\Services\BookingException;
use App\Services\Bookings;
use App\Services\Payments;
use Illuminate\Http\Request;

class BookController extends Controller
{
    private function common(Restaurant $r): array
    {
        $now = $r->wallNow();
        return [
            'r' => $r,
            'live' => $r->isLive(),
            'minDate' => $now->addMinutes((int) $r->setting('lead'))->format('Y-m-d'),
            'maxDate' => $now->addDays((int) $r->setting('days_ahead'))->format('Y-m-d'),
            'maxParty' => (int) $r->setting('max_party'),
        ];
    }

    /** Full booking page: booksuite.co.uk/r/{slug} */
    public function page(Restaurant $restaurant)
    {
        if (! $restaurant->takesTables()) {
            // No table bookings: send guests to what this business does take.
            abort_unless($to = $restaurant->mainPublicUrl(), 404);
            return redirect()->to($to);
        }
        return view('public.book', $this->common($restaurant) + ['embed' => false]);
    }

    /** The same, framed inside the restaurant's own website or the Green Dining Guide. */
    public function embed(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->takesTables(), 404);
        return response()
            ->view('public.book', $this->common($restaurant) + ['embed' => true, 'inline' => $request->boolean('inline'), 'src' => $request->query('src') === 'gdg' ? 'gdg' : 'widget'])
            ->header('Content-Security-Policy', 'frame-ancestors *')
            ->header('X-Frame-Options', '');
    }

    public function slots(Request $request, Restaurant $restaurant)
    {
        if (! $restaurant->isLive()) {
            return response()->json(['slots' => [], 'message' => __('Online booking isn’t available right now. Please call us.')]);
        }
        $a = new Availability($restaurant);
        $party = (int) $request->query('party', 2);
        $date = (string) $request->query('date');
        $out = $a->slots($date, $party) + ['deposit' => $a->depositFor($party), 'minutes' => $a->duration($party)];
        // Nothing free that day: the next day that has a table, so the page can move on to it.
        if (! collect($out['slots'] ?? [])->contains('ok', true)) {
            try {
                $d = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');
                for ($i = 1; $i <= 30; $i++) {
                    $try = $d->addDays($i)->format('Y-m-d');
                    if (collect($a->slots($try, $party)['slots'] ?? [])->contains('ok', true)) {
                        $out['next'] = $try;
                        break;
                    }
                }
            } catch (\Throwable) {}
        }
        if ($out['slots'] && collect($out['slots'])->contains('ok', false) && $restaurant->allows('waitlist')) {
            $out['waitlist'] = route('public.waitlist', [$restaurant, 'date' => $date, 'party' => $party]);
        }
        // Free times are public: a venue's website on its own domain reads them to draw its booking section.
        return response()->json($out)->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    public function book(Request $request, Restaurant $restaurant, Bookings $svc, Payments $payments)
    {
        abort_unless($restaurant->takesTables(), 404);
        if (! $restaurant->isLive()) {
            return response()->json(['error' => __('Online booking isn’t available right now.')], 400);
        }
        if ($request->filled('website')) { // Honeypot.
            return response()->json(['error' => __('Something went wrong.')], 400);
        }
        $source = in_array($request->input('src'), ['widget', 'gdg', 'google'], true) ? $request->input('src') : 'online';
        $deposit = (new \App\Services\Availability($restaurant))->depositFor((int) $request->input('party'));
        if ($restaurant->needsPolicyAgreement($deposit) && ! $request->boolean('agree')) {
            return response()->json(['error' => __('Please tick to agree to the booking policy.')], 422);
        }
        // A deposit paid online: the payer's full address too.
        $addr = [];
        if ($deposit > 0 && $restaurant->takesOrderPayments()) {
            $v = \Illuminate\Support\Facades\Validator::make($request->all(), \App\Support\BillingAddress::rules(), \App\Support\BillingAddress::messages($restaurant));
            if ($v->fails()) {
                return response()->json(['error' => __($v->errors()->first())], 422);
            }
            $addr = $v->validated();
        }
        try {
            $b = $svc->create($restaurant, [
                'date' => (string) $request->input('date'),
                'time' => (string) $request->input('time'),
                'party' => (int) $request->input('party'),
                'name' => (string) $request->input('name'),
                'email' => (string) $request->input('email'),
                'phone' => (string) $request->input('phone'),
                'notes' => (string) $request->input('notes'),
                'marketing' => $request->boolean('marketing'),
            ], $source);
        } catch (BookingException $e) {
            return response()->json(['error' => __($e->getMessage()), 'taken' => $e->taken], 422);
        }
        if ($addr) {
            $b->forceFill(\App\Support\BillingAddress::columns($addr))->save();
        }
        if ($request->boolean('marketing') && $restaurant->setting('ask_marketing')) {
            $restaurant->recordConsent($b->guest, $b->email, true, 'booking', $request->ip());
        }
        if ($restaurant->needsPolicyAgreement($deposit)) {
            $b->forceFill(['staff_notes' => trim(($b->staff_notes ? $b->staff_notes . "\n" : '') . 'Agreed to booking policy online ' . now()->format(\App\Support\Region::fmt('j M Y H:i')))])->save();
        }
        // The website's one checkout: hand back the booking, for its single payment.
        if ($request->attributes->get('bs_collect')) {
            return $b;
        }
        if ($b->status === 'awaiting_payment') {
            try {
                return response()->json(['redirect' => $payments->checkout($b)]);
            } catch (\Throwable $e) {
                $b->update(['status' => 'expired']);
                return response()->json(['error' => __('The deposit payment couldn’t be started. Please try again or call us.')], 500);
            }
        }
        return response()->json([
            'ok' => true,
            'status' => $b->status,
            'title' => $b->status === 'pending' ? __('Request sent') : __('You’re booked!'),
            'message' => $b->status === 'pending'
                ? __(':name will confirm by email shortly.', ['name' => $restaurant->name])
                : __(':who, :when. We’ve emailed your confirmation.', ['who' => $b->who(), 'when' => $b->when()]),
            'manage' => $b->manageUrl(),
        ]);
    }

    public function manage(Request $request, string $token, Payments $payments)
    {
        $b = Booking::where('token', $token)->with('restaurant')->firstOrFail();
        if ($request->filled('session_id') && $b->paid !== 'paid' && $b->stripe_session === $request->query('session_id') && $payments->enabled($b->restaurant)) {
            try {
                $payments->markPaid($payments->stripe($b->restaurant)->checkout->sessions->retrieve($b->stripe_session));
                $b->refresh();
            } catch (\Throwable) {
            }
        }
        return response()->view('public.manage', ['b' => $b, 'r' => $b->restaurant, 's' => $b->restaurant->allSettings()])
            ->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function manageAction(Request $request, string $token, Bookings $svc, Payments $payments)
    {
        $b = Booking::where('token', $token)->with('restaurant')->firstOrFail();
        $do = $request->input('do');
        $future = $b->starts_at->gt($b->restaurant->wallNow());
        if ($do === 'cancel' && $future && in_array($b->status, ['pending', 'confirmed', 'awaiting_payment'], true)) {
            $svc->setStatus($b, 'cancelled', 'diner');
            return redirect()->route('public.manage', $token)->with('ok', 'Your booking is cancelled. We’ve emailed you to confirm.');
        }
        if ($do === 'confirm' && $future && $b->status === 'confirmed') {
            $b->update(['guest_confirmed_at' => now()]);
            return redirect()->route('public.manage', $token)->with('ok', 'Thanks for confirming. See you then!');
        }
        if ($do === 'pay' && $future && in_array($b->status, ['awaiting_payment', 'expired'], true) && $b->paid !== 'paid') {
            $a = new Availability($b->restaurant);
            if ($b->status === 'expired' || ($b->hold_until && $b->hold_until->lt($b->restaurant->wallNow()))) {
                $seat = $a->pickSeat($b->restaurant->tables()->get(), $b->restaurant->combos()->get(), $a->holding($b->starts_at->startOfDay(), $b->starts_at->startOfDay()->addDay()->addHours(8), $b->id), $b->starts_at, $b->ends_at, $b->party);
                if (! $seat) {
                    return redirect()->route('public.manage', $token)->with('warn', __('Sorry, that table has been taken since. Please book another time.'));
                }
                $b->update(['table_id' => $seat[0]->id, 'joined' => $seat[1] ?: null, 'status' => 'awaiting_payment', 'hold_until' => $b->restaurant->wallNow()->addMinutes(35)]);
            }
            return redirect()->away($payments->checkout($b));
        }
        return redirect()->route('public.manage', $token);
    }

    /** <script src="https://booksuite.co.uk/widget.js" data-restaurant="slug"></script> */
    public function widgetJs()
    {
        return response()->view('public.widget-js')->header('Content-Type', 'application/javascript; charset=utf-8')->header('Cache-Control', 'public, max-age=3600');
    }
}
