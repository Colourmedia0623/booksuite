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
        $seg = app(\App\Services\GuestSegments::class);
        $f = $seg->filters($request->query());
        $guests = $seg->query($restaurant, $f)->withCount(['stays' => fn ($s) => $s->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])])
            ->orderByDesc('last_visit_at')->orderBy('name')->paginate(40)->withQueryString();
        return view('app.guests', ['guests' => $guests, 'q' => (string) ($f['q'] ?? ''), 'tag' => (string) ($f['tag'] ?? ''), 'f' => $f, 'segment' => (string) $request->query('segment', ''),
            'total' => $restaurant->guests()->count(), 'found' => $guests->total()]);
    }

    public function show(Restaurant $restaurant, Guest $guest)
    {
        abort_unless($guest->restaurant_id === $restaurant->id, 404);
        $gi = app(\App\Services\GuestInsights::class);
        return view('app.guest', ['g' => $guest, 'bookings' => $guest->bookings()->limit(50)->get(), 'blocked' => \App\Models\EmailSuppression::blocked($guest->email),
            'ins' => $gi->for($guest), 'dupes' => $gi->duplicates($guest), 'elsewhere' => $gi->elsewhere($guest),
            'memberships' => $restaurant->allows('members') ? $guest->memberships()->where('restaurant_id', $restaurant->id)->with('plan', 'payments')->get() : collect(),
            'plans' => $restaurant->allows('members') ? $restaurant->membershipPlans()->where('active', true)->get() : collect(),
            'leisure' => $restaurant->allows('leisure') ? \App\Models\SpaAppointment::where('restaurant_id', $restaurant->id)->where('guest_id', $guest->id)->with('service')->orderByDesc('starts_at')->limit(30)->get() : collect(),
            'functions' => $restaurant->allows('occasions') ? \App\Models\FunctionBooking::where('restaurant_id', $restaurant->id)->where('guest_id', $guest->id)->with('items')->orderByDesc('date')->get() : collect(),
            'online' => $restaurant->connect_ready && app(\App\Services\Payments::class)->enabled($restaurant)]);
    }

    /** Folds a duplicate profile into this one. */
    public function merge(Restaurant $restaurant, Guest $guest, Guest $other)
    {
        abort_unless($guest->restaurant_id === $restaurant->id && $other->restaurant_id === $restaurant->id, 404);
        app(\App\Services\GuestInsights::class)->merge($guest, $other);
        return back()->with('ok', 'Merged. Their bookings and stays are now on this profile.');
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
            'birthday' => 'nullable|date', 'anniversary' => 'nullable|date', 'town' => 'nullable|string|max:80',
        ]);
        $tags = array_values(array_unique(array_filter(array_merge($d['tags'] ?? [], [trim((string) ($d['new_tag'] ?? ''))]))));
        $guest->fill([
            'name' => $d['name'], 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null,
            'tags' => $tags, 'notes' => $d['notes'] ?? null, 'allergies' => $d['allergies'] ?? null, 'marketing_opt_in' => (bool) ($d['marketing_opt_in'] ?? false),
            'birthday' => $d['birthday'] ?? null, 'anniversary' => $d['anniversary'] ?? null, 'town' => $d['town'] ?? null,
        ])->save();
        return back()->with('ok', 'Guest saved.');
    }

    public function export(Request $request, Restaurant $restaurant)
    {
        $only = app(\App\Services\GuestSegments::class)->filters($request->query());
        $file = 'guests-' . $restaurant->slug . '-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($restaurant, $only) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Phone', 'Tags', 'Visits', 'No-shows', 'Last visit', 'Marketing OK', 'Notes'], ',', '"', '');
            app(\App\Services\GuestSegments::class)->query($restaurant, $only)->orderBy('name')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $g) {
                    $line = [$g->name, $g->email, $g->phone, implode(', ', $g->tags ?? []), $g->visits, $g->no_shows, $g->last_visit_at?->format('Y-m-d'), $g->marketing_opt_in ? 'Yes' : 'No', $g->notes];
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $line), ',', '"', '');
                }
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Everything held about one guest, for a subject access request. */
    public function data(Restaurant $restaurant, Guest $guest)
    {
        abort_unless($guest->restaurant_id === $restaurant->id, 404);
        $bookings = $restaurant->bookings()->where('guest_id', $guest->id)->orderBy('starts_at')->get();
        $email = $guest->email ? strtolower($guest->email) : null;
        $data = [
            'restaurant' => ['name' => $restaurant->name, 'details' => $restaurant->legalLine()],
            'exported_at' => now()->toIso8601String(),
            'guest' => $guest->only(['name', 'email', 'phone', 'notes', 'allergies', 'tags', 'visits', 'no_shows', 'marketing_opt_in', 'last_visit_at', 'created_at']),
            'bookings' => $bookings->map(fn ($b) => ['when' => $b->starts_at->format('Y-m-d H:i'), 'party' => $b->party, 'status' => $b->status, 'source' => $b->source, 'notes' => $b->notes, 'deposit_pence' => $b->deposit_pence, 'paid' => $b->paid,
                'food_choices' => $b->preorders()->get()->map(fn ($p) => ['guest' => $p->guest, 'notes' => $p->notes])->all()])->all(),
            'marketing_consent_history' => \Illuminate\Support\Facades\DB::table('consents')->where('restaurant_id', $restaurant->id)->where(fn ($q) => $q->where('guest_id', $guest->id)->when($email, fn ($q2) => $q2->orWhere('email', $email)))->orderBy('created_at')->get(['given', 'wording', 'source', 'created_at'])->all(),
            'gift_vouchers' => $email ? $restaurant->vouchers()->where(fn ($q) => $q->where('buyer_email', $email)->orWhere('recipient_email', $email))->get(['code', 'value_pence', 'balance_pence', 'status', 'buyer_name', 'recipient_name', 'created_at'])->all() : [],
            'orders' => $email ? $restaurant->orders()->where('email', $email)->with('items')->get()->map(fn ($o) => ['number' => $o->number, 'when' => $o->placed_at?->toIso8601String(), 'total_pence' => $o->total_pence, 'items' => $o->items->map(fn ($i) => $i->qty . ' x ' . $i->name)->all()])->all() : [],
            'group_enquiries' => $email ? $restaurant->enquiries()->where('email', $email)->get(['date', 'party', 'occasion', 'message', 'status', 'created_at'])->all() : [],
        ];
        return response()->json($data, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Content-Disposition', 'attachment; filename="guest-' . $guest->id . '-data.json"');
    }

    /** Erase a guest's personal details on request. Booking counts and money records stay, without names. */
    public function forget(Request $request, Restaurant $restaurant, Guest $guest)
    {
        abort_unless($guest->restaurant_id === $restaurant->id, 404);
        $email = $guest->email ? strtolower($guest->email) : null;
        \Illuminate\Support\Facades\DB::transaction(function () use ($restaurant, $guest, $email, $request) {
            $restaurant->bookings()->where('guest_id', $guest->id)->update(['name' => 'Removed guest', 'email' => null, 'phone' => null, 'notes' => null, 'staff_notes' => null]);
            if ($email) {
                $restaurant->orders()->where('email', $email)->update(['name' => null, 'email' => null, 'phone' => null, 'notes' => null]);
                $restaurant->enquiries()->where('email', $email)->update(['name' => 'Removed', 'email' => 'removed@invalid', 'phone' => null, 'message' => null]);
                $restaurant->vouchers()->where('buyer_email', $email)->update(['buyer_name' => 'Removed', 'buyer_email' => null]);
                $restaurant->vouchers()->where('recipient_email', $email)->update(['recipient_name' => null, 'recipient_email' => null, 'message' => null]);
                \Illuminate\Support\Facades\DB::table('consents')->where('restaurant_id', $restaurant->id)->where('email', $email)->update(['email' => null]);
            }
            \Illuminate\Support\Facades\DB::table('sms_messages')->where('restaurant_id', $restaurant->id)->where('to', \App\Services\Notifier::e164((string) $guest->phone) ?? '-')->update(['to' => 'removed', 'body' => '']);
            $guest->update(['name' => 'Removed guest', 'email' => null, 'phone' => null, 'notes' => null, 'allergies' => null, 'tags' => [], 'marketing_opt_in' => false]);
            \Illuminate\Support\Facades\Log::info('Guest erased', ['restaurant' => $restaurant->id, 'guest' => $guest->id, 'by' => $request->user()?->id]);
        });
        return redirect()->route('app.guests', $restaurant)->with('ok', 'The guest’s personal details have been removed. Visit counts and payment records stay, without their name.');
    }
}
