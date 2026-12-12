<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Restaurant;
use App\Services\Notifier;
use Illuminate\Http\Request;

/** Group enquiries: reply, turn into a booking, or close. */
class GroupController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $status = in_array($request->query('status'), array_keys(Enquiry::STATUSES), true) ? $request->query('status') : 'open';
        $list = $restaurant->enquiries()
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['new', 'replied']), fn ($q) => $q->where('status', $status))
            ->orderByRaw("status = 'new' desc")->orderBy('date')->paginate(30)->withQueryString();
        $counts = $restaurant->enquiries()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        return view('app.groups', ['list' => $list, 'status' => $status, 'counts' => $counts]);
    }

    public function show(Restaurant $restaurant, Enquiry $enquiry)
    {
        abort_unless($enquiry->restaurant_id === $restaurant->id, 404);
        return view('app.group', ['e' => $enquiry, 'setMenus' => $restaurant->setMenus()->get()]);
    }

    public function reply(Request $request, Restaurant $restaurant, Enquiry $enquiry, Notifier $notify)
    {
        abort_unless($enquiry->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['text' => 'required|string|max:5000', 'menu_id' => 'nullable|integer']);
        $menu = $d['menu_id'] ?? null ? $restaurant->setMenus()->find($d['menu_id']) : null;
        $notify->enquiryReply($enquiry, $d['text'], $menu);
        $enquiry->replies = array_merge($enquiry->replies ?? [], [['at' => now()->toIso8601String(), 'by' => $request->user()->name, 'text' => $d['text'], 'menu' => $menu?->name]]);
        if ($enquiry->status === 'new') {
            $enquiry->status = 'replied';
        }
        $enquiry->save();
        return back()->with('ok', 'Reply sent to ' . $enquiry->email . '. Their answer will come to your email.');
    }

    /** Open the diary's new-booking form filled in from the enquiry. */
    public function book(Restaurant $restaurant, Enquiry $enquiry)
    {
        abort_unless($enquiry->restaurant_id === $restaurant->id, 404);
        return redirect()->route('app.diary', [$restaurant, 'day' => $enquiry->date->format('Y-m-d')])
            ->withInput([
                'source' => 'phone', 'date' => $enquiry->date->format('Y-m-d'), 'time' => $enquiry->time, 'party' => $enquiry->party,
                'name' => $enquiry->name, 'phone' => $enquiry->phone, 'email' => $enquiry->email,
                'notes' => trim(($enquiry->occasion ? $enquiry->occasion . '. ' : '') . (string) $enquiry->message), 'enquiry' => $enquiry->id,
            ])
            ->with('from_enquiry', $enquiry->name);
    }

    public function status(Request $request, Restaurant $restaurant, Enquiry $enquiry)
    {
        abort_unless($enquiry->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['status' => 'required|in:new,replied,lost']);
        $enquiry->update(['status' => $d['status']]);
        return back()->with('ok', $d['status'] === 'lost' ? 'Marked as not going ahead.' : 'Enquiry reopened.');
    }
}
