<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CheckItem;
use App\Models\Restaurant;
use App\Models\Ticket;
use Illuminate\Http\Request;

/** The kitchen (and bar) screen: tickets the till sends, shown live; tap a ticket when it's gone out. */
class KitchenScreenController extends Controller
{
    public const STATIONS = ['all' => 'Everything', 'kitchen' => 'Kitchen', 'bar' => 'Bar'];

    public function index(Request $request, Restaurant $restaurant)
    {
        $station = array_key_exists((string) $request->query('station'), self::STATIONS) ? $request->query('station') : 'kitchen';
        return view('app.kitchen-screen', ['restaurant' => $restaurant, 'station' => $station, 'stations' => self::STATIONS]);
    }

    public function feed(Request $request, Restaurant $restaurant)
    {
        $station = (string) $request->query('station', 'kitchen');
        $q = fn () => Ticket::where('restaurant_id', $restaurant->id)->when(in_array($station, ['kitchen', 'bar'], true), fn ($w) => $w->where('station', $station));
        // Anything older than 18 hours is yesterday's: leave it off the screen.
        $open = $q()->where('status', 'new')->where('created_at', '>=', now()->subHours(18))->orderBy('id')->limit(80)->get();
        $done = $q()->where('status', 'done')->where('done_at', '>=', now()->subMinutes(30))->orderByDesc('done_at')->limit(8)->get();
        $row = fn (Ticket $t) => [
            'id' => $t->id, 'label' => $t->label, 'course' => $t->course, 'courseName' => CheckItem::COURSES[$t->course] ?? 'Food',
            'station' => $t->station, 'void' => str_starts_with($t->label, 'VOID'), 'age' => max(0, now()->getTimestamp() - $t->created_at->getTimestamp()),
            'time' => $t->created_at->setTimezone($restaurant->timezone ?: 'Europe/London')->format('H:i'),
            'lines' => collect($t->lines)->map(fn ($l) => ['qty' => (int) ($l['qty'] ?? 1), 'name' => (string) ($l['name'] ?? ''), 'options' => array_values(array_map('strval', (array) ($l['options'] ?? []))), 'notes' => $l['notes'] ?? null, 'seat' => $l['seat'] ?? null])->values(),
        ];
        $totals = [];
        foreach ($open as $t) {
            if (str_starts_with($t->label, 'VOID')) { continue; }
            foreach ($t->lines as $l) { $n = (string) ($l['name'] ?? ''); $totals[$n] = ($totals[$n] ?? 0) + (int) ($l['qty'] ?? 1); }
        }
        arsort($totals);
        return response()->json([
            'open' => $open->map($row)->values(), 'done' => $done->map($row)->values(),
            'totals' => collect($totals)->map(fn ($q, $n) => ['name' => $n, 'qty' => $q])->values(),
        ]);
    }

    public function done(Restaurant $restaurant, Ticket $ticket)
    {
        abort_unless($ticket->restaurant_id === $restaurant->id, 404);
        $ticket->forceFill(['status' => 'done', 'done_at' => now()])->save();
        return response()->json(['ok' => true]);
    }

    public function undo(Restaurant $restaurant, Ticket $ticket)
    {
        abort_unless($ticket->restaurant_id === $restaurant->id, 404);
        $ticket->forceFill(['status' => 'new', 'done_at' => null])->save();
        return response()->json(['ok' => true]);
    }
}
