<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Check;
use App\Models\Guest;
use App\Models\Order;
use App\Models\Stay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everything about one guest across tables, rooms, the till and online orders: what they've spent, how often they
 * come, where they book from, possible duplicate profiles, and the same guest at the group's other sites.
 */
class GuestInsights
{
    public function for(Guest $g): array
    {
        $r = $g->restaurant;
        $bookings = $g->bookings()->get();
        $stays = Stay::where('guest_id', $g->id)->with('type', 'unit')->orderByDesc('arrival')->get();
        $kept = $stays->whereIn('status', ['confirmed', 'checked_in', 'checked_out']);
        $bills = Check::with('items', 'payments')->where('restaurant_id', $r->id)->where('status', 'paid')->whereIn('booking_id', $bookings->pluck('id'))->latest('closed_at')->get();
        $orders = $g->email ? Order::where('restaurant_id', $r->id)->where('email', $g->email)->whereNotIn('status', ['pending_payment', 'cancelled'])->latest('placed_at')->get() : collect();
        $dining = (int) $bills->sum(fn ($c) => $c->total());
        $rooms = (int) $kept->sum(fn ($s) => $s->load('charges')->totalDue());
        $orderSpend = (int) $orders->sum('total_pence');
        $done = $bookings->whereIn('status', ['completed', 'seated', 'arrived']);
        $sources = collect();
        foreach ($bookings->whereNotIn('status', ['expired']) as $b) {
            $k = Booking::SOURCES[$b->source] ?? ucfirst((string) $b->source);
            $sources[$k] = ($sources[$k] ?? 0) + 1;
        }
        foreach ($stays->whereNotIn('status', ['expired']) as $s) {
            $k = ['online' => 'Website (rooms)', 'phone' => 'Phone', 'walkin' => 'Walk-in', 'email' => 'Email', 'other' => 'Other'][$s->source] ?? ucfirst((string) $s->source);
            $sources[$k] = ($sources[$k] ?? 0) + 1;
        }
        return [
            'total' => $dining + $rooms + $orderSpend, 'dining' => $dining, 'rooms' => $rooms, 'orders' => $orderSpend,
            'visits' => $done->count(), 'covers' => (int) $done->sum('party'), 'no_shows' => $bookings->where('status', 'no_show')->count(),
            'stays' => $kept->count(), 'nights' => (int) $kept->sum(fn ($s) => $s->nightCount()),
            'avg_bill' => $bills->count() ? (int) round($dining / $bills->count()) : 0,
            'sources' => $sources->sortDesc(), 'bookings' => $bookings, 'stayList' => $stays, 'bills' => $bills, 'orderList' => $orders,
            // Last time here: a finished visit, the end of a past stay, or today if they're staying now.
            'last' => collect([$done->max('starts_at'), $stays->where('status', 'checked_out')->max('departure'), $stays->where('status', 'checked_in')->isNotEmpty() ? $r->wallNow()->startOfDay() : null])->filter()->max(),
            'upcoming' => $bookings->whereIn('status', ['confirmed', 'pending'])->filter(fn ($b) => $b->starts_at->gte($r->wallNow()))->count() + $stays->whereIn('status', ['confirmed'])->count(),
        ];
    }

    /** Other profiles at this restaurant that look like the same person: same email, same phone, or same name. */
    public function duplicates(Guest $g): Collection
    {
        $digits = $g->phone ? substr(preg_replace('/\D/', '', $g->phone), -9) : null;
        return Guest::where('restaurant_id', $g->restaurant_id)->where('id', '!=', $g->id)
            ->where(function ($q) use ($g, $digits) {
                if ($g->email) { $q->orWhere('email', $g->email); }
                if ($digits && strlen($digits) >= 9) { $q->orWhere('phone', 'like', '%' . $digits); }
                $q->orWhere(fn ($w) => $w->where('name', $g->name)->whereNotNull('name'));
            })->limit(10)->get()
            ->map(function ($d) use ($g, $digits) {
                $why = [];
                if ($g->email && strcasecmp((string) $d->email, $g->email) === 0) { $why[] = 'same email'; }
                if ($digits && $d->phone && str_ends_with(preg_replace('/\D/', '', $d->phone), $digits)) { $why[] = 'same phone'; }
                if (mb_strtolower($d->name) === mb_strtolower($g->name)) { $why[] = 'same name'; }
                return $d->setAttribute('why', implode(', ', $why));
            });
    }

    /** The same guest (by email or phone) at the group's other sites. */
    public function elsewhere(Guest $g): Collection
    {
        $r = $g->restaurant;
        if (! $r->group_id || (! $g->email && ! $g->phone)) {
            return collect();
        }
        $ids = $r->group->restaurants()->where('id', '!=', $r->id)->pluck('id');
        $digits = $g->phone ? substr(preg_replace('/\D/', '', $g->phone), -9) : null;
        return Guest::whereIn('restaurant_id', $ids)->with('restaurant')
            ->where(fn ($q) => $q->when($g->email, fn ($w) => $w->orWhere('email', $g->email))->when($digits && strlen($digits) >= 9, fn ($w) => $w->orWhere('phone', 'like', '%' . $digits)))
            ->get();
    }

    /** Folds a duplicate into this guest: their bookings, stays and history come across, then the duplicate goes. */
    public function merge(Guest $keep, Guest $dup): void
    {
        abort_unless($keep->restaurant_id === $dup->restaurant_id && $keep->id !== $dup->id, 422);
        DB::transaction(function () use ($keep, $dup) {
            Booking::where('guest_id', $dup->id)->update(['guest_id' => $keep->id]);
            Stay::where('guest_id', $dup->id)->update(['guest_id' => $keep->id]);
            DB::table('consents')->where('guest_id', $dup->id)->update(['guest_id' => $keep->id]);
            $keep->fill([
                'email' => $keep->email ?: $dup->email, 'phone' => $keep->phone ?: $dup->phone,
                'tags' => array_values(array_unique(array_merge((array) $keep->tags, (array) $dup->tags))),
                'notes' => trim(implode("\n", array_filter([$keep->notes, $dup->notes]))) ?: null,
                'allergies' => trim(implode('; ', array_unique(array_filter([$keep->allergies, $dup->allergies])))) ?: null,
                'birthday' => $keep->birthday ?: $dup->birthday, 'anniversary' => $keep->anniversary ?: $dup->anniversary,
                'marketing_opt_in' => $keep->marketing_opt_in || $dup->marketing_opt_in,
                'visits' => $keep->visits + $dup->visits, 'no_shows' => $keep->no_shows + $dup->no_shows, 'cancellations' => $keep->cancellations + $dup->cancellations,
                'last_visit_at' => collect([$keep->last_visit_at, $dup->last_visit_at])->filter()->max(),
            ])->save();
            $dup->delete();
        });
    }
}
