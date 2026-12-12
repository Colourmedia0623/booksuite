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
    public function form(Request $request, Restaurant $restaurant)
    {
        return view('public.groups', ['r' => $restaurant, 'setMenus' => $restaurant->setMenus()->where('visible', true)->get(), 'party' => (int) $request->query('party')]);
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
        ]);
        $e = new Enquiry($d);
        $e->restaurant_id = $restaurant->id;
        $e->save();
        $notify->enquiryReceived($e);
        return redirect()->route('public.groups', $restaurant)->with('sent', true);
    }
}
