<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Food pre-orders from a set menu: the organiser (or staff) picks one dish per course for each person. */
class PreorderController extends Controller
{
    /** Guest page: /b/{token}/food */
    public function edit(Request $request, string $token)
    {
        $b = Booking::where('token', $token)->with(['restaurant', 'menu.sections.items', 'preorders'])->firstOrFail();
        abort_unless($b->menu, 404);
        return response()->view('public.preorder', ['b' => $b, 'r' => $b->restaurant, 'canEdit' => $this->canEdit($request, $b)])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function save(Request $request, string $token)
    {
        $b = Booking::where('token', $token)->with(['restaurant', 'menu.sections.items'])->firstOrFail();
        abort_unless($b->menu && $this->canEdit($request, $b), 403);
        $sections = $b->menu->sections;
        $valid = $sections->mapWithKeys(fn ($s) => [$s->id => $s->items->pluck('id')->all()]);
        $rows = array_slice((array) $request->input('p', []), 0, max(1, $b->party));
        $clean = [];
        foreach ($rows as $i => $row) {
            $choices = [];
            foreach ($valid as $sid => $ids) {
                $pick = (int) ($row['c'][$sid] ?? 0);
                if ($pick && in_array($pick, $ids, true)) {
                    $choices[$sid] = $pick;
                }
            }
            $guest = mb_substr(trim(strip_tags((string) ($row['guest'] ?? ''))), 0, 80);
            if (! $choices && $guest === '') {
                continue;
            }
            $clean[] = ['guest' => $guest !== '' ? $guest : 'Guest ' . ($i + 1), 'choices' => $choices, 'notes' => mb_substr(trim(strip_tags((string) ($row['notes'] ?? ''))), 0, 300) ?: null, 'sort' => $i];
        }
        DB::transaction(function () use ($b, $clean) {
            $b->preorders()->delete();
            foreach ($clean as $c) {
                $b->preorders()->create($c);
            }
        });
        $missing = collect($clean)->filter(fn ($c) => count($c['choices']) < $sections->count())->count();
        return back()->with('ok', count($clean) . ' of ' . $b->party . ' saved.' . ($missing ? " {$missing} still to choose a course." : ' Thank you!'));
    }

    /** Staff: choose the set menu for a booking, and optionally email the guest the link. */
    public function setMenu(Request $request, Restaurant $restaurant, Booking $booking, Notifier $notify)
    {
        abort_unless($booking->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['menu_id' => 'nullable|integer', 'send' => 'nullable|boolean']);
        $menu = ! empty($d['menu_id']) ? $restaurant->setMenus()->findOrFail($d['menu_id']) : null;
        if ($booking->menu_id !== $menu?->id) {
            $booking->preorders()->delete();
        }
        $booking->update(['menu_id' => $menu?->id]);
        if ($menu && ! empty($d['send']) && $booking->email) {
            $booking->setRelation('menu', $menu);
            $notify->preorderRequest($booking);
            return back()->with('ok', 'Pre-order link emailed to ' . $booking->email . '.');
        }
        return back()->with('ok', $menu ? $menu->name . ' set for this booking.' : 'Pre-order removed.');
    }

    /** Kitchen sheet: every pre-ordered dish for a day, counted. */
    public function kitchen(Request $request, Restaurant $restaurant)
    {
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day')) ? $request->query('day') : $restaurant->wallNow()->format('Y-m-d');
        $bookings = $restaurant->bookings()->whereNotNull('menu_id')->whereIn('status', Booking::HOLDING)
            ->where('starts_at', '>=', $day . ' 00:00:00')->where('starts_at', '<=', $day . ' 23:59:59')
            ->with(['menu.sections', 'preorders', 'table'])->orderBy('starts_at')->get();
        $total = [];
        foreach ($bookings as $b) {
            foreach ($b->preorderCounts() as $sec => $dishes) {
                foreach ($dishes as $dish => $n) {
                    $total[$sec][$dish] = ($total[$sec][$dish] ?? 0) + $n;
                }
            }
        }
        $items = MenuItem::whereIn('id', $bookings->flatMap(fn ($b) => $b->preorders->flatMap(fn ($p) => array_values($p->choices))))->pluck('name', 'id');
        return view('app.kitchen', ['day' => $day, 'bookings' => $bookings, 'total' => $total, 'items' => $items]);
    }

    private function canEdit(Request $request, Booking $b): bool
    {
        if ($request->user() && $request->user()->can_($b->restaurant, 'staff')) {
            return true;
        }
        return $b->preorderOpen();
    }
}
