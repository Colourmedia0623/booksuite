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
        return back()->with('ok', $w->name . ' added to the waitlist for ' . $w->date->format(\App\Support\Region::fmt('D j M')) . '.');
    }

    public function update(Request $request, Restaurant $restaurant, WaitlistEntry $entry, Waitlist $waitlist)
    {
        abort_unless($entry->restaurant_id === $restaurant->id, 404);
        $do = $request->validate(['do' => 'required|in:offer,book,booked,remove'])['do'];
        if ($do === 'book') {
            // Open the diary's new-booking form for that day with their details filled in.
            return redirect()->route('app.diary', [$restaurant, 'day' => $entry->date->format('Y-m-d')])
                ->withInput([
                    'source' => 'phone',
                    'date' => $entry->date->format('Y-m-d'),
                    'time' => $entry->from_time ? substr($entry->from_time, 0, 5) : null,
                    'party' => $entry->party,
                    'name' => $entry->name,
                    'phone' => $entry->phone,
                    'email' => $entry->email,
                    'notes' => $entry->notes,
                    'waitlist_entry' => $entry->id,
                ])
                ->with('from_waitlist', $entry->name);
        }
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
