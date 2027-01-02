<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Restaurant;
use App\Services\Notifier;
use Illuminate\Http\Request;

/** Large groups and private hire: the guest sends an enquiry, staff reply from BookSuite. */
class EnquiryController extends Controller
{
    public const KINDS = ['dining' => ['A meal or party', 'Birthdays, get-togethers, private dining'], 'conference' => ['Conference or meeting', 'Meeting rooms, day delegate rates, equipment'],
        'wedding' => ['Wedding', 'Ceremony, wedding breakfast, evening reception']];
    /** What a conference or wedding might need, ticked on the form. */
    public const NEEDS = [
        'conference' => ['Arrival coffee', 'Mid-morning break', 'Lunch', 'Afternoon tea break', 'Dinner', 'Drinks reception', 'Projector and screen', 'Microphones and PA', 'Flipchart', 'Video calling', 'Breakout rooms', 'Bedrooms for delegates'],
        'wedding' => ['Ceremony', 'Drinks reception', 'Wedding breakfast', 'Evening food', 'Bar', 'DJ or band space', 'Bedrooms for guests', 'Bridal suite'],
    ];

    /** What this business can be asked about: a meal (with tables), conferences (Conferencing), weddings (Weddings). */
    public static function kindsFor(Restaurant $r): array
    {
        $k = self::KINDS;
        // A venue without tables still takes party enquiries when it says so (a wedding barn's birthdays and christenings).
        if (! $r->takesTables() && $r->allows('occasions') && ! $r->setting('party_enquiries')) { unset($k['dining']); }
        if (! $r->allows('functions')) { unset($k['conference']); }
        if (! $r->allows('weddings')) { unset($k['wedding']); }
        // A wedding venue asks about weddings first.
        if (isset($k['wedding']) && ! $r->allows('functions')) { $k = ['wedding' => $k['wedding']] + $k; }
        return $k ?: ['dining' => self::KINDS['dining']];
    }

    public function form(Request $request, Restaurant $restaurant)
    {
        $kinds = self::kindsFor($restaurant);
        $fn = count($kinds) > 1 || ! isset($kinds['dining']);
        $kind = isset($kinds[$request->query('kind')]) ? $request->query('kind') : array_key_first($kinds);
        return view('public.groups', ['r' => $restaurant, 'setMenus' => $restaurant->setMenus()->where('visible', true)->get(), 'party' => (int) $request->query('party'),
            'functions' => $fn, 'kind' => $kind, 'needs' => self::NEEDS, 'kinds' => $kinds,
            'spaces' => $fn ? $restaurant->functionSpaces()->where('active', true)->get() : collect()]);
    }

    public function send(Request $request, Restaurant $restaurant, Notifier $notify)
    {
        if ($request->filled('website')) { // bots fill hidden fields
            return redirect()->route('public.groups', $restaurant)->with('sent', true);
        }
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today|before:+2 years',
            'time' => 'nullable|date_format:H:i',
            'party' => 'required|integer|min:2|max:500',
            'occasion' => 'nullable|string|max:80',
            'budget' => 'nullable|string|max:80',
            'message' => 'nullable|string|max:3000',
            'kind' => 'nullable|in:' . implode(',', array_keys(self::KINDS)),
            'wants' => 'nullable|array|max:20', 'wants.*' => 'string|max:60',
            'length' => 'nullable|in:day,half,evening',
            'company_name' => 'nullable|string|max:120',
        ]);
        if (! empty($d['company_name']) && ($d['kind'] ?? '') === 'conference') {
            $d['message'] = trim('Company: ' . $d['company_name'] . "\n" . ($d['message'] ?? ''));
        }
        unset($d['company_name']);
        $kinds = self::kindsFor($restaurant);
        $kind = isset($kinds[$d['kind'] ?? '']) ? $d['kind'] : array_key_first($kinds);
        $wants = $kind !== 'dining' ? array_values(array_intersect((array) ($d['wants'] ?? []), self::NEEDS[$kind])) : [];
        if ($kind === 'conference' && ! empty($d['length'])) {
            array_unshift($wants, ['day' => 'Full day', 'half' => 'Half day', 'evening' => 'Evening'][$d['length']]);
        }
        unset($d['wants'], $d['length']);
        $d['kind'] = $kind;
        $d['wants'] = $wants ?: null;
        if ($kind !== 'dining' && empty($d['occasion'])) {
            $d['occasion'] = self::KINDS[$kind][0];
        }
        $e = new Enquiry($d);
        $e->restaurant_id = $restaurant->id;
        $e->save();
        $notify->enquiryReceived($e);
        return redirect()->route('public.groups', $restaurant)->with('sent', true);
    }
}
