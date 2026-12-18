<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Order;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Tip;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** /r/{slug}/tip: a guest leaves a tip by card, for the team or a named person. */
class TipController extends Controller
{
    private function people(Restaurant $r)
    {
        return $r->setting('tips_staff')
            ? PosStaff::where('restaurant_id', $r->id)->where('active', true)->where('in_tips', true)->orderBy('name')->get(['id', 'name', 'job'])
            : collect();
    }

    public function show(Request $request, Restaurant $restaurant)
    {
        return response()->view('public.tip', ['r' => $restaurant, 'open' => $restaurant->takesTips(), 'people' => $this->people($restaurant),
            'amounts' => $restaurant->tipList('tips_amounts') ?: [2, 5, 10], 'src' => in_array($request->query('src'), array_keys(Tip::SOURCES), true) ? $request->query('src') : 'qr',
            'b' => $request->query('b'), 'o' => $request->query('o')])->header('X-Robots-Tag', 'noindex');
    }

    public function store(Request $request, Restaurant $restaurant, Payments $payments)
    {
        abort_unless($restaurant->takesTips(), 403, 'Tips by card aren’t available here just now.');
        $d = $request->validate(['amount' => 'required|numeric|min:1|max:500', 'staff_id' => 'nullable|integer', 'name' => 'nullable|string|max:120', 'message' => 'nullable|string|max:300',
            'src' => 'nullable|in:' . implode(',', array_keys(Tip::SOURCES)), 'b' => 'nullable|string|max:64', 'o' => 'nullable|string|max:64'],
            ['amount.min' => 'The smallest tip by card is ' . \App\Support\Region::money(100, $restaurant) . '.', 'amount.max' => 'For a tip over ' . \App\Support\Region::money(50000, $restaurant) . ', please speak to the team.']);
        $person = ! empty($d['staff_id']) ? $this->people($restaurant)->firstWhere('id', (int) $d['staff_id']) : null;
        $tip = new Tip(['amount_pence' => (int) round($d['amount'] * 100), 'staff_id' => $person?->id, 'staff_name' => $person?->name, 'source' => $d['src'] ?? 'qr',
            'booking_id' => ! empty($d['b']) ? Booking::where('restaurant_id', $restaurant->id)->where('token', $d['b'])->value('id') : null,
            'order_id' => ! empty($d['o']) ? Order::where('restaurant_id', $restaurant->id)->where('token', $d['o'])->value('id') : null,
            'name' => isset($d['name']) ? trim(strip_tags($d['name'])) : null, 'message' => isset($d['message']) ? trim(strip_tags($d['message'])) : null, 'status' => 'pending_payment']);
        $tip->restaurant_id = $restaurant->id;
        $tip->save();
        try {
            return redirect()->away($payments->tipCheckout($tip->setRelation('restaurant', $restaurant), route('public.tip.done', [$restaurant, $tip->token])));
        } catch (\Throwable $e) {
            report($e);
            $tip->delete();
            throw ValidationException::withMessages(['amount' => 'Card payments aren’t working just now. Please try again in a moment.']);
        }
    }

    public function done(Request $request, Restaurant $restaurant, string $token, Payments $payments)
    {
        $tip = Tip::where('restaurant_id', $restaurant->id)->where('token', $token)->firstOrFail();
        if ($request->filled('session_id') && $tip->status === 'pending_payment' && $tip->stripe_session === $request->query('session_id') && $payments->enabled($restaurant)) {
            try {
                $payments->markTipPaid($payments->stripe($restaurant)->checkout->sessions->retrieve($tip->stripe_session));
                $tip->refresh();
            } catch (\Throwable) {
            }
        }
        return response()->view('public.tip-done', ['r' => $restaurant, 'tip' => $tip])->header('X-Robots-Tag', 'noindex');
    }
}
