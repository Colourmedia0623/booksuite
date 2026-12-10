<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\WaitlistEntry;
use App\Services\Waitlist;
use Illuminate\Http\Request;

class WaitlistController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->format('Y-m-d');
        return view('app.waitlist', [
            'entries' => $restaurant->waitlist()->whereDate('date', '>=', $today)->whereIn('status', ['waiting', 'offered'])->get()->groupBy(fn ($w) => $w->date->format('Y-m-d')),
            'today' => $today,
        ]);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $this->validated($request);
        $w = new WaitlistEntry($d);
        $w->restaurant_id = $restaurant->id;
        $w->save();
        return back()->with('ok', $w->name . ' added to the waitlist for ' . $w->date->format('D j M') . '.');
    }

    public function update(Request $request, Restaurant $restaurant, WaitlistEntry $entry, Waitlist $waitlist)
    {
        abort_unless($entry->restaurant_id === $restaurant->id, 404);
        $do = $request->validate(['do' => 'required|in:offer,booked,remove'])['do'];
        if ($do === 'offer') {
            $waitlist->offer($entry);
            return back()->with('ok', 'Offer sent to ' . $entry->name . '.');
        }
        $entry->update(['status' => $do === 'booked' ? 'booked' : 'removed']);
        return back()->with('ok', $entry->name . ($do === 'booked' ? ' marked as booked.' : ' removed from the waitlist.'));
    }

    public static function validated(Request $request): array
    {
        return $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'party' => 'required|integer|min:1|max:99',
            'from_time' => 'nullable|date_format:H:i',
            'until_time' => 'nullable|date_format:H:i',
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:190|required_without:phone',
            'phone' => 'nullable|string|max:40|required_without:email',
            'notes' => 'nullable|string|max:500',
        ], ['email.required_without' => 'Give an email address or a mobile number so we can tell you when a table comes up.']);
    }
}
