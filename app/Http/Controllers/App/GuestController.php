<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $q = trim((string) $request->query('q', ''));
        $tag = (string) $request->query('tag', '');
        $guests = $restaurant->guests()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->when($tag !== '', fn ($w) => $w->whereJsonContains('tags', $tag))
            ->orderByDesc('last_visit_at')->orderBy('name')
            ->paginate(40)->withQueryString();
        return view('app.guests', ['guests' => $guests, 'q' => $q, 'tag' => $tag, 'total' => $restaurant->guests()->count()]);
    }

    public function show(Restaurant $restaurant, Guest $guest)
    {
        abort_unless($guest->restaurant_id === $restaurant->id, 404);
        return view('app.guest', ['g' => $guest, 'bookings' => $guest->bookings()->limit(50)->get(), 'blocked' => \App\Models\EmailSuppression::blocked($guest->email)]);
    }

    public function update(Request $request, Restaurant $restaurant, Guest $guest)
    {
        abort_unless($guest->restaurant_id === $restaurant->id, 404);
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:40',
            'tags' => 'array',
            'tags.*' => 'string|max:30',
            'new_tag' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:3000',
            'allergies' => 'nullable|string|max:500',
            'marketing_opt_in' => 'boolean',
        ]);
        $tags = array_values(array_unique(array_filter(array_merge($d['tags'] ?? [], [trim((string) ($d['new_tag'] ?? ''))]))));
        $guest->fill([
            'name' => $d['name'], 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null,
            'tags' => $tags, 'notes' => $d['notes'] ?? null, 'allergies' => $d['allergies'] ?? null, 'marketing_opt_in' => (bool) ($d['marketing_opt_in'] ?? false),
        ])->save();
        return back()->with('ok', 'Guest saved.');
    }

    public function export(Restaurant $restaurant)
    {
        $file = 'guests-' . $restaurant->slug . '-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($restaurant) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Phone', 'Tags', 'Visits', 'No-shows', 'Last visit', 'Marketing OK', 'Notes'], ',', '"', '');
            $restaurant->guests()->orderBy('name')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $g) {
                    $line = [$g->name, $g->email, $g->phone, implode(', ', $g->tags ?? []), $g->visits, $g->no_shows, $g->last_visit_at?->format('Y-m-d'), $g->marketing_opt_in ? 'Yes' : 'No', $g->notes];
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $line), ',', '"', '');
                }
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
